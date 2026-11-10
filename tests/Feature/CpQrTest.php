<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CpQrTest extends TestCase
{
    use RefreshDatabase;

    private User $cp;

    private ClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $teacher = User::factory()->create(['role' => 'teacher']);
        $course = Course::factory()->create(['teacher_id' => $teacher->id]);
        $settings = CourseSetting::factory()->create([
            'course_id' => $course->id,
            'geo_lat' => -4.32500000,
            'geo_lng' => 15.30500000,
            'geo_radius_m' => 100,
            'geo_max_accuracy_m' => 50,
            'qr_ttl_seconds' => 15,
        ]);

        $this->cp = User::factory()->create([
            'role' => 'cp',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        Student::create([
            'user_id' => $this->cp->id,
            'last_name' => $this->cp->last_name,
            'middle_name' => $this->cp->middle_name,
            'first_name' => $this->cp->first_name,
            'name_key' => NameNormalizer::normalize("{$this->cp->last_name} {$this->cp->first_name}"),
            'enrolled_at' => now(),
        ]);

        $this->session = ClassSession::factory()->create([
            'course_id' => $course->id,
            'opens_at' => Carbon::now()->subMinutes(10),
            'starts_at' => Carbon::now()->subMinutes(5),
            'ends_at' => Carbon::now()->addHours(3),
            'status' => 'open',
        ]);
    }

    public function test_cp_can_get_qr_token_when_inside_geofence(): void
    {
        $response = $this->actingAs($this->cp)
            ->postJson('/api/cp/qr-token', [
                'lat' => -4.32500000,
                'lng' => 15.30500000,
                'accuracy' => 10.0,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'cp_gate_recorded' => true,
            ]);

        $this->assertNotEmpty($response->json('token'));

        // RM-18 : Présence cp_gate créée
        $this->assertDatabaseHas('attendances', [
            'class_session_id' => $this->session->id,
            'source' => 'cp_gate',
            'status' => 'pending',
        ]);

        // Un deuxième appel immédiat ne recrée pas de doublon
        $response2 = $this->actingAs($this->cp)
            ->postJson('/api/cp/qr-token', [
                'lat' => -4.32500000,
                'lng' => 15.30500000,
                'accuracy' => 10.0,
            ]);

        $response2->assertStatus(200)
            ->assertJson(['cp_gate_recorded' => false]);

        $this->assertEquals(1, Attendance::where('class_session_id', $this->session->id)->count());
    }

    public function test_cp_is_rejected_when_outside_geofence(): void
    {
        $response = $this->actingAs($this->cp)
            ->postJson('/api/cp/qr-token', [
                'lat' => -4.34000000, // Trop loin
                'lng' => 15.30500000,
                'accuracy' => 10.0,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'OUT_OF_ZONE',
            ]);
    }
}
