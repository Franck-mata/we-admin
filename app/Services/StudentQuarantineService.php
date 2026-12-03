<?php

namespace App\Services;

use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\MaterialOrder;
use App\Models\Student;
use App\Models\StudentQuarantine;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StudentQuarantineService
{
    public function __construct(
        protected WeAdminCacheService $cacheService
    ) {}

    /**
     * Analyse la base pour détecter automatiquement les doublons (nom identique / ordre inversé)
     * et les fiches fantômes sans activité, puis les place en quarantaine.
     *
     * @return array{duplicates_found: int, phantoms_found: int, total_quarantined: int}
     */
    public function detectAndQuarantine(User $actor, ?int $auditoireId = null): array
    {
        $duplicatesFound = 0;
        $phantomsFound = 0;

        DB::transaction(function () use ($actor, $auditoireId, &$duplicatesFound, &$phantomsFound): void {
            $students = Student::query()
                ->active()
                ->with('user')
                ->withCount([
                    'attendances as confirmed_attendances_count' => fn ($q) => $q->where('status', 'confirmed'),
                    'attendances as total_attendances_count',
                    'absenceJustifications as total_justifications_count',
                ])
                ->when($auditoireId !== null, fn ($q) => $q->where('auditoire_id', $auditoireId))
                ->orderBy('id')
                ->get();

            // 1. Détection des doublons par (auditoire_id + sorted_name_key)
            $grouped = $students->groupBy(function (Student $s): string {
                $sorted = $s->sorted_name_key ?: NameNormalizer::generateSortedKey($s->last_name, $s->middle_name, $s->first_name);

                return ($s->auditoire_id ?? '0').'|'.$sorted;
            });

            $quarantinedIds = [];

            foreach ($grouped as $group) {
                if ($group->count() <= 1) {
                    continue;
                }

                $sortedGroup = $this->sortByPrimaryPriority($group);
                /** @var Student $primary */
                $primary = $sortedGroup->shift();

                foreach ($sortedGroup as $duplicate) {
                    $reason = ($duplicate->name_key === $primary->name_key)
                        ? 'exact_name_key'
                        : 'swapped_tokens';

                    $this->quarantineStudent(
                        student: $duplicate,
                        actor: $actor,
                        reason: $reason,
                        matchedStudent: $primary,
                        notes: "Doublon automatique détecté avec {$primary->full_name} (ID #{$primary->id})."
                    );
                    $quarantinedIds[] = $duplicate->id;
                    $duplicatesFound++;
                }
            }

            // 2. Détection des sous-ensembles de noms (ex: "KABILA JEAN" vs "KABILA MBAYO JEAN")
            $remaining = $students->reject(fn (Student $s) => in_array($s->id, $quarantinedIds, true));
            $byAuditoire = $remaining->groupBy(fn (Student $s) => (string) ($s->auditoire_id ?? '0'));

            foreach ($byAuditoire as $audStudents) {
                $tokenMap = [];
                foreach ($audStudents as $st) {
                    $sorted = $st->sorted_name_key ?: NameNormalizer::generateSortedKey($st->last_name, $st->middle_name, $st->first_name);
                    $tokens = array_values(array_filter(explode(' ', $sorted)));
                    $tokenMap[$st->id] = ['student' => $st, 'tokens' => $tokens];
                }

                foreach ($tokenMap as $idA => $itemA) {
                    if (in_array($idA, $quarantinedIds, true)) {
                        continue;
                    }

                    $tokensA = $itemA['tokens'];
                    if (count($tokensA) < 2) {
                        continue;
                    }

                    /** @var Student $studentA */
                    $studentA = $itemA['student'];

                    foreach ($tokenMap as $idB => $itemB) {
                        if ($idA === $idB || in_array($idB, $quarantinedIds, true)) {
                            continue;
                        }

                        $tokensB = $itemB['tokens'];
                        if (count($tokensB) <= count($tokensA)) {
                            continue;
                        }

                        // Si tous les tokens de A sont contenus dans B (nom plus complet)
                        if (count(array_diff($tokensA, $tokensB)) === 0) {
                            /** @var Student $studentB */
                            $studentB = $itemB['student'];

                            // On met en quarantaine celui qui a le moins d'activité (généralement le profil incomplet)
                            if (($studentA->confirmed_attendances_count ?? 0) <= ($studentB->confirmed_attendances_count ?? 0)) {
                                $this->quarantineStudent(
                                    student: $studentA,
                                    actor: $actor,
                                    reason: 'partial_match',
                                    matchedStudent: $studentB,
                                    notes: "Correspondance partielle avec le profil plus complet {$studentB->full_name} (ID #{$studentB->id})."
                                );
                                $quarantinedIds[] = $studentA->id;
                                $duplicatesFound++;
                                break;
                            }
                        }
                    }
                }
            }

            // 3. Détection des comptes/fiches fantômes sans aucune présence ni justification
            foreach ($remaining as $student) {
                if (in_array($student->id, $quarantinedIds, true)) {
                    continue;
                }

                // Ne jamais marquer un CP/CPA comme fantôme
                if ($student->user && in_array($student->user->role, ['cp', 'cpa', 'teacher'], true)) {
                    continue;
                }

                $hasActivity = ($student->total_attendances_count ?? 0) > 0
                    || ($student->total_justifications_count ?? 0) > 0;

                if (! $hasActivity && ($student->user_id === null || $student->enrolled_at === null)) {
                    $reason = $student->user_id === null ? 'phantom_orphan_sheet' : 'phantom_no_activity';
                    $this->quarantineStudent(
                        student: $student,
                        actor: $actor,
                        reason: $reason,
                        matchedStudent: null,
                        notes: 'Fiche sans compte lié ou sans inscription confirmée et 0 présence/justification.'
                    );
                    $quarantinedIds[] = $student->id;
                    $phantomsFound++;
                }
            }
        });

        $this->cacheService->invalidateLeaderboard();

        return [
            'duplicates_found' => $duplicatesFound,
            'phantoms_found' => $phantomsFound,
            'total_quarantined' => $duplicatesFound + $phantomsFound,
        ];
    }

    /**
     * Place un étudiant en quarantaine (table student_quarantines) et désactive temporairement son éventuel compte élève.
     */
    public function quarantineStudent(
        Student $student,
        User $actor,
        string $reason = 'manual_quarantine',
        ?Student $matchedStudent = null,
        ?string $notes = null
    ): StudentQuarantine {
        return DB::transaction(function () use ($student, $actor, $reason, $matchedStudent, $notes): StudentQuarantine {
            $student->update(['is_quarantined' => true]);

            $existingEntry = StudentQuarantine::where('student_id', $student->id)
                ->where('status', 'quarantined')
                ->first();

            if ($existingEntry) {
                $existingEntry->update([
                    'matched_student_id' => $matchedStudent?->id ?? $existingEntry->matched_student_id,
                    'reason' => $reason,
                    'notes' => $notes ?? $existingEntry->notes,
                ]);

                $this->cacheService->invalidateLeaderboard();

                return $existingEntry;
            }

            $entry = StudentQuarantine::create([
                'student_id' => $student->id,
                'user_id' => $student->user_id,
                'auditoire_id' => $student->auditoire_id,
                'matched_student_id' => $matchedStudent?->id,
                'reason' => $reason,
                'status' => 'quarantined',
                'student_name_snapshot' => $student->full_name,
                'student_email_snapshot' => $student->user?->email,
                'notes' => $notes,
                'detected_by' => $actor->id,
            ]);

            $this->cacheService->invalidateLeaderboard();

            return $entry;
        });
    }

    /**
     * Restaure un étudiant depuis la quarantaine vers la liste officielle active.
     */
    public function restore(StudentQuarantine $quarantine, User $actor): void
    {
        DB::transaction(function () use ($quarantine, $actor): void {
            if ($quarantine->student) {
                $quarantine->student->update([
                    'is_quarantined' => false,
                    'enrolled_at' => $quarantine->student->enrolled_at ?? now(),
                ]);
            }

            if ($quarantine->user) {
                $quarantine->user->update(['is_active' => true]);
            }

            $quarantine->update([
                'status' => 'restored',
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);
        });

        $this->cacheService->invalidateLeaderboard();
    }

    /**
     * Fusionne un doublon en quarantaine vers le compte principal :
     * transfère présences, justifications et commandes sans collision puis supprime le doublon.
     */
    public function mergeIntoPrimary(StudentQuarantine $quarantine, Student $primary, User $actor): void
    {
        DB::transaction(function () use ($quarantine, $primary, $actor): void {
            $duplicate = $quarantine->student;
            if (! $duplicate || $duplicate->id === $primary->id) {
                return;
            }

            // 1. Transférer les présences qui n'existent pas déjà sur le compte principal
            $duplicateAttendances = Attendance::where('student_id', $duplicate->id)->get();
            foreach ($duplicateAttendances as $att) {
                $existsOnPrimary = Attendance::where('class_session_id', $att->class_session_id)
                    ->where('student_id', $primary->id)
                    ->exists();

                if (! $existsOnPrimary) {
                    $att->update(['student_id' => $primary->id]);
                } else {
                    $att->delete();
                }
            }

            // 2. Transférer les justifications d'absence non en conflit
            $duplicateJustifs = AbsenceJustification::where('student_id', $duplicate->id)->get();
            foreach ($duplicateJustifs as $justif) {
                $existsOnPrimary = AbsenceJustification::where('class_session_id', $justif->class_session_id)
                    ->where('student_id', $primary->id)
                    ->exists();

                if (! $existsOnPrimary) {
                    $justif->update(['student_id' => $primary->id]);
                } else {
                    $justif->delete();
                }
            }

            // 3. Transférer les commandes de supports de cours
            MaterialOrder::where('student_id', $duplicate->id)
                ->update(['student_id' => $primary->id]);

            // 4. Si le principal n'avait pas encore de user_id et le doublon en avait un, le rattacher
            $duplicateUser = $duplicate->user;
            if ($primary->user_id === null && $duplicateUser !== null && $duplicateUser->role === 'student') {
                $duplicate->update(['user_id' => null]);
                $primary->update(['user_id' => $duplicateUser->id]);
                $duplicateUser = null;
            }

            // 5. Marquer la quarantaine comme fusionnée avant suppression du doublon
            $quarantine->update([
                'matched_student_id' => $primary->id,
                'status' => 'merged',
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
                'notes' => trim(($quarantine->notes ?? '')." Fusionné vers {$primary->full_name} (ID #{$primary->id})."),
            ]);

            // 6. Supprimer la fiche doublon et l'éventuel utilisateur élève fantôme
            $duplicate->delete();
            if ($duplicateUser && $duplicateUser->role === 'student') {
                $duplicateUser->delete();
            }
        });

        $this->cacheService->invalidateLeaderboard();
    }

    /**
     * Supprime définitivement un étudiant fantôme / doublon (en quarantaine ou direct).
     */
    public function permanentlyDeleteStudent(Student $student, User $actor, ?StudentQuarantine $quarantine = null): void
    {
        DB::transaction(function () use ($student, $actor, $quarantine): void {
            $user = $student->user;

            if (! $quarantine) {
                $quarantine = StudentQuarantine::create([
                    'student_id' => $student->id,
                    'user_id' => $student->user_id,
                    'auditoire_id' => $student->auditoire_id,
                    'reason' => 'manual_delete',
                    'status' => 'deleted',
                    'student_name_snapshot' => $student->full_name,
                    'student_email_snapshot' => $user?->email,
                    'notes' => 'Suppression directe par le professeur.',
                    'detected_by' => $actor->id,
                    'resolved_by' => $actor->id,
                    'resolved_at' => now(),
                ]);
            } else {
                $quarantine->update([
                    'status' => 'deleted',
                    'resolved_by' => $actor->id,
                    'resolved_at' => now(),
                ]);
            }

            $student->delete();

            if ($user && $user->role === 'student') {
                $user->delete();
            }
        });

        $this->cacheService->invalidateLeaderboard();
    }

    /**
     * Trie un groupe de doublons potentiels pour élire la fiche principale.
     *
     * @param  Collection<int, Student>  $group
     * @return Collection<int, Student>
     */
    private function sortByPrimaryPriority(Collection $group): Collection
    {
        return $group->sort(function (Student $a, Student $b): int {
            $attCmp = ($b->confirmed_attendances_count ?? 0) <=> ($a->confirmed_attendances_count ?? 0);
            if ($attCmp !== 0) {
                return $attCmp;
            }

            $userCmp = ($b->user_id !== null ? 1 : 0) <=> ($a->user_id !== null ? 1 : 0);
            if ($userCmp !== 0) {
                return $userCmp;
            }

            $enrolledCmp = ($b->enrolled_at !== null ? 1 : 0) <=> ($a->enrolled_at !== null ? 1 : 0);
            if ($enrolledCmp !== 0) {
                return $enrolledCmp;
            }

            return $a->id <=> $b->id;
        })->values();
    }
}
