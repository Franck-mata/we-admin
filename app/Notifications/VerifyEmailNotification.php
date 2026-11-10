<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    use Queueable;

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
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('[WeAdmin] Vérification de votre adresse e-mail - ISIPA Shaumba')
            ->greeting("Bonjour {$notifiable->first_name},")
            ->line('Merci pour votre inscription sur WeAdmin, la plateforme de gestion des présences de l\'ISIPA Shaumba.')
            ->line('Veuillez cliquer sur le bouton ci-dessous pour confirmer votre adresse e-mail et valider votre compte étudiant :')
            ->action('Vérifier mon adresse e-mail', $verificationUrl)
            ->line('Ce lien de vérification expirera dans 60 minutes.')
            ->line('Si vous n\'avez pas créé de compte sur WeAdmin, aucune action supplémentaire n\'est requise.')
            ->salutation("Cordialement,\nL'administration ISIPA Shaumba");
    }

    /**
     * Génère l'URL signée temporaire de vérification.
     */
    protected function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
