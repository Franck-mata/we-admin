<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CpActivitySessionTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $cp;

    private User $studentUser;

    private Student $student;

    private Course $mainCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->mainCourse = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'title' => 'Administration web',
            'type' => 'main',
        ]);

        CourseSetting::factory()->create([
            'course_id' => $this->mainCourse->id,
            'geo_lat' => -4.32500000,
            'geo_lng' => 15.30500000,
            'geo_radius_m' => 100,
        ]);

        $this->cp = User::factory()->create([
            'role' => 'cp',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->studentUser = User::factory()->create([
            'role' => 'student',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->student = Student::factory()->create([
            'user_id' => $this->studentUser->id,
            'enrolled_at' => Carbon::now()->subDays(10),
        ]);
    }

    public function test_student_cannot_access_cp_activities(): void
    {
        $response = $this->actingAs($this->studentUser)->get(route('cp.activities.index'));
        $response->assertForbidden();
    }

    public function test_teacher_cannot_access_cp_activities(): void
    {
        $response = $this->actingAs($this->teacher)->get(route('cp.activities.index'));
        $response->assertForbidden();
    }

    public function test_cp_can_view_activities_index(): void
    {
        $response = $this->actingAs($this->cp)->get(route('cp.activities.index'));
        $response->assertOk();
        $response->assertViewIs('cp.activities.index');
    }

    public function test_cp_can_create_new_activity_and_open_session(): void
    {
        $response = $this->actingAs($this->cp)->post(route('cp.activities.store'), [
            'activity_mode' => 'new',
            'new_title' => 'Séminaire Réseaux & Télécoms',
            'starts_at' => '08:30',
            'ends_at' => '12:30',
            'lat' => -4.33000000,
            'lng' => 15.31000000,
            'radius_m' => 120,
        ]);

        $response->assertRedirect(route('cp.activities.today'));

        $this->assertDatabaseHas('courses', [
            'title' => 'Séminaire Réseaux & Télécoms',
            'type' => 'activity',
            'created_by_user_id' => $this->cp->id,
        ]);

        $this->assertDatabaseHas('class_sessions', [
            'session_type' => 'activity',
            'status' => 'open',
            'lat' => -4.33000000,
            'lng' => 15.31000000,
            'radius_m' => 120,
        ]);
    }

    public function test_cp_cannot_create_duplicate_activity_name(): void
    {
        Course::create([
            'title' => 'Séminaire Sécurité',
            'code' => 'seminaire-securite',
            'type' => 'activity',
            'teacher_id' => $this->teacher->id,
            'created_by_user_id' => $this->cp->id,
        ]);

        $response = $this->actingAs($this->cp)->post(route('cp.activities.store'), [
            'activity_mode' => 'new',
            'new_title' => 'Séminaire Sécurité',
            'starts_at' => '09:00',
            'ends_at' => '11:00',
        ]);

        $response->assertSessionHas('error');
    }

    public function test_cp_can_bulk_confirm_and_close_activity_session(): void
    {
        $activityCourse = Course::create([
            'title' => 'Conférence IA',
            'code' => 'conference-ia',
            'type' => 'activity',
            'teacher_id' => $this->teacher->id,
            'created_by_user_id' => $this->cp->id,
        ]);

        $session = ClassSession::create([
            'course_id' => $activityCourse->id,
            'session_type' => 'activity',
            'opens_at' => now(),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'status' => 'open',
            'qr_secret' => 'secret123',
            'created_by' => $this->cp->id,
        ]);

        $attendance = Attendance::create([
            'class_session_id' => $session->id,
            'student_id' => $this->student->id,
            'scanned_at' => now(),
            'arrived_at' => now(),
            'origin' => 'qr_scan',
            'status' => 'pending',
            'score' => 10,
        ]);

        $bulkResponse = $this->actingAs($this->cp)->post(route('cp.activities.bulk-confirm', $session));
        $bulkResponse->assertJson(['success' => true, 'count' => 1]);

        $this->assertEquals('confirmed', $attendance->fresh()->status);

        $closeResponse = $this->actingAs($this->cp)->patch(route('cp.activities.close', $session));
        $closeResponse->assertRedirect(route('cp.activities.index'));

        $this->assertEquals('closed', $session->fresh()->status);
        $this->assertNotNull($session->fresh()->closed_at);
    }
}
