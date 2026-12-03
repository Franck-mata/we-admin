<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie l'affichage du formulaire de réinitialisation directe.
     */
    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Réinitialiser mon mot de passe');
    }

    /**
     * Vérifie qu'un utilisateur existant peut réinitialiser directement son mot de passe sans e-mail.
     */
    public function test_user_can_directly_reset_password_with_email_and_new_password(): void
    {
        $user = User::factory()->create([
            'email' => 'etudiant@isipa.cd',
            'password' => Hash::make('AncienMotDePasse123!'),
            'must_change_password' => true,
        ]);

        $response = $this->post('/forgot-password', [
            'email' => 'etudiant@isipa.cd',
            'password' => 'NouveauMotDePasse456!',
            'password_confirmation' => 'NouveauMotDePasse456!',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status');

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NouveauMotDePasse456!', $freshUser->password));
        $this->assertFalse($freshUser->must_change_password);
    }

    /**
     * Vérifie le comportement si l'e-mail n'existe pas lors de la réinitialisation directe.
     */
    public function test_direct_reset_fails_if_email_does_not_exist(): void
    {
        $response = $this->post('/forgot-password', [
            'email' => 'inexistant@isipa.cd',
            'password' => 'NouveauMotDePasse456!',
            'password_confirmation' => 'NouveauMotDePasse456!',
        ]);

        $response->assertSessionHasErrors(['email']);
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
