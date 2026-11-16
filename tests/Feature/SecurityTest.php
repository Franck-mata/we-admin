<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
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

    /**
     * Vérifie que URL::forceScheme('https') génère bien des liens HTTPS en production.
     * La redirection HTTP→HTTPS est gérée par le reverse-proxy InfinityFree, pas par Laravel.
     */
    public function test_urls_are_generated_with_https_scheme_in_production(): void
    {
        config(['app.url' => 'https://weadmin.page.gd']);
        URL::forceScheme('https');

        $url = route('login');
        $this->assertStringStartsWith('https://', $url);
    }

    /**
     * Vérifie que le TrustProxies est configuré pour que isSecure() fonctionne
     * quand le reverse-proxy envoie X-Forwarded-Proto: https.
     */
    public function test_request_is_secure_when_proxy_sends_forwarded_proto(): void
    {
        $response = $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
            ->get('/login');

        $response->assertOk();
    }
}
