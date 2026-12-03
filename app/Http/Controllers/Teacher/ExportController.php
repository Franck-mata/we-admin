<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use App\Services\StatsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExportController extends Controller
{
    public function __construct(
        protected StatsService $statsService
    ) {}

    /**
     * Centre des exports.
     */
    public function index(Request $request): View
    {
        $teacher = $request->user();
        $course = Course::where('teacher_id', $teacher->id)->first() ?? Course::first();
        $sessions = ClassSession::where('owner_id', $teacher->id)
            ->where('session_type', 'main')
            ->orderByDesc('starts_at')
            ->get();
        $pendingCount = Attendance::where('status', 'pending')
            ->whereHas('classSession', fn ($q) => $q->where('owner_id', $teacher->id))
            ->count();

        return view('teacher.exports.index', [
            'course' => $course,
            'sessions' => $sessions,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Export Bilan du cours en Excel (Format SpreadsheetML multi-feuilles avec Matrice des séances - Section 4.4).
     */
    public function courseSummaryExcel(Request $request): Response
    {
        $auditoireId = $request->filled('auditoire_id') ? (int) $request->query('auditoire_id') : null;
        $course = Course::with('teacher')
            ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->first() ?? Course::with('teacher')->first();
        $leaderboard = $this->statsService->getLeaderboard(auditoireId: $auditoireId);
        $terminatedSessions = $this->statsService->getTerminatedSessions($course, $auditoireId);

        // Données matrice
        $studentAttendances = Attendance::where('status', 'confirmed')->get()->groupBy('student_id');
        $studentJustifications = AbsenceJustification::all()->groupBy('student_id');

        $now = Carbon::now(config('app.timezone'));
        $filename = 'WeAdmin_Bilan_Cours_'.str_replace(' ', '_', $course->code).'_'.$now->format('Ymd_His').'.xls';

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>'."\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'."\n";
        $xml .= ' xmlns:o="urn:schemas-microsoft-com:office:office"'."\n";
        $xml .= ' xmlns:x="urn:schemas-microsoft-com:office:excel"'."\n";
        $xml .= ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'."\n";

        // Styles
        $xml .= '<Styles>'."\n";
        $xml .= '<Style ss:ID="Default" ss:Name="Normal"><Font ss:FontName="Calibri" ss:Size="11"/><Alignment ss:Vertical="Center"/></Style>'."\n";
        $xml .= '<Style ss:ID="Header"><Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#003366"/></Style>'."\n";
        $xml .= '<Style ss:ID="Meta"><Font ss:FontName="Calibri" ss:Size="10" ss:Italic="1"/></Style>'."\n";
        $xml .= '<Style ss:ID="ColHeader"><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#343A40" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center"/></Style>'."\n";
        $xml .= '<Style ss:ID="CellBold"><Font ss:FontName="Calibri" ss:Bold="1"/></Style>'."\n";
        $xml .= '<Style ss:ID="CellCenter"><Alignment ss:Horizontal="Center"/></Style>'."\n";
        $xml .= '</Styles>'."\n";

        // FEUILLE 1 : Bilan Global
        $xml .= '<Worksheet ss:Name="Bilan Global">'."\n";
        $xml .= '<Table>'."\n";
        $xml .= '<Column ss:Width="40"/>'."\n";
        $xml .= '<Column ss:Width="110"/>'."\n";
        $xml .= '<Column ss:Width="110"/>'."\n";
        $xml .= '<Column ss:Width="110"/>'."\n";
        $xml .= '<Column ss:Width="100"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";
        $xml .= '<Column ss:Width="90"/>'."\n";

        // En-tête
        $xml .= '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">'.htmlspecialchars("BILAN OFFICIEL DU COURS : {$course->title} ({$course->code})").'</Data></Cell></Row>'."\n";
        $xml .= '<Row><Cell ss:StyleID="Meta"><Data ss:Type="String">'.htmlspecialchars("Institut : {$course->institution_name} | Titulaire : {$course->teacher->full_name} | Année : {$course->academic_year}").'</Data></Cell></Row>'."\n";
        $xml .= '<Row><Cell ss:StyleID="Meta"><Data ss:Type="String">'.htmlspecialchars("Date d'édition : {$now->format('d/m/Y H:i:s')}").'</Data></Cell></Row>'."\n";
        $xml .= '<Row></Row>'."\n";

        // Ligne d'en-tête tableau (Section 4.4)
        $xml .= '<Row>'."\n";
        $headers = [
            'N°', 'Nom', 'Postnom', 'Prénom', 'Séances comptabilisées',
            'Présent à l\'heure', 'Présent en retard', 'Absences justifiées',
            'Absences non justifiées', 'Somme des cotes', 'Moyenne /10', 'Taux de présence',
        ];
        foreach ($headers as $h) {
            $xml .= '<Cell ss:StyleID="ColHeader"><Data ss:Type="String">'.htmlspecialchars($h).'</Data></Cell>'."\n";
        }
        $xml .= '</Row>'."\n";

        // Lignes données
        foreach ($leaderboard as $idx => $row) {
            $st = $row['student'];
            $s = $row['stats'];
            $xml .= '<Row>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.($idx + 1).'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellBold"><Data ss:Type="String">'.htmlspecialchars($st->last_name).'</Data></Cell>'."\n";
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($st->middle_name ?? '').'</Data></Cell>'."\n";
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($st->first_name).'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['counted_sessions'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['on_time_count'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['late_count'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['justified_count'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['unjustified_count'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['total_score'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$s['average_score'].'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">'.$s['attendance_rate'].'%</Data></Cell>'."\n";
            $xml .= '</Row>'."\n";
        }
        $xml .= '</Table>'."\n";
        $xml .= '</Worksheet>'."\n";

        // FEUILLE 2 : Matrice Étudiants × Séances (Section 4.4)
        $xml .= '<Worksheet ss:Name="Matrice des séances">'."\n";
        $xml .= '<Table>'."\n";
        $xml .= '<Column ss:Width="40"/>'."\n";
        $xml .= '<Column ss:Width="180"/>'."\n";
        foreach ($terminatedSessions as $s) {
            $xml .= '<Column ss:Width="70"/>'."\n";
        }

        // En-têtes matrice
        $xml .= '<Row>'."\n";
        $xml .= '<Cell ss:StyleID="ColHeader"><Data ss:Type="String">N°</Data></Cell>'."\n";
        $xml .= '<Cell ss:StyleID="ColHeader"><Data ss:Type="String">Nom complet</Data></Cell>'."\n";
        foreach ($terminatedSessions as $ts) {
            $xml .= '<Cell ss:StyleID="ColHeader"><Data ss:Type="String">'.htmlspecialchars($ts->starts_at->format('d/m')).'</Data></Cell>'."\n";
        }
        $xml .= '</Row>'."\n";

        // Lignes étudiants
        foreach ($leaderboard as $idx => $row) {
            $st = $row['student'];
            $stAtts = $studentAttendances->get($st->id, collect())->keyBy('class_session_id');
            $stJustifs = $studentJustifications->get($st->id, collect())->keyBy('class_session_id');

            $xml .= '<Row>'."\n";
            $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.($idx + 1).'</Data></Cell>'."\n";
            $xml .= '<Cell ss:StyleID="CellBold"><Data ss:Type="String">'.htmlspecialchars($st->full_name).'</Data></Cell>'."\n";

            foreach ($terminatedSessions as $ts) {
                if ($stAtts->has($ts->id)) {
                    $score = $stAtts->get($ts->id)->score;
                    $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$score.'</Data></Cell>'."\n";
                } elseif ($stJustifs->has($ts->id) && $stJustifs->get($ts->id)->status === 'justified') {
                    $score = $stJustifs->get($ts->id)->score;
                    $xml .= $score === null
                        ? '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">AJ</Data></Cell>'."\n"
                        : '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">'.$score.'</Data></Cell>'."\n";
                } elseif ($stJustifs->has($ts->id) && $stJustifs->get($ts->id)->status === 'pending') {
                    $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="String">Alerte en attente</Data></Cell>'."\n";
                } else {
                    $xml .= '<Cell ss:StyleID="CellCenter"><Data ss:Type="Number">0</Data></Cell>'."\n";
                }
            }
            $xml .= '</Row>'."\n";
        }

        $xml .= '</Table>'."\n";
        $xml .= '</Worksheet>'."\n";
        $xml .= '</Workbook>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Export Bilan du cours en PDF (Vue imprimable officielle - Section 4.4).
     */
    public function courseSummaryPdf(Request $request): View
    {
        $auditoireId = $request->filled('auditoire_id') ? (int) $request->query('auditoire_id') : null;
        $course = Course::with('teacher')
            ->when($auditoireId, fn ($q) => $q->where('auditoire_id', $auditoireId))
            ->first() ?? Course::with('teacher')->first();
        $leaderboard = $this->statsService->getLeaderboard(auditoireId: $auditoireId);
        $now = Carbon::now(config('app.timezone'));

        return view('teacher.exports.course-pdf', [
            'course' => $course,
            'leaderboard' => $leaderboard,
            'printedAt' => $now,
        ]);
    }

    /**
     * Export Fiche d'une séance en Excel (Section 4.4).
     */
    public function sessionSheetExcel(ClassSession $session, Request $request): Response
    {
        $teacher = $request->user();
        if (! $session->isOwnedBy($teacher) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $attendances = Attendance::with('student')
            ->where('class_session_id', $session->id)
            ->where('status', 'confirmed')
            ->orderBy('arrived_at')
            ->get();

        $confirmedStudentIds = $attendances->pluck('student_id');
        $justified = AbsenceJustification::where('class_session_id', $session->id)
            ->whereIn('status', ['pending', 'justified', 'rejected'])
            ->get()
            ->keyBy('student_id');

        $absents = Student::active()
            ->whereNotNull('enrolled_at')
            ->when($session->auditoire_id, fn ($q) => $q->where('auditoire_id', $session->auditoire_id))
            ->whereNotIn('id', $confirmedStudentIds)
            ->orderBy('last_name')
            ->get();

        $filename = 'WeAdmin_Seance_'.$session->starts_at->format('Y-m-d').'.xls';

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>'."\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'."\n";
        $xml .= ' xmlns:o="urn:schemas-microsoft-com:office:office"'."\n";
        $xml .= ' xmlns:x="urn:schemas-microsoft-com:office:excel"'."\n";
        $xml .= ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'."\n";
        $xml .= '<Styles>'."\n";
        $xml .= '<Style ss:ID="Default" ss:Name="Normal"><Font ss:FontName="Calibri" ss:Size="11"/></Style>'."\n";
        $xml .= '<Style ss:ID="Header"><Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1"/></Style>'."\n";
        $xml .= '<Style ss:ID="ColHeader"><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#007BFF" ss:Pattern="Solid"/></Style>'."\n";
        $xml .= '<Style ss:ID="ColHeaderRed"><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#DC3545" ss:Pattern="Solid"/></Style>'."\n";
        $xml .= '</Styles>'."\n";

        $xml .= '<Worksheet ss:Name="Présences de la séance">'."\n";
        $xml .= '<Table>'."\n";
        $xml .= '<Column ss:Width="40"/><Column ss:Width="160"/><Column ss:Width="80"/><Column ss:Width="100"/><Column ss:Width="100"/>'."\n";

        $xml .= '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">'.htmlspecialchars("FICHE DE PRÉSENCE - {$session->course->title}").'</Data></Cell></Row>'."\n";
        $xml .= '<Row><Cell><Data ss:Type="String">'.htmlspecialchars("Séance du {$session->starts_at->format('d/m/Y')} ({$session->starts_at->format('H:i')} - {$session->ends_at->format('H:i')})").'</Data></Cell></Row>'."\n";
        $xml .= '<Row></Row>'."\n";

        // Présents
        $xml .= '<Row><Cell ss:StyleID="ColHeader"><Data ss:Type="String">N°</Data></Cell><Cell ss:StyleID="ColHeader"><Data ss:Type="String">Nom complet</Data></Cell><Cell ss:StyleID="ColHeader"><Data ss:Type="String">Cote /10</Data></Cell><Cell ss:StyleID="ColHeader"><Data ss:Type="String">Heure arrivée</Data></Cell><Cell ss:StyleID="ColHeader"><Data ss:Type="String">Origine</Data></Cell></Row>'."\n";
        foreach ($attendances as $idx => $att) {
            $xml .= '<Row>';
            $xml .= '<Cell><Data ss:Type="Number">'.($idx + 1).'</Data></Cell>';
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($att->student->full_name).'</Data></Cell>';
            $xml .= '<Cell><Data ss:Type="Number">'.$att->score.'</Data></Cell>';
            $xml .= '<Cell><Data ss:Type="String">'.$att->arrived_at->format('H:i:s').'</Data></Cell>';
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($att->source).'</Data></Cell>';
            $xml .= '</Row>'."\n";
        }

        $xml .= '<Row></Row>'."\n";
        $xml .= '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">ABSENTS RÉPERTORIÉS</Data></Cell></Row>'."\n";
        $xml .= '<Row><Cell ss:StyleID="ColHeaderRed"><Data ss:Type="String">N°</Data></Cell><Cell ss:StyleID="ColHeaderRed"><Data ss:Type="String">Nom complet</Data></Cell><Cell ss:StyleID="ColHeaderRed"><Data ss:Type="String">Statut</Data></Cell><Cell ss:StyleID="ColHeaderRed"><Data ss:Type="String">Motif</Data></Cell></Row>'."\n";
        foreach ($absents as $idx => $ab) {
            $justification = $justified->get($ab->id);
            $xml .= '<Row>';
            $xml .= '<Cell><Data ss:Type="Number">'.($idx + 1).'</Data></Cell>';
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($ab->full_name).'</Data></Cell>';
            $status = match ($justification?->status) {
                'justified' => 'Absence justifiée'.($justification->score !== null ? ' ('.$justification->score.'/10)' : ''),
                'pending' => 'Alerte en attente',
                'rejected' => 'Alerte refusée',
                default => 'Non justifiée',
            };
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($status).'</Data></Cell>';
            $xml .= '<Cell><Data ss:Type="String">'.htmlspecialchars($justification?->reason ?? '').'</Data></Cell>';
            $xml .= '</Row>'."\n";
        }

        $xml .= '</Table>'."\n";
        $xml .= '</Worksheet>'."\n";
        $xml .= '</Workbook>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Export Fiche d'une séance en PDF imprimable (Section 4.4).
     */
    public function sessionSheetPdf(ClassSession $session, Request $request): View
    {
        $teacher = $request->user();
        if (! $session->isOwnedBy($teacher) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $attendances = Attendance::with('student')
            ->where('class_session_id', $session->id)
            ->where('status', 'confirmed')
            ->orderBy('arrived_at')
            ->get();

        $confirmedStudentIds = $attendances->pluck('student_id');
        $justified = AbsenceJustification::where('class_session_id', $session->id)
            ->whereIn('status', ['pending', 'justified', 'rejected'])
            ->get()
            ->keyBy('student_id');

        $absents = Student::active()
            ->whereNotNull('enrolled_at')
            ->when($session->auditoire_id, fn ($q) => $q->where('auditoire_id', $session->auditoire_id))
            ->whereNotIn('id', $confirmedStudentIds)
            ->orderBy('last_name')
            ->get()
            ->map(function ($st) use ($justified) {
                $justif = $justified->get($st->id);
                $st->is_justified = $justif?->status === 'justified';
                $st->absence_status = $justif?->status;
                $st->absence_score = $justif?->score;
                $st->justification_reason = $justif?->reason;

                return $st;
            });

        return view('teacher.exports.session-pdf', [
            'session' => $session,
            'attendances' => $attendances,
            'absents' => $absents,
            'printedAt' => Carbon::now(config('app.timezone')),
        ]);
    }

    /**
     * Export Fiche d'une séance / liste du jour au format Word (.doc).
     */
    public function sessionSheetWord(ClassSession $session, Request $request): Response
    {
        $teacher = $request->user();
        if (! $session->isOwnedBy($teacher) || $session->session_type !== 'main') {
            abort(403, 'Accès non autorisé à cette séance.');
        }

        $session->loadMissing(['course', 'auditoire']);

        $attendances = Attendance::with('student')
            ->where('class_session_id', $session->id)
            ->where('status', 'confirmed')
            ->orderBy('arrived_at')
            ->get();

        $confirmedStudentIds = $attendances->pluck('student_id');
        $justified = AbsenceJustification::where('class_session_id', $session->id)
            ->whereIn('status', ['pending', 'justified', 'rejected'])
            ->get()
            ->keyBy('student_id');

        $absents = Student::active()
            ->whereNotNull('enrolled_at')
            ->when($session->auditoire_id, fn ($q) => $q->where('auditoire_id', $session->auditoire_id))
            ->whereNotIn('id', $confirmedStudentIds)
            ->orderBy('last_name')
            ->get()
            ->map(function ($st) use ($justified) {
                $justif = $justified->get($st->id);
                $st->is_justified = $justif?->status === 'justified';
                $st->absence_status = $justif?->status;
                $st->absence_score = $justif?->score;
                $st->justification_reason = $justif?->reason;

                return $st;
            });

        $content = view('teacher.exports.session-word', [
            'session' => $session,
            'attendances' => $attendances,
            'absents' => $absents,
            'printedAt' => Carbon::now(config('app.timezone')),
        ])->render();

        $filename = 'WeAdmin_Seance_'.$session->starts_at->format('Y-m-d').'.doc';

        return response($content, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
