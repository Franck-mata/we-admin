<?php

namespace Tests\Feature;

use App\Models\AbsenceJustification;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAbsenceAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_an_alert_for_a_completed_absence(): void
    {
        [$studentUser, $student, $session] = $this->createStudentAndSession();

        $response = $this->actingAs($studentUser)->postJson(
            route('api.student.absence-alert.store', $session),
            ['reason' => 'J’étais malade et je consulte un médecin.'],
        );

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'status' => 'pending',
            ]);

        $this->assertDatabaseHas('absence_justifications', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'reason' => 'J’étais malade et je consulte un médecin.',
            'created_by' => $studentUser->id,
            'status' => 'pending',
            'score' => null,
        ]);
        $this->assertDatabaseHas('attendance_audits', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'user_id' => $studentUser->id,
            'action' => 'absence_alert',
        ]);
    }

    public function test_teacher_can_approve_an_alert_and_grade_it_without_counting_a_presence(): void
    {
        [$studentUser, $student, $session, $teacher] = $this->createStudentAndSession();
        $this->createPendingAlert($student, $studentUser, $session);

        $response = $this->actingAs($teacher)->patchJson(
            route('api.teacher.sessions.absence-alert.update', [$session, $student]),
            ['decision' => 'justified', 'score' => 7.5],
        );

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'justified',
                'score' => '7.5',
            ]);

        $this->assertDatabaseHas('absence_justifications', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'justified',
            'score' => 7.5,
        ]);
        $this->assertDatabaseHas('attendance_audits', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'user_id' => $teacher->id,
            'action' => 'approve_absence_alert',
        ]);

        $stats = app(StatsService::class)->getStudentStats($student->fresh());

        $this->assertSame(7.5, $stats['average_score']);
        $this->assertSame(0, $stats['counted_sessions']);
        $this->assertSame(0.0, $stats['attendance_rate']);
        $this->assertSame(1, $stats['justified_count']);
    }

    public function test_teacher_can_reject_an_alert_and_the_absence_remains_unjustified(): void
    {
        [$studentUser, $student, $session, $teacher] = $this->createStudentAndSession();
        $this->createPendingAlert($student, $studentUser, $session);

        $response = $this->actingAs($teacher)->patchJson(
            route('api.teacher.sessions.absence-alert.update', [$session, $student]),
            ['decision' => 'rejected'],
        );

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'rejected',
            ]);

        $stats = app(StatsService::class)->getStudentStats($student->fresh());

        $this->assertSame(1, $stats['unjustified_count']);
        $this->assertSame(0.0, $stats['average_score']);
        $this->assertDatabaseHas('attendance_audits', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'user_id' => $teacher->id,
            'action' => 'reject_absence_alert',
        ]);
    }

    public function test_teacher_can_find_pending_alerts_for_past_sessions(): void
    {
        [$studentUser, $student, $session, $teacher] = $this->createStudentAndSession();
        $alert = $this->createPendingAlert($student, $studentUser, $session);

        $this->actingAs($teacher)
            ->get(route('teacher.absence-alerts.index'))
            ->assertOk()
            ->assertSee($alert->reason)
            ->assertSee($student->full_name)
            ->assertSee('Accepter')
            ->assertSee('Refuser');
    }

    public function test_teacher_cannot_set_an_absence_grade_above_ten(): void
    {
        [$studentUser, $student, $session, $teacher] = $this->createStudentAndSession();
        $alert = $this->createPendingAlert($student, $studentUser, $session);

        $response = $this->actingAs($teacher)->patchJson(
            route('api.teacher.sessions.absence-alert.update', [$session, $student]),
            ['decision' => 'justified', 'score' => 10.1],
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('score');
        $this->assertSame('pending', $alert->fresh()->status);
        $this->assertNull($alert->fresh()->score);
    }

    public function test_student_history_shows_absences_and_allows_alerts(): void
    {
        [$studentUser, $student, $session] = $this->createStudentAndSession();

        $response = $this->actingAs($studentUser)->get(route('student.history'));

        $response->assertOk()
            ->assertSee('Mes absences')
            ->assertSee('Signaler cette absence')
            ->assertSee($session->course->title);
    }

    /**
     * @return array{User, Student, ClassSession, User}
     */
    private function createStudentAndSession(): array
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'must_change_password' => false,
        ]);
        $studentUser = User::factory()->create([
            'role' => 'student',
            'must_change_password' => false,
        ]);
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $session = ClassSession::factory()->for($course)->closed()->create();
        $student = Student::factory()->create([
            'user_id' => $studentUser->id,
            'enrolled_at' => now()->subDays(2),
        ]);

        return [$studentUser, $student, $session, $teacher];
    }

    private function createPendingAlert(Student $student, User $studentUser, ClassSession $session): AbsenceJustification
    {
        return AbsenceJustification::create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'reason' => 'Motif de l’absence',
            'created_by' => $studentUser->id,
            'status' => 'pending',
        ]);
    }
}
