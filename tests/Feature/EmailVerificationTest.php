<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que l'écran d'attente s'affiche pour un utilisateur non vérifié.
     */
    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/email/verify');

        $response->assertStatus(200);
        $response->assertSee('Vérifiez votre adresse e-mail');
    }

    /**
     * Vérifie qu'un étudiant peut valider son adresse e-mail via le lien signé.
     */
    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->student()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect('/student/dashboard');
    }

    /**
     * Vérifie le rejet en cas de hash invalide ou altéré.
     */
    public function test_email_can_not_be_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1('wrong-email@isipa.cd'),
            ]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertStatus(403);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    /**
     * Vérifie le renvoi de l'e-mail et la limitation à 3 demandes (RM-20).
     */
    public function test_verification_email_can_be_resent_with_rate_limiting(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        // 3 renvois autorisés
        for ($i = 1; $i <= 3; $i++) {
            $response = $this->actingAs($user)->post('/email/verification-notification');
            $response->assertSessionHas('status');
        }

        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 3);

        // La 4e tentative dans l'heure doit être bloquée
        $fourthResponse = $this->actingAs($user)->post('/email/verification-notification');
        $fourthResponse->assertSessionHas('error');
    }
}
