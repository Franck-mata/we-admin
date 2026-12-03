<?php

namespace Tests\Feature;

use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherSessionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_delete_a_closed_session_and_its_related_records(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);
        $student = Student::factory()->create();
        $session = ClassSession::factory()->closed()->create([
            'created_by' => $teacher->id,
            'owner_id' => $teacher->id,
        ]);
        $attendance = Attendance::create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'arrived_at' => now()->subDay(),
            'status' => 'confirmed',
            'score' => 8,
        ]);
        $justification = AbsenceJustification::create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'created_by' => $teacher->id,
            'reason' => 'Motif de test',
            'status' => 'pending',
        ]);
        $audit = AttendanceAudit::create([
            'attendance_id' => $attendance->id,
            'student_id' => $student->id,
            'class_session_id' => $session->id,
            'user_id' => $teacher->id,
            'action' => 'confirm',
        ]);

        $response = $this->actingAs($teacher)
            ->delete(route('teacher.sessions.destroy', $session));

        $response->assertRedirect(route('teacher.sessions.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('class_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
        $this->assertDatabaseMissing('absence_justifications', ['id' => $justification->id]);
        $this->assertDatabaseMissing('attendance_audits', ['id' => $audit->id]);
    }

    public function test_teacher_cannot_delete_a_session_before_closing_the_call(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);
        $session = ClassSession::factory()->open()->create([
            'created_by' => $teacher->id,
            'owner_id' => $teacher->id,
        ]);

        $response = $this->actingAs($teacher)
            ->from(route('teacher.sessions.index'))
            ->delete(route('teacher.sessions.destroy', $session));

        $response->assertRedirect(route('teacher.sessions.index'))
            ->assertSessionHas('error', 'Clôturez la séance avant de la supprimer.');
        $this->assertModelExists($session);
    }

    public function test_teacher_cannot_delete_an_ended_session_until_the_call_is_closed(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);
        $session = ClassSession::factory()->create([
            'opens_at' => now()->subDays(2),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHours(4),
            'status' => 'open',
            'closed_at' => null,
            'created_by' => $teacher->id,
            'owner_id' => $teacher->id,
        ]);

        $response = $this->actingAs($teacher)
            ->from(route('teacher.sessions.index'))
            ->delete(route('teacher.sessions.destroy', $session));

        $response->assertRedirect(route('teacher.sessions.index'))
            ->assertSessionHas('error', 'Clôturez la séance avant de la supprimer.');
        $this->assertModelExists($session);
    }

    public function test_student_cannot_delete_a_session(): void
    {
        $student = User::factory()->student()->create([
            'must_change_password' => false,
        ]);
        $session = ClassSession::factory()->closed()->create();

        $this->actingAs($student)
            ->delete(route('teacher.sessions.destroy', $session))
            ->assertForbidden();

        $this->assertModelExists($session);
    }

    public function test_guest_is_redirected_to_login_when_deleting_a_session(): void
    {
        $session = ClassSession::factory()->closed()->create();

        $this->delete(route('teacher.sessions.destroy', $session))
            ->assertRedirect(route('login'));

        $this->assertModelExists($session);
    }
}
