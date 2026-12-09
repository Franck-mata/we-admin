<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreCpAccountRequest;
use App\Models\Auditoire;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use App\Services\TeamsMatchingService;
use App\Services\WeAdminCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CpAccountController extends Controller
{
    /**
     * Affiche la liste des comptes CP / CPA et des étudiants non vérifiés (RM-18, RM-20).
     */
    public function index(): View
    {
        $cpAccounts = User::whereIn('role', ['cp', 'cpa'])
            ->with(['student', 'auditoire'])
            ->orderBy('role')
            ->orderBy('last_name')
            ->get();

        $unverifiedStudents = User::where('role', 'student')
            ->whereNull('email_verified_at')
            ->with('auditoire')
            ->orderBy('created_at', 'desc')
            ->get();

        $auditoires = Auditoire::where('is_active', true)->orderBy('code')->get();
        $courses = Course::where('type', 'main')->orderBy('title')->get();

        return view('teacher.cp-accounts.index', [
            'cpAccounts' => $cpAccounts,
            'unverifiedStudents' => $unverifiedStudents,
            'auditoires' => $auditoires,
            'courses' => $courses,
        ]);
    }

    /**
     * Crée un compte CP ou CPA avec sa fiche étudiante liée (RM-18).
     */
    public function store(StoreCpAccountRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $lastName = (string) $request->input('last_name');
            $middleName = $request->input('middle_name') ? (string) $request->input('middle_name') : null;
            $firstName = (string) $request->input('first_name');
            $auditoireId = $request->input('auditoire_id')
                ?? Auditoire::where('code', 'AP2A')->value('id');

            // 1. Création du compte utilisateur (vérifié d'office par le titulaire, RM-20)
            $user = User::create([
                'role' => (string) $request->input('role'),
                'auditoire_id' => $auditoireId,
                'email' => mb_strtolower((string) $request->input('email'), 'UTF-8'),
                'password' => Hash::make((string) $request->input('password')),
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'email_verified_at' => now(),
                'must_change_password' => true,
                'profile_confirmed_at' => null,
                'is_active' => true,
            ]);

            // 2. Création immédiate de sa fiche sur la liste du cours (RM-18)
            Student::create([
                'user_id' => $user->id,
                'auditoire_id' => $auditoireId,
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'name_key' => NameNormalizer::generateKey($lastName, $middleName, $firstName),
                'enrolled_at' => now(), // Figure immédiatement sur la liste officielle
                'created_by_user_id' => Auth::id(),
            ]);

            // 3. Création ou liaison avec le cours principal si spécifié
            if ($request->filled('main_course_title')) {
                $courseTitle = trim((string) $request->input('main_course_title'));
                $auditoire = Auditoire::find($auditoireId);
                $mainCourseRef = Course::where('type', 'main')->first() ?? Course::first();

                $newCourse = Course::create([
                    'title' => $courseTitle,
                    'code' => Str::slug($courseTitle.'-'.($auditoire?->code ?? $auditoireId)),
                    'type' => 'main',
                    'teacher_id' => Auth::id(),
                    'auditoire_id' => $auditoireId,
                    'created_by_user_id' => Auth::id(),
                    'institution_name' => $mainCourseRef?->institution_name ?? 'ISIPA Shaumba',
                    'academic_year' => $mainCourseRef?->academic_year ?? '2026-2027',
                    'promotion' => $auditoire?->code ?? 'AP2A',
                ]);

                CourseSetting::create([
                    'course_id' => $newCourse->id,
                    'geo_lat' => $mainCourseRef?->settings?->geo_lat ?? -4.3267,
                    'geo_lng' => $mainCourseRef?->settings?->geo_lng ?? 15.3022,
                    'geo_radius_m' => $mainCourseRef?->settings?->geo_radius_m ?? 100,
                    'geo_max_accuracy_m' => $mainCourseRef?->settings?->geo_max_accuracy_m ?? 50,
                    'grading_tolerance_minutes' => 30,
                    'grading_step_minutes' => 30,
                    'grading_penalty_half_points' => 2,
                    'grading_max' => 10,
                    'absence_threshold_minutes' => 120,
                    'qr_ttl_seconds' => 15,
                    'qr_grace_slots' => 1,
                ]);
            } elseif ($request->filled('course_id')) {
                $course = Course::find($request->input('course_id'));
                if ($course && ! $course->auditoire_id) {
                    $course->update(['auditoire_id' => $auditoireId]);
                }
            }
        });

        $roleLabel = $request->input('role') === 'cp' ? 'Chef de promotion (CP)' : 'Chef de promotion adjoint (CPA)';

        app(WeAdminCacheService::class)->invalidateCourses();
        app(WeAdminCacheService::class)->invalidateLeaderboard();
        if ($createdUser = User::where('email', mb_strtolower((string) $request->input('email'), 'UTF-8'))->first()) {
            app(TeamsMatchingService::class)->syncForUser($createdUser);
        }

        return redirect()->route('teacher.cp-accounts.index')
            ->with('success', "Le compte {$roleLabel} a été créé avec succès.");
    }

    /**
     * Active ou désactive un compte CP/CPA.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->isTeacher()) {
            return back()->with('error', 'Le compte titulaire ne peut pas être désactivé.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'activé' : 'désactivé';

        return back()->with('success', "Le compte de {$user->full_name} a été {$status}.");
    }

    /**
     * Met à jour les informations d'un compte CP/CPA (rôle, auditoire, identité, e-mail).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isTeacher()) {
            return back()->with('error', 'Le compte titulaire ne peut pas être modifié ici.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:cp,cpa'],
            'auditoire_id' => ['required', 'exists:auditoires,id'],
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        $lastName = trim((string) $validated['last_name']);
        $middleName = ! empty($validated['middle_name']) ? trim((string) $validated['middle_name']) : null;
        $firstName = trim((string) $validated['first_name']);

        DB::transaction(function () use ($user, $validated, $lastName, $middleName, $firstName): void {
            $user->update([
                'role' => $validated['role'],
                'auditoire_id' => (int) $validated['auditoire_id'],
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'first_name' => $firstName,
                'email' => mb_strtolower(trim((string) $validated['email']), 'UTF-8'),
            ]);

            if ($user->student) {
                $user->student->update([
                    'auditoire_id' => (int) $validated['auditoire_id'],
                    'last_name' => $lastName,
                    'middle_name' => $middleName,
                    'first_name' => $firstName,
                    'name_key' => NameNormalizer::generateKey($lastName, $middleName, $firstName),
                    'sorted_name_key' => NameNormalizer::generateSortedKey($lastName, $middleName, $firstName),
                ]);
            }
        });

        app(WeAdminCacheService::class)->invalidateLeaderboard();

        return back()->with('success', "Le compte de {$user->full_name} a été mis à jour.");
    }

    /**
     * Supprime un compte CP/CPA (ou le rétrograde en simple étudiant s'il possède des séances).
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->isTeacher()) {
            return back()->with('error', 'Le compte titulaire ne peut pas être supprimé.');
        }

        $name = $user->full_name;
        $hasSessions = ClassSession::where('owner_id', $user->id)
            ->orWhere('created_by', $user->id)
            ->exists();

        if ($hasSessions) {
            $user->update([
                'role' => 'student',
                'is_active' => false,
            ]);

            return back()->with('success', "{$name} possède un historique de séances : ses droits CP/CPA ont été retirés et le compte a été désactivé.");
        }

        DB::transaction(function () use ($user): void {
            if ($user->student) {
                $user->student->delete();
            }
            $user->delete();
        });

        app(WeAdminCacheService::class)->invalidateLeaderboard();

        return back()->with('success', "Le compte CP/CPA {$name} a été supprimé.");
    }

    /**
     * Réinitialise le mot de passe d'un CP/CPA avec un nouveau mot de passe provisoire.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ], [
            'password.required' => 'Le nouveau mot de passe provisoire est obligatoire.',
            'password.min' => 'Le mot de passe doit comporter au moins 8 caractères.',
        ]);

        $user->update([
            'password' => Hash::make((string) $request->input('password')),
            'must_change_password' => true,
        ]);

        return back()->with('success', "Le mot de passe provisoire de {$user->full_name} a été mis à jour.");
    }

    /**
     * Marque manuellement l'e-mail d'un étudiant comme vérifié (RM-20).
     */
    public function verifyStudentEmail(User $user): RedirectResponse
    {
        if ($user->role !== 'student') {
            return back()->with('error', 'Cette action concerne uniquement les étudiants.');
        }

        if ($user->hasVerifiedEmail()) {
            return back()->with('info', 'L\'adresse e-mail de cet étudiant est déjà vérifiée.');
        }

        $user->markEmailAsVerified();

        return back()->with('success', "L'e-mail de {$user->full_name} a été validé manuellement.");
    }
}
