<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Auditoire;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\StudentQuarantine;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudExportsAndQuarantineTest extends TestCase
{
    use RefreshDatabase;

    private Auditoire $ap2a;

    private User $teacher;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ap2a = Auditoire::firstOrCreate(
            ['code' => 'AP2A'],
            ['name' => 'AP2A - Administration Web', 'is_active' => true]
        );

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'auditoire_id' => $this->ap2a->id,
        ]);

        $this->course = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'auditoire_id' => $this->ap2a->id,
            'type' => 'main',
            'promotion' => 'AP2A',
        ]);

        CourseSetting::factory()->create(['course_id' => $this->course->id]);
    }

    public function test_teacher_can_export_session_in_pdf_and_word(): void
    {
        $session = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'open',
            'opens_at' => now()->subMinutes(15),
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHours(2),
            'closed_at' => null,
        ]);

        $student = Student::factory()->create([
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'MUKENDI',
            'first_name' => 'Jean',
            'enrolled_at' => now()->subDay(),
        ]);

        Attendance::create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'arrived_at' => now(),
            'source' => 'qr',
            'status' => 'confirmed',
            'score' => 10.0,
            'minutes_late' => 0,
        ]);

        // La page du jour doit exposer les liens PDF et Word
        $todayRes = $this->actingAs($this->teacher)->get(route('teacher.today'));
        $todayRes->assertOk();
        $todayRes->assertSee('PDF du jour');
        $todayRes->assertSee('Word du jour');

        // Export PDF
        $pdfRes = $this->actingAs($this->teacher)->get(route('teacher.exports.session.pdf', $session));
        $pdfRes->assertOk();
        $pdfRes->assertSee('MUKENDI');

        // Export Word (.doc)
        $wordRes = $this->actingAs($this->teacher)->get(route('teacher.exports.session.word', $session));
        $wordRes->assertOk();
        $wordRes->assertHeader('Content-Type', 'application/msword; charset=UTF-8');
        $wordRes->assertSee('MUKENDI');
    }

    public function test_cp_can_export_activity_list_in_pdf_and_word_with_ownership_check(): void
    {
        $cp1 = User::factory()->create(['role' => 'cp', 'auditoire_id' => $this->ap2a->id]);
        $cp2 = User::factory()->create(['role' => 'cpa', 'auditoire_id' => $this->ap2a->id]);

        $activityCourse = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'auditoire_id' => $this->ap2a->id,
            'type' => 'activity',
            'title' => 'Séminaire Réseaux',
        ]);

        $activitySession = ClassSession::factory()->create([
            'course_id' => $activityCourse->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $cp1->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
            'status' => 'open',
            'opens_at' => now()->subMinutes(10),
            'starts_at' => now(),
            'ends_at' => now()->addHours(2),
            'closed_at' => null,
        ]);

        $student = Student::factory()->create([
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'KALONJI',
            'first_name' => 'Paul',
        ]);

        Attendance::create([
            'class_session_id' => $activitySession->id,
            'student_id' => $student->id,
            'arrived_at' => now(),
            'source' => 'qr',
            'status' => 'confirmed',
            'score' => 10.0,
            'minutes_late' => 0,
        ]);

        // Propriétaire CP1 exporte en PDF et Word
        $this->actingAs($cp1)->get(route('cp.activities.export-pdf', $activitySession))
            ->assertOk()
            ->assertSee('Séminaire Réseaux')
            ->assertSee('KALONJI');

        $this->actingAs($cp1)->get(route('cp.activities.export-word', $activitySession))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/msword; charset=UTF-8')
            ->assertSee('KALONJI');

        // Autre CP/CPA bloqué en 403
        $this->actingAs($cp2)->get(route('cp.activities.export-pdf', $activitySession))->assertForbidden();
        $this->actingAs($cp2)->get(route('cp.activities.export-word', $activitySession))->assertForbidden();
    }

    public function test_teacher_and_cp_crud_operations_are_role_secured(): void
    {
        $cp = User::factory()->create(['role' => 'cp', 'auditoire_id' => $this->ap2a->id]);
        $studentUser = User::factory()->create(['role' => 'student', 'auditoire_id' => $this->ap2a->id]);
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'ANCIEN',
            'first_name' => 'Nom',
            'enrolled_at' => now(),
        ]);

        // Un CP ne peut pas modifier/supprimer un étudiant ni un auditoire
        $this->actingAs($cp)->patch(route('teacher.students.update', $student), [
            'last_name' => 'Pirate',
            'first_name' => 'Test',
            'auditoire_id' => $this->ap2a->id,
        ])->assertForbidden();

        // Le professeur peut modifier l'étudiant
        $this->actingAs($this->teacher)->patch(route('teacher.students.update', $student), [
            'last_name' => 'NOUVEAU',
            'middle_name' => 'MBAYO',
            'first_name' => 'Nom',
            'auditoire_id' => $this->ap2a->id,
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame('NOUVEAU', $student->last_name);
        $this->assertSame('mbayo nom nouveau', $student->sorted_name_key);

        // Auditoire CRUD : création, modification, suppression sécurisée
        $emptyAud = Auditoire::create(['code' => 'P9Z', 'name' => 'Test Auditoire', 'is_active' => true]);
        $this->actingAs($this->teacher)->patch(route('teacher.auditoires.update', $emptyAud), [
            'code' => 'P9Z',
            'name' => 'Test Auditoire Modifié',
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('auditoires', ['id' => $emptyAud->id, 'name' => 'Test Auditoire Modifié']);

        $this->actingAs($this->teacher)->delete(route('teacher.auditoires.destroy', $emptyAud))->assertRedirect();
        $this->assertDatabaseMissing('auditoires', ['id' => $emptyAud->id]);

        // Suppression AP2A interdite
        $this->actingAs($this->teacher)->delete(route('teacher.auditoires.destroy', $this->ap2a))->assertRedirect();
        $this->assertDatabaseHas('auditoires', ['id' => $this->ap2a->id]);

        // CP peut modifier et supprimer sa propre séance d'activité
        $actCourse = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'auditoire_id' => $this->ap2a->id,
            'type' => 'activity',
            'title' => 'Atelier Git',
        ]);
        $actSession = ClassSession::factory()->create([
            'course_id' => $actCourse->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $cp->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
        ]);

        $this->actingAs($cp)->patch(route('cp.activities.update', $actSession), [
            'title' => 'Atelier Git & GitHub',
            'starts_at' => '09:00',
            'ends_at' => '12:00',
            'radius_m' => 150,
        ])->assertRedirect();
        $this->assertDatabaseHas('courses', ['id' => $actCourse->id, 'title' => 'Atelier Git & GitHub']);

        $this->actingAs($cp)->delete(route('cp.activities.destroy', $actSession))->assertRedirect();
        $this->assertDatabaseMissing('class_sessions', ['id' => $actSession->id]);
    }

    public function test_duplicate_registration_is_quarantined_and_can_be_merged_or_deleted(): void
    {
        // 1. Premier étudiant légitime inscrit
        $this->post('/register', [
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'KABILA',
            'middle_name' => 'MBAYO',
            'first_name' => 'Jean',
            'email' => 'jean.kabila@isipa.cd',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
        ])->assertRedirect('/student/dashboard');

        $this->post('/logout');

        // 2. Deuxième inscription avec inversion d'ordre des noms -> doit créer un doublon en quarantaine sans écraser le 1er compte
        $this->post('/register', [
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'Jean',
            'middle_name' => 'KABILA',
            'first_name' => 'MBAYO',
            'email' => 'jean.kabila.bis@isipa.cd',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
        ])->assertRedirect('/student/dashboard');

        // Le 1er compte n'a PAS été écrasé
        $this->assertDatabaseHas('users', ['email' => 'jean.kabila@isipa.cd']);
        $this->assertDatabaseHas('users', ['email' => 'jean.kabila.bis@isipa.cd']);

        $primaryStudent = Student::whereHas('user', fn ($q) => $q->where('email', 'jean.kabila@isipa.cd'))->firstOrFail();
        $dupStudent = Student::whereHas('user', fn ($q) => $q->where('email', 'jean.kabila.bis@isipa.cd'))->firstOrFail();

        $this->assertFalse($primaryStudent->is_quarantined);
        $this->assertTrue($dupStudent->is_quarantined);
        $this->assertDatabaseHas('student_quarantines', [
            'student_id' => $dupStudent->id,
            'matched_student_id' => $primaryStudent->id,
            'reason' => 'swapped_tokens',
            'status' => 'quarantined',
        ]);

        // Le classement exclut l'étudiant en quarantaine
        $leaderboard = app(StatsService::class)->getLeaderboard(auditoireId: $this->ap2a->id);
        $this->assertCount(1, $leaderboard);
        $this->assertSame($primaryStudent->id, $leaderboard->first()['student']->id);

        // Le professeur peut fusionner le doublon vers le compte principal
        $quarantine = StudentQuarantine::where('student_id', $dupStudent->id)->firstOrFail();
        $this->actingAs($this->teacher)->post(route('teacher.students.quarantine.merge', $quarantine), [
            'primary_student_id' => $primaryStudent->id,
        ])->assertRedirect();

        $this->assertDatabaseMissing('students', ['id' => $dupStudent->id]);
        $this->assertDatabaseMissing('users', ['email' => 'jean.kabila.bis@isipa.cd']);
        $this->assertDatabaseHas('student_quarantines', [
            'id' => $quarantine->id,
            'status' => 'merged',
        ]);
    }

    public function test_teacher_can_detect_phantoms_and_permanently_delete_them(): void
    {
        // Fiche fantôme sans compte et sans présence
        $phantom = Student::create([
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'FANTOME',
            'first_name' => 'Inconnu',
            'name_key' => 'fantome inconnu',
            'enrolled_at' => null,
        ]);

        $this->actingAs($this->teacher)
            ->post(route('teacher.students.quarantine.detect'))
            ->assertRedirect();

        $phantom->refresh();
        $this->assertTrue($phantom->is_quarantined);

        $quarantine = StudentQuarantine::where('student_id', $phantom->id)->firstOrFail();

        // Suppression définitive depuis la quarantaine
        $this->actingAs($this->teacher)
            ->delete(route('teacher.students.quarantine.destroy', $quarantine))
            ->assertRedirect();

        $this->assertDatabaseMissing('students', ['id' => $phantom->id]);
        $this->assertDatabaseHas('student_quarantines', [
            'id' => $quarantine->id,
            'status' => 'deleted',
        ]);
    }
}
