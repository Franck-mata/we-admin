<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/teacher/dashboard')->assertRedirect('/login');
        $this->get('/cp/dashboard')->assertRedirect('/login');
        $this->get('/student/dashboard')->assertRedirect('/login');
    }

    public function test_student_cannot_access_teacher_or_cp_areas(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($student)->get('/teacher/dashboard')->assertStatus(403);
        $this->actingAs($student)->get('/cp/dashboard')->assertStatus(403);
    }

    public function test_cp_cannot_access_teacher_area(): void
    {
        $cp = User::factory()->create([
            'role' => 'cp',
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($cp)->get('/teacher/dashboard')->assertStatus(403);
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }
}
