<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Crée une nouvelle instance de notification.
     */
    public function __construct(public string $token) {}

    /**
     * Canaux de notification.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Représentation du message par e-mail en français.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('[WeAdmin] Réinitialisation de votre mot de passe - ISIPA Shaumba')
            ->greeting("Bonjour {$notifiable->first_name},")
            ->line('Vous recevez cet e-mail car nous avons reçu une demande de réinitialisation de mot de passe pour votre compte.')
            ->line('Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe :')
            ->action('Réinitialiser mon mot de passe', $resetUrl)
            ->line('Ce lien de réinitialisation expirera dans 60 minutes.')
            ->line('Si vous n\'avez pas demandé cette réinitialisation, vous pouvez ignorer cet e-mail en toute sécurité.')
            ->salutation("Cordialement,\nL'administration ISIPA Shaumba");
    }
}
