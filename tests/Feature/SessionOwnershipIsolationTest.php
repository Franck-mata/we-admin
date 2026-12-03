<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionOwnershipIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $otherTeacher;

    private User $cp;

    private User $otherCp;

    private Course $mainCourse;

    private Course $activityCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->otherTeacher = User::factory()->create([
            'role' => 'teacher',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->mainCourse = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'title' => 'Administration Web',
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

        $this->otherCp = User::factory()->create([
            'role' => 'cp',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        $this->activityCourse = Course::factory()->create([
            'teacher_id' => $this->teacher->id,
            'created_by_user_id' => $this->cp->id,
            'title' => 'Travaux Pratiques Réseaux',
            'type' => 'activity',
        ]);
    }

    public function test_teacher_does_not_see_cp_activity_sessions_in_session_list(): void
    {
        // Séance créée par le prof
        $teacherSession = ClassSession::factory()->create([
            'course_id' => $this->mainCourse->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'created_by' => $this->teacher->id,
        ]);

        // Séance d'activité créée par le CP
        $cpSession = ClassSession::factory()->create([
            'course_id' => $this->activityCourse->id,
            'owner_id' => $this->cp->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
            'created_by' => $this->cp->id,
        ]);

        $response = $this->actingAs($this->teacher)->get(route('teacher.sessions.index'));
        $response->assertOk();
        $response->assertSee($teacherSession->course->title);
        $response->assertDontSee($cpSession->course->title);
    }

    public function test_cp_activity_session_does_not_affect_teacher_dashboard_active_session(): void
    {
        // CP ouvre une séance d'activité active maintenant
        $cpSession = ClassSession::factory()->create([
            'course_id' => $this->activityCourse->id,
            'owner_id' => $this->cp->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
            'status' => 'open',
            'opens_at' => now()->subMinutes(10),
            'starts_at' => now()->subMinutes(5),
            'ends_at' => now()->addHours(2),
            'created_by' => $this->cp->id,
        ]);

        // Le professeur se connecte : pour lui aucune séance n'est ouverte
        $response = $this->actingAs($this->teacher)->get(route('teacher.dashboard'));
        $response->assertOk();
        $response->assertViewHas('activeSession', null);
    }

    public function test_teacher_cannot_access_cp_session_details_or_close_it(): void
    {
        $cpSession = ClassSession::factory()->create([
            'course_id' => $this->activityCourse->id,
            'owner_id' => $this->cp->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
            'created_by' => $this->cp->id,
        ]);

        // Tentative d'affichage de l'archive prof pour la séance CP -> 403
        $response = $this->actingAs($this->teacher)->get(route('teacher.archive.show', $cpSession));
        $response->assertForbidden();

        // Tentative de clôture par le prof -> 403
        $response = $this->actingAs($this->teacher)->patch(route('teacher.sessions.close', $cpSession));
        $response->assertForbidden();

        // Tentative d'export Excel -> 403
        $response = $this->actingAs($this->teacher)->get(route('teacher.exports.session.excel', $cpSession));
        $response->assertForbidden();

        // Tentative via API absents -> 403
        $response = $this->actingAs($this->teacher)->getJson("/api/teacher/sessions/{$cpSession->id}/absents");
        $response->assertForbidden();
    }

    public function test_cp_cannot_access_teacher_session_or_other_cp_session_in_activities(): void
    {
        $teacherSession = ClassSession::factory()->create([
            'course_id' => $this->mainCourse->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'created_by' => $this->teacher->id,
        ]);

        $otherCpSession = ClassSession::factory()->create([
            'course_id' => $this->activityCourse->id,
            'owner_id' => $this->otherCp->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
            'created_by' => $this->otherCp->id,
        ]);

        // CP tente d'accéder à la séance du prof via les routes d'activité -> 403
        $response = $this->actingAs($this->cp)->get(route('cp.activities.show', $teacherSession));
        $response->assertForbidden();

        // CP tente d'accéder à la séance d'un autre CP -> 403
        $response = $this->actingAs($this->cp)->get(route('cp.activities.show', $otherCpSession));
        $response->assertForbidden();

        // CP tente de clôturer la séance d'un autre CP -> 403
        $response = $this->actingAs($this->cp)->patch(route('cp.activities.close', $otherCpSession));
        $response->assertForbidden();
    }

    public function test_teacher_and_cp_can_have_simultaneous_active_sessions_with_different_coordinates(): void
    {
        // 1. Séance du professeur ouverte
        $teacherSession = ClassSession::factory()->create([
            'course_id' => $this->mainCourse->id,
            'owner_id' => $this->teacher->id,
            'owner_role' => 'teacher',
            'session_type' => 'main',
            'status' => 'open',
            'opens_at' => now()->subMinutes(5),
            'starts_at' => now(),
            'ends_at' => now()->addHours(2),
            'lat' => -4.32500000,
            'lng' => 15.30500000,
            'radius_m' => 150,
            'created_by' => $this->teacher->id,
        ]);

        // 2. Séance du CP ouverte au même moment
        $cpSession = ClassSession::factory()->create([
            'course_id' => $this->activityCourse->id,
            'owner_id' => $this->cp->id,
            'owner_role' => 'cp',
            'session_type' => 'activity',
            'status' => 'open',
            'opens_at' => now()->subMinutes(5),
            'starts_at' => now(),
            'ends_at' => now()->addHours(2),
            'lat' => -4.33100000,
            'lng' => 15.31200000,
            'radius_m' => 200,
            'created_by' => $this->cp->id,
        ]);

        // Le prof voit UNIQUEMENT sa séance sur /teacher/today
        $responseTeacher = $this->actingAs($this->teacher)->get(route('teacher.today'));
        $responseTeacher->assertOk();
        $responseTeacher->assertViewHas('activeSession', function ($s) use ($teacherSession) {
            return $s->id === $teacherSession->id;
        });

        // Le CP voit UNIQUEMENT son activité sur /cp/activities/today
        $responseCp = $this->actingAs($this->cp)->get(route('cp.activities.today'));
        $responseCp->assertOk();
        $responseCp->assertViewHas('activeSession', function ($s) use ($cpSession) {
            return $s->id === $cpSession->id;
        });
    }
}
