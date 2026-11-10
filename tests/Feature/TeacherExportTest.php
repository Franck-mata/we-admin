<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherExportTest extends TestCase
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
            'starts_at' => Carbon::now()->subDays(1)->setTime(8, 0),
            'ends_at' => Carbon::now()->subDays(1)->setTime(12, 0),
            'status' => 'closed',
            'closed_at' => Carbon::now()->subDays(1)->setTime(12, 0),
        ]);
    }

    public function test_teacher_can_access_exports_hub(): void
    {
        $this->actingAs($this->teacher)
            ->get('/teacher/exports')
            ->assertStatus(200)
            ->assertSee('Bilan complet du cours');
    }

    public function test_teacher_can_download_course_summary_excel(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get('/teacher/exports/course/excel');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8');
        $this->assertStringContainsString('Bilan Global', $response->getContent());
        $this->assertStringContainsString('Matrice des séances', $response->getContent());
    }

    public function test_teacher_can_view_course_summary_pdf(): void
    {
        $response = $this->actingAs($this->teacher)
            ->get('/teacher/exports/course/pdf');

        $response->assertStatus(200)
            ->assertSee('BILAN GÉNÉRAL DE PRÉSENCE');
    }

    public function test_teacher_can_download_session_excel_and_pdf(): void
    {
        $excelRes = $this->actingAs($this->teacher)
            ->get("/teacher/exports/sessions/{$this->session->id}/excel");
        $excelRes->assertStatus(200);

        $pdfRes = $this->actingAs($this->teacher)
            ->get("/teacher/exports/sessions/{$this->session->id}/pdf");
        $pdfRes->assertStatus(200)
            ->assertSee('ÉMARGEMENT');
    }
}
