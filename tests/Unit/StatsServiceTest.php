<?php

namespace Tests\Unit;

use App\Models\AbsenceJustification;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\StatsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsServiceTest extends TestCase
{
    use RefreshDatabase;

    private StatsService $service;

    private Course $course;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StatsService;

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
        CourseSetting::factory()->create(['course_id' => $this->course->id]);
    }

    public function test_rm13_unjustified_absence_counts_as_zero_and_justified_is_neutral(): void
    {
        // 3 séances terminées dans le passé
        $s1 = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'starts_at' => Carbon::now()->subDays(3)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(3)->setTime(12, 0),
            'status' => 'closed',
            'closed_at' => Carbon::now()->subDays(3)->setTime(12, 0),
        ]);

        $s2 = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'starts_at' => Carbon::now()->subDays(2)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(2)->setTime(12, 0),
            'status' => 'closed',
            'closed_at' => Carbon::now()->subDays(2)->setTime(12, 0),
        ]);

        $s3 = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'starts_at' => Carbon::now()->subDays(1)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(1)->setTime(12, 0),
            'status' => 'closed',
            'closed_at' => Carbon::now()->subDays(1)->setTime(12, 0),
        ]);

        // Étudiant A : Présent séance 1 (10/10), Justifié séance 2, Absent non justifié séance 3
        $studentA = Student::factory()->create([
            'enrolled_at' => Carbon::now()->subDays(4),
        ]);

        Attendance::create([
            'class_session_id' => $s1->id,
            'student_id' => $studentA->id,
            'arrived_at' => $s1->starts_at,
            'status' => 'confirmed',
            'score' => 10.0,
        ]);

        AbsenceJustification::create([
            'class_session_id' => $s2->id,
            'student_id' => $studentA->id,
            'reason' => 'Certificat médical',
            'created_by' => $this->teacher->id,
        ]);

        // Séance 3 : Aucune présence ni justification = absent non justifié

        $stats = $this->service->getStudentStats($studentA);

        // Séances comptabilisées = 3 séances - 1 justifiée = 2
        $this->assertEquals(2, $stats['counted_sessions']);
        $this->assertEquals(1, $stats['confirmed_count']);
        $this->assertEquals(1, $stats['justified_count']);
        $this->assertEquals(1, $stats['unjustified_count']);

        // Moyenne = (10 + 0) / 2 = 5.0 / 10
        $this->assertEquals(5.0, $stats['average_score']);

        // Taux de présence = 1 / 2 = 50.0%
        $this->assertEquals(50.0, $stats['attendance_rate']);
    }

    public function test_unclosed_session_does_not_count_an_absence_until_the_teacher_closes_it(): void
    {
        $student = Student::factory()->create([
            'enrolled_at' => Carbon::now()->subDays(3),
        ]);
        $session = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'starts_at' => Carbon::now()->subDays(2)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(2)->setTime(12, 0),
            'status' => 'open',
            'closed_at' => null,
        ]);

        $statsBeforeClosing = $this->service->getStudentStats($student);

        $this->assertSame(0, $statsBeforeClosing['counted_sessions']);
        $this->assertSame(0, $statsBeforeClosing['unjustified_count']);
        $this->assertSame([], $statsBeforeClosing['history']);

        $session->update([
            'status' => 'closed',
            'closed_at' => Carbon::now(),
        ]);
        $statsAfterClosing = $this->service->getStudentStats($student->fresh());

        $this->assertSame(1, $statsAfterClosing['counted_sessions']);
        $this->assertSame(1, $statsAfterClosing['unjustified_count']);
        $this->assertSame('unjustified', $statsAfterClosing['history'][0]['status']);
    }

    public function test_cancelled_session_is_not_counted_even_if_it_has_a_closure_timestamp(): void
    {
        $student = Student::factory()->create([
            'enrolled_at' => Carbon::now()->subDays(3),
        ]);
        ClassSession::factory()->cancelled()->create([
            'course_id' => $this->course->id,
            'starts_at' => Carbon::now()->subDays(2)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(2)->setTime(12, 0),
            'closed_at' => Carbon::now()->subDays(2)->setTime(9, 0),
        ]);

        $stats = $this->service->getStudentStats($student);

        $this->assertSame(0, $stats['counted_sessions']);
        $this->assertSame(0, $stats['unjustified_count']);
        $this->assertSame([], $stats['history']);
    }

    public function test_rm14_leaderboard_sorting_order(): void
    {
        $s1 = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'starts_at' => Carbon::now()->subDays(1)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(1)->setTime(12, 0),
            'status' => 'closed',
            'closed_at' => Carbon::now()->subDays(1)->setTime(12, 0),
        ]);

        // Étudiant 1 : 100% de présence, score 10
        $st1 = Student::factory()->create([
            'last_name' => 'Kalonji',
            'first_name' => 'Jean',
            'name_key' => 'kalonji jean',
            'enrolled_at' => Carbon::now()->subDays(2),
        ]);
        Attendance::create([
            'class_session_id' => $s1->id,
            'student_id' => $st1->id,
            'arrived_at' => $s1->starts_at,
            'status' => 'confirmed',
            'score' => 10.0,
        ]);

        // Étudiant 2 : 100% de présence, score 8 (retard)
        $st2 = Student::factory()->create([
            'last_name' => 'Mukendi',
            'first_name' => 'Paul',
            'name_key' => 'mukendi paul',
            'enrolled_at' => Carbon::now()->subDays(2),
        ]);
        Attendance::create([
            'class_session_id' => $s1->id,
            'student_id' => $st2->id,
            'arrived_at' => $s1->starts_at->copy()->addHour(),
            'status' => 'confirmed',
            'score' => 8.0,
        ]);

        // Étudiant 3 : 0% de présence (absent non justifié)
        $st3 = Student::factory()->create([
            'last_name' => 'Bakali',
            'first_name' => 'Alain',
            'name_key' => 'bakali alain',
            'enrolled_at' => Carbon::now()->subDays(2),
        ]);

        $leaderboard = $this->service->getLeaderboard();

        $this->assertCount(3, $leaderboard);
        $this->assertEquals($st1->id, $leaderboard[0]['student']->id); // 100%, 10.0
        $this->assertEquals($st2->id, $leaderboard[1]['student']->id); // 100%, 8.0
        $this->assertEquals($st3->id, $leaderboard[2]['student']->id); // 0%, 0.0
    }

    public function test_leaderboard_includes_all_students_across_multiple_database_chunks(): void
    {
        Student::factory()->count(501)->create();

        $leaderboard = $this->service->getLeaderboard();

        $this->assertCount(501, $leaderboard);
        $this->assertSame(0, $leaderboard->first()['stats']['counted_sessions']);
    }
}
