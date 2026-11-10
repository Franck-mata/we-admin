<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie l'affichage du formulaire de demande de réinitialisation.
     */
    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Mot de passe oublié');
    }

    /**
     * Vérifie qu'un utilisateur existant reçoit la notification de réinitialisation.
     */
    public function test_reset_password_link_can_be_requested_for_existing_user(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'etudiant@isipa.cd']);

        $response = $this->post('/forgot-password', [
            'email' => 'etudiant@isipa.cd',
        ]);

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    /**
     * Vérifie la réponse identique pour une adresse inexistante (anti-énumération, RM-20).
     */
    public function test_reset_password_link_gives_identical_response_for_non_existent_user(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', [
            'email' => 'inexistant@isipa.cd',
        ]);

        $response->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    /**
     * Vérifie qu'un mot de passe peut être réinitialisé avec un jeton valide.
     */
    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'jean@isipa.cd']);

        $token = Password::broker()->createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'jean@isipa.cd',
            'password' => 'NouveauMotDePasse123!',
            'password_confirmation' => 'NouveauMotDePasse123!',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('NouveauMotDePasse123!', $user->fresh()->password));
    }
}
