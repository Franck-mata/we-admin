<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\User;
use App\Services\QrTokenService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentScanTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;

    private ClassSession $session;

    private QrTokenService $qrTokenService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->qrTokenService = new QrTokenService;

        $teacher = User::factory()->create(['role' => 'teacher']);
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        CourseSetting::factory()->create([
            'course_id' => $course->id,
            'geo_lat' => -4.32500000,
            'geo_lng' => 15.30500000,
            'geo_radius_m' => 100,
            'geo_max_accuracy_m' => 50,
            'qr_ttl_seconds' => 15,
        ]);

        $this->studentUser = User::factory()->create([
            'role' => 'student',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->session = ClassSession::factory()->create([
            'course_id' => $course->id,
            'opens_at' => Carbon::now()->subMinutes(10),
            'starts_at' => Carbon::now()->subMinutes(5),
            'ends_at' => Carbon::now()->addHours(3),
            'status' => 'open',
        ]);
    }

    public function test_student_can_scan_valid_qr_and_records_pending_attendance(): void
    {
        $qrData = $this->qrTokenService->generateToken($this->session);

        $response = $this->actingAs($this->studentUser)
            ->postJson('/api/student/scan', [
                'token' => $qrData['token'],
                'lat' => -4.32500000,
                'lng' => 15.30500000,
                'accuracy' => 15.0,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'attendance' => [
                    'status' => 'pending',
                    'score' => 10.0,
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'class_session_id' => $this->session->id,
            'source' => 'qr',
            'status' => 'pending',
            'score' => 10.0,
        ]);

        // Vérification de la création de l'audit
        $this->assertDatabaseHas('attendance_audits', [
            'class_session_id' => $this->session->id,
            'user_id' => $this->studentUser->id,
            'action' => 'student_scan',
        ]);
    }

    public function test_student_cannot_scan_twice(): void
    {
        $qrData = $this->qrTokenService->generateToken($this->session);

        // Premier scan
        $this->actingAs($this->studentUser)
            ->postJson('/api/student/scan', [
                'token' => $qrData['token'],
                'lat' => -4.32500000,
                'lng' => 15.30500000,
                'accuracy' => 15.0,
            ])
            ->assertStatus(201);

        // Deuxième tentative
        $response2 = $this->actingAs($this->studentUser)
            ->postJson('/api/student/scan', [
                'token' => $qrData['token'],
                'lat' => -4.32500000,
                'lng' => 15.30500000,
                'accuracy' => 15.0,
            ]);

        $response2->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'ALREADY_SCANNED',
            ]);
    }

    public function test_student_scan_fails_on_expired_token(): void
    {
        // Jeton généré 40 secondes plus tôt
        $pastTime = time() - 40;
        $qrData = $this->qrTokenService->generateToken($this->session, $pastTime);

        $response = $this->actingAs($this->studentUser)
            ->postJson('/api/student/scan', [
                'token' => $qrData['token'],
                'lat' => -4.32500000,
                'lng' => 15.30500000,
                'accuracy' => 15.0,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'QR_EXPIRED',
            ]);
    }
}
