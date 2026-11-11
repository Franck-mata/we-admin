<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Teste la connexion réussie d'un étudiant vérifié.
     */
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'student@isipa.cd',
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => 'student@isipa.cd',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/student/dashboard');
    }

    /**
     * Teste le refus avec mot de passe erroné.
     */
    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'user@isipa.cd',
            'password' => bcrypt('correct-password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'user@isipa.cd',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Teste le refus pour un compte désactivé.
     */
    public function test_deactivated_users_cannot_authenticate(): void
    {
        $user = User::factory()->create([
            'email' => 'blocked@isipa.cd',
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'blocked@isipa.cd',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Teste la redirection du titulaire qui doit changer son mot de passe initial.
     */
    public function test_teacher_must_change_password_is_redirected_to_password_change(): void
    {
        $teacher = User::factory()->teacher()->create([
            'email' => 'prof@isipa.cd',
            'password' => bcrypt('Initial2026!'),
            'must_change_password' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'prof@isipa.cd',
            'password' => 'Initial2026!',
        ]);

        $this->assertAuthenticatedAs($teacher);
        $response->assertRedirect('/password/change');
    }

    /**
     * Teste la redirection du CP/CPA vers la première connexion.
     */
    public function test_cp_unconfirmed_is_redirected_to_first_login(): void
    {
        $cp = User::factory()->cp()->create([
            'email' => 'cp@isipa.cd',
            'password' => bcrypt('Provisoire123!'),
            'profile_confirmed_at' => null,
        ]);

        $response = $this->post('/login', [
            'email' => 'cp@isipa.cd',
            'password' => 'Provisoire123!',
        ]);

        $this->assertAuthenticatedAs($cp);
        $response->assertRedirect('/first-login');
    }

    /**
     * Teste la redirection de l'étudiant non vérifié.
     */
    public function test_unverified_student_is_redirected_to_email_verify(): void
    {
        $student = User::factory()->student()->unverified()->create([
            'email' => 'unverified@isipa.cd',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'unverified@isipa.cd',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($student);
        $response->assertRedirect('/student/dashboard');
        $this->assertTrue($student->fresh()->hasVerifiedEmail());
    }

    /**
     * Teste la déconnexion.
     */
    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }
}
