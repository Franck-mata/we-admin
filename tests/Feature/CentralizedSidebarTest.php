<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CentralizedSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_sees_all_teacher_navigation_links_consistently(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'must_change_password' => false,
        ]);
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        CourseSetting::factory()->create(['course_id' => $course->id]);

        $routesToTest = [
            route('teacher.dashboard'),
            route('teacher.today'),
            route('teacher.sessions.index'),
            route('teacher.students.index'),
            route('teacher.cp-accounts.index'),
            route('teacher.settings.edit'),
            route('teacher.exports.index'),
        ];

        foreach ($routesToTest as $url) {
            $response = $this->actingAs($teacher)->get($url);
            $response->assertOk();
            $response->assertSee('Tableau de bord');
            $response->assertSee("Appel d'aujourd'hui");
            $response->assertSee("Alertes d'absence");
            $response->assertSee('Séances');
            $response->assertSee('Liste des étudiants');
            $response->assertSee('Comptes CP / CPA');
            $response->assertSee('Réglages du cours');
            $response->assertSee('Exports');
        }
    }

    public function test_cp_sees_all_cp_navigation_links_consistently(): void
    {
        $cp = User::factory()->create([
            'role' => 'cp',
            'must_change_password' => false,
        ]);
        $teacher = User::factory()->create(['role' => 'teacher']);
        Course::factory()->create(['teacher_id' => $teacher->id]);

        $routesToTest = [
            route('cp.dashboard'),
            route('cp.qr'),
            route('cp.today'),
            route('cp.archive'),
            route('cp.activities.index'),
            route('cp.materials.index'),
            route('cp.teams.index'),
        ];

        foreach ($routesToTest as $url) {
            $response = $this->actingAs($cp)->get($url);
            $response->assertOk();
            $response->assertSee('Tableau de bord');
            $response->assertSee('Projection QR Code');
            $response->assertSee("Scans d'aujourd'hui");
            $response->assertSee('Historique des séances');
            $response->assertSee('Activités & Autres cours');
            $response->assertSee('Supports & Commandes');
            $response->assertSee('Comptes Teams');
        }
    }

    public function test_student_sees_all_student_navigation_links_consistently(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'must_change_password' => false,
        ]);
        Student::factory()->create(['user_id' => $student->id]);

        $routesToTest = [
            route('student.dashboard'),
            route('student.scan'),
            route('student.history'),
            route('student.materials.index'),
        ];

        foreach ($routesToTest as $url) {
            $response = $this->actingAs($student)->get($url);
            $response->assertOk();
            $response->assertSee('Mon tableau de bord');
            $response->assertSee('Scanner le QR Code');
            $response->assertSee('Historique de présence');
            $response->assertSee('Commander Supports');
        }
    }
}
