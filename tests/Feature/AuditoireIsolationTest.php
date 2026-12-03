<?php

namespace Tests\Feature;

use App\Models\Auditoire;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\QrTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoireIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Auditoire $ap2a;

    private Auditoire $p1a;

    private User $teacher;

    private Course $courseAp2a;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ap2a = Auditoire::firstOrCreate(
            ['code' => 'AP2A'],
            ['name' => 'AP2A - Administration Web', 'is_active' => true]
        );

        $this->p1a = Auditoire::firstOrCreate(
            ['code' => 'P1A'],
            ['name' => 'P1A - Première Graduat A', 'is_active' => true]
        );

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'auditoire_id' => $this->ap2a->id,
        ]);

        $this->courseAp2a = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'auditoire_id' => $this->ap2a->id,
            'type' => 'main',
            'promotion' => 'AP2A',
        ]);

        CourseSetting::factory()->create([
            'course_id' => $this->courseAp2a->id,
            'geo_lat' => -4.3267,
            'geo_lng' => 15.3022,
            'geo_radius_m' => 150,
            'geo_max_accuracy_m' => 100,
        ]);
    }

    public function test_student_from_p1a_cannot_scan_ap2a_session_qr(): void
    {
        $studentUser = User::factory()->create([
            'role' => 'student',
            'auditoire_id' => $this->p1a->id,
        ]);

        Student::factory()->create([
            'user_id' => $studentUser->id,
            'auditoire_id' => $this->p1a->id,
            'enrolled_at' => now()->subDay(),
        ]);

        $sessionAp2a = ClassSession::factory()->create([
            'course_id' => $this->courseAp2a->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'open',
            'opens_at' => now()->subMinutes(10),
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHours(2),
            'closed_at' => null,
            'lat' => -4.3267,
            'lng' => 15.3022,
            'radius_m' => 150,
        ]);

        $qrData = app(QrTokenService::class)->generateToken($sessionAp2a);

        $response = $this->actingAs($studentUser)->postJson(route('api.student.scan'), [
            'token' => $qrData['token'],
            'lat' => -4.3267,
            'lng' => 15.3022,
            'accuracy' => 10,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('code', 'AUDITOIRE_MISMATCH');
    }

    public function test_student_from_p1a_only_sees_p1a_sessions_in_dashboard_and_history(): void
    {
        $studentUser = User::factory()->create([
            'role' => 'student',
            'auditoire_id' => $this->p1a->id,
        ]);

        Student::factory()->create([
            'user_id' => $studentUser->id,
            'auditoire_id' => $this->p1a->id,
            'enrolled_at' => now()->subDays(2),
        ]);

        $courseP1a = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'auditoire_id' => $this->p1a->id,
            'title' => 'Algorithmique P1A',
            'type' => 'main',
            'promotion' => 'P1A',
        ]);

        // Séance ouverte AP2A (ne doit pas apparaître pour l'étudiant P1A)
        ClassSession::factory()->create([
            'course_id' => $this->courseAp2a->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'open',
            'opens_at' => now()->subMinutes(5),
            'starts_at' => now(),
            'ends_at' => now()->addHours(2),
            'closed_at' => null,
        ]);

        // Séance fermée AP2A dans le passé
        ClassSession::factory()->create([
            'course_id' => $this->courseAp2a->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'closed',
            'opens_at' => now()->subDay()->subHours(2),
            'starts_at' => now()->subDay()->subHours(2),
            'ends_at' => now()->subDay(),
            'closed_at' => now()->subDay(),
        ]);

        // Séance fermée P1A dans le passé
        ClassSession::factory()->create([
            'course_id' => $courseP1a->id,
            'auditoire_id' => $this->p1a->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'closed',
            'opens_at' => now()->subDay()->subHours(2),
            'starts_at' => now()->subDay()->subHours(2),
            'ends_at' => now()->subDay(),
            'closed_at' => now()->subDay(),
        ]);

        $dashboardResponse = $this->actingAs($studentUser)->get(route('student.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertDontSee($this->courseAp2a->title);
        $dashboardResponse->assertSee('Algorithmique P1A');

        $historyResponse = $this->actingAs($studentUser)->get(route('student.history'));
        $historyResponse->assertOk();
        $historyResponse->assertDontSee($this->courseAp2a->title);
        $historyResponse->assertSee('Algorithmique P1A');
    }

    public function test_cp_from_p1a_only_sees_and_projects_p1a_sessions(): void
    {
        $cpP1a = User::factory()->create([
            'role' => 'cp',
            'auditoire_id' => $this->p1a->id,
        ]);

        $sessionAp2a = ClassSession::factory()->create([
            'course_id' => $this->courseAp2a->id,
            'auditoire_id' => $this->ap2a->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'open',
            'opens_at' => now()->subMinutes(5),
            'starts_at' => now(),
            'ends_at' => now()->addHours(2),
            'closed_at' => null,
            'lat' => -4.3267,
            'lng' => 15.3022,
        ]);

        // Le CP P1A ne doit pas voir la séance AP2A sur son dashboard ou sa page QR
        $cpDash = $this->actingAs($cpP1a)->get(route('cp.dashboard'));
        $cpDash->assertOk();
        $cpDash->assertSee('Aucune séance ouverte');

        // Le CP P1A ne peut pas obtenir de QR token pour la séance AP2A
        $qrResponse = $this->actingAs($cpP1a)->getJson(route('api.cp.qr-token', ['session_id' => $sessionAp2a->id]));
        $qrResponse->assertStatus(403)
            ->assertJsonPath('code', 'AUDITOIRE_MISMATCH');
    }

    public function test_teacher_can_create_auditoire_and_assign_cp_with_course(): void
    {
        $auditoireResponse = $this->actingAs($this->teacher)->post(route('teacher.auditoires.store'), [
            'code' => 'L1A',
            'name' => 'L1A - Licence 1 A',
            'description' => 'Nouvel auditoire L1A',
        ]);

        $auditoireResponse->assertRedirect(route('teacher.auditoires.index'));
        $this->assertDatabaseHas('auditoires', [
            'code' => 'L1A',
            'name' => 'L1A - Licence 1 A',
        ]);

        $l1a = Auditoire::where('code', 'L1A')->firstOrFail();

        $cpResponse = $this->actingAs($this->teacher)->post(route('teacher.cp-accounts.store'), [
            'last_name' => 'Kabila',
            'middle_name' => 'Mbayo',
            'first_name' => 'Jean',
            'email' => 'cp.l1a@isipa.cd',
            'role' => 'cp',
            'auditoire_id' => $l1a->id,
            'main_course_title' => 'Programmation Web L1A',
            'password' => 'Secret1234!',
        ]);

        $cpResponse->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'cp.l1a@isipa.cd',
            'role' => 'cp',
            'auditoire_id' => $l1a->id,
        ]);

        $this->assertDatabaseHas('courses', [
            'title' => 'Programmation Web L1A',
            'auditoire_id' => $l1a->id,
            'type' => 'main',
        ]);
    }

    public function test_teacher_students_list_can_filter_by_auditoire(): void
    {
        $studentAp2a = Student::factory()->create([
            'auditoire_id' => $this->ap2a->id,
            'last_name' => 'EtudiantAp2a',
            'enrolled_at' => now()->subDay(),
        ]);

        $studentP1a = Student::factory()->create([
            'auditoire_id' => $this->p1a->id,
            'last_name' => 'EtudiantP1a',
            'enrolled_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->teacher)->get(route('teacher.students.index', ['auditoire_id' => $this->p1a->id]));
        $response->assertOk();
        $response->assertSee('EtudiantP1a');
        $response->assertDontSee('EtudiantAp2a');
    }
}
