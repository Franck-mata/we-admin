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

class TeacherCallNominalTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private ClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'must_change_password' => false,
        ]);

        $course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        CourseSetting::factory()->create(['course_id' => $course->id]);

        $this->session = ClassSession::factory()->create([
            'course_id' => $course->id,
            'opens_at' => Carbon::now()->subMinutes(30),
            'starts_at' => Carbon::now()->subMinutes(20),
            'ends_at' => Carbon::now()->addHours(3),
            'status' => 'open',
        ]);
    }

    public function test_teacher_can_confirm_and_cancel_attendance(): void
    {
        $student = Student::factory()->create(['enrolled_at' => null]);
        $attendance = Attendance::create([
            'class_session_id' => $this->session->id,
            'student_id' => $student->id,
            'arrived_at' => now(),
            'source' => 'qr',
            'status' => 'pending',
            'score' => 10.0,
        ]);

        // Confirmation (case cochée)
        $res = $this->actingAs($this->teacher)
            ->patchJson("/api/teacher/attendances/{$attendance->id}", ['status' => 'confirmed']);

        $res->assertStatus(200);
        $this->assertEquals('confirmed', $attendance->fresh()->status);
        $this->assertNotNull($student->fresh()->enrolled_at); // D5 : Inscription validée

        // Annulation (case décochée)
        $res2 = $this->actingAs($this->teacher)
            ->patchJson("/api/teacher/attendances/{$attendance->id}", ['status' => 'cancelled']);

        $res2->assertStatus(200);
        $this->assertEquals('cancelled', $attendance->fresh()->status);
    }

    public function test_teacher_can_bulk_confirm_pending_attendances(): void
    {
        $st1 = Student::factory()->create();
        $st2 = Student::factory()->create();

        Attendance::create([
            'class_session_id' => $this->session->id,
            'student_id' => $st1->id,
            'arrived_at' => now(),
            'source' => 'qr',
            'status' => 'pending',
            'score' => 10.0,
        ]);

        Attendance::create([
            'class_session_id' => $this->session->id,
            'student_id' => $st2->id,
            'arrived_at' => now(),
            'source' => 'qr',
            'status' => 'pending',
            'score' => 9.0,
        ]);

        $res = $this->actingAs($this->teacher)
            ->postJson('/api/teacher/attendances/bulk');

        $res->assertStatus(200)
            ->assertJson(['confirmed_count' => 2]);

        $this->assertEquals(2, Attendance::where('status', 'confirmed')->count());
    }

    public function test_teacher_can_justify_and_remove_absence_justification(): void
    {
        $student = Student::factory()->create(['enrolled_at' => now()->subDay()]);

        // Justification
        $res = $this->actingAs($this->teacher)
            ->putJson("/api/teacher/sessions/{$this->session->id}/students/{$student->id}/justification", [
                'reason' => 'Rendez-vous médical avec certificat',
            ]);

        $res->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('absence_justifications', [
            'class_session_id' => $this->session->id,
            'student_id' => $student->id,
        ]);

        // Retrait de la justification
        $res2 = $this->actingAs($this->teacher)
            ->deleteJson("/api/teacher/sessions/{$this->session->id}/students/{$student->id}/justification");

        $res2->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseMissing('absence_justifications', [
            'class_session_id' => $this->session->id,
            'student_id' => $student->id,
        ]);
    }
}
