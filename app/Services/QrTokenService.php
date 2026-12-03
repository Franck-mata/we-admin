<?php

namespace App\Services;

use App\Models\ClassSession;

/**
 * Service de génération et validation de jetons QR signés sans état (RM-07).
 */
class QrTokenService
{
    /**
     * Génère un jeton QR signé pour une séance et un instant donnés.
     *
     * @return array{token: string, expires_in: int, slot: int}
     */
    public function generateToken(ClassSession $session, ?int $timestamp = null): array
    {
        $time = $timestamp ?? time();
        $ttl = (int) ($session->course->settings->qr_ttl_seconds ?? 15);

        $slot = (int) floor($time / $ttl);
        $secondsRemaining = $ttl - ($time % $ttl);

        $payload = $session->id.':'.$slot;
        // HMAC-SHA256 tronqué à 16 octets (binaire)
        $rawHmac = hash_hmac('sha256', $payload, $session->qr_secret, true);
        $mac = substr($rawHmac, 0, 16);

        $tokenPayload = $payload.':'.bin2hex($mac);
        $token = $this->base64UrlEncode($tokenPayload);

        return [
            'token' => $token,
            'expires_in' => $secondsRemaining,
            'slot' => $slot,
        ];
    }

    /**
     * Valide un jeton QR par rapport à la séance et à l'instant du serveur.
     *
     * @return array{valid: bool, code: ?string, slot: ?int}
     */
    public function validateToken(string $token, ClassSession $session, ?int $timestamp = null): array
    {
        $time = $timestamp ?? time();
        $ttl = (int) ($session->course->settings->qr_ttl_seconds ?? 15);
        $graceSlots = (int) ($session->course->settings->qr_grace_slots ?? 1);

        $decoded = $this->base64UrlDecode($token);
        if ($decoded === null) {
            return ['valid' => false, 'code' => 'QR_INVALID', 'slot' => null];
        }

        $parts = explode(':', $decoded);
        if (count($parts) !== 3) {
            return ['valid' => false, 'code' => 'QR_INVALID', 'slot' => null];
        }

        [$sessionId, $tokenSlot, $providedHexMac] = $parts;

        // Vérification de l'identifiant de séance
        if ((int) $sessionId !== (int) $session->id) {
            return ['valid' => false, 'code' => 'QR_INVALID', 'slot' => null];
        }

        $tokenSlotInt = (int) $tokenSlot;
        $currentSlot = (int) floor($time / $ttl);

        // Tolérance anti-dérive d'horloge de 1 slot dans le futur
        if ($tokenSlotInt > ($currentSlot + 1)) {
            return ['valid' => false, 'code' => 'QR_INVALID', 'slot' => $tokenSlotInt];
        }

        // Vérification de la signature HMAC
        $payload = $session->id.':'.$tokenSlot;
        $expectedRawHmac = hash_hmac('sha256', $payload, $session->qr_secret, true);
        $expectedHexMac = bin2hex(substr($expectedRawHmac, 0, 16));

        if (! hash_equals($expectedHexMac, $providedHexMac)) {
            return ['valid' => false, 'code' => 'QR_INVALID', 'slot' => $tokenSlotInt];
        }

        // Vérification du délai d'expiration (avec tolérance réseau et slots de grâce)
        if ($tokenSlotInt < ($currentSlot - $graceSlots)) {
            return ['valid' => false, 'code' => 'QR_EXPIRED', 'slot' => $tokenSlotInt];
        }

        return [
            'valid' => true,
            'code' => null,
            'slot' => $tokenSlotInt,
        ];
    }

    /**
     * Décode les métadonnées de base d'un jeton QR sans valider la signature HMAC.
     *
     * @return array{session_id: int, slot: int}|null
     */
    public function decodePayload(string $token): ?array
    {
        $decoded = $this->base64UrlDecode($token);
        if ($decoded === null) {
            return null;
        }

        $parts = explode(':', $decoded);
        if (count($parts) !== 3) {
            return null;
        }

        return [
            'session_id' => (int) $parts[0],
            'slot' => (int) $parts[1],
        ];
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
