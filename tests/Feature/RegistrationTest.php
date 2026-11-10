<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que la page d'inscription s'affiche correctement.
     */
    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Inscription étudiant');
        $response->assertSee('Nom');
        $response->assertSee('Prénom');
        $response->assertSee('Adresse e-mail');
    }

    /**
     * Vérifie qu'un étudiant peut s'inscrire et reçoit la notification de vérification d'e-mail.
     */
    public function test_students_can_register_and_receive_verification_notification(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'last_name' => 'MUKENDI',
            'middle_name' => 'KABANGA',
            'first_name' => 'Jean-Paul',
            'email' => 'jeanpaul@isipa.cd',
            'password' => 'MotDePasseFort123!',
            'password_confirmation' => 'MotDePasseFort123!',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/email/verify');

        $user = User::where('email', 'jeanpaul@isipa.cd')->first();
        $this->assertNotNull($user);
        $this->assertEquals('student', $user->role);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    /**
     * Vérifie que le rôle ne peut pas être falsifié lors de l'inscription (RM-16).
     */
    public function test_role_cannot_be_tampered_during_registration(): void
    {
        $response = $this->post('/register', [
            'role' => 'teacher', // Tentative d'élévation de privilèges
            'last_name' => 'HACKER',
            'first_name' => 'Bob',
            'email' => 'hacker@isipa.cd',
            'password' => 'Secret12345!',
            'password_confirmation' => 'Secret12345!',
        ]);

        $user = User::where('email', 'hacker@isipa.cd')->first();
        $this->assertNotNull($user);
        $this->assertEquals('student', $user->role);
    }

    /**
     * Vérifie que deux comptes ne peuvent pas partager la même adresse e-mail.
     */
    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'existant@isipa.cd']);

        $response = $this->post('/register', [
            'last_name' => 'DOUBLON',
            'first_name' => 'Paul',
            'email' => 'existant@isipa.cd',
            'password' => 'Secret12345!',
            'password_confirmation' => 'Secret12345!',
        ]);

        $response->assertSessionHasErrors('email');
    }
}
