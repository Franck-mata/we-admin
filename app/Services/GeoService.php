<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\CourseSetting;
use App\Models\GeoCheck;
use App\Models\User;

/**
 * Service de contrôle de géolocalisation selon la règle RM-05 (Haversine, précision et rayon).
 */
class GeoService
{
    public const EARTH_RADIUS_METERS = 6371000;

    /**
     * Valide la position d'un utilisateur par rapport au campus ISIPA.
     *
     * @return array{
     *     allowed: bool,
     *     distance_m: ?float,
     *     code: ?string,
     *     message: ?string
     * }
     */
    public function check(
        ?float $lat,
        ?float $lng,
        ?float $accuracy,
        CourseSetting $settings
    ): array {
        // 1. Rejette si l'un des trois est absent ou non numérique
        if ($lat === null || $lng === null || $accuracy === null) {
            return [
                'allowed' => false,
                'distance_m' => null,
                'code' => 'GEO_MISSING',
                'message' => 'Coordonnées de géolocalisation absentes ou incomplètes.',
            ];
        }

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $accuracy < 0) {
            return [
                'allowed' => false,
                'distance_m' => null,
                'code' => 'GEO_MISSING',
                'message' => 'Coordonnées GPS invalides.',
            ];
        }

        // 2. Rejette si précision insuffisante (défaut tolérant à 250m pour les bâtiments fermés)
        $maxAccuracy = (float) ($settings->geo_max_accuracy_m ?? 250.0);
        if ($accuracy > $maxAccuracy) {
            return [
                'allowed' => false,
                'distance_m' => null,
                'code' => 'LOW_ACCURACY',
                'message' => sprintf(
                    'Précision GPS insuffisante (%.0f m, maximum requis : %.0f m). Rapprochez-vous d\'une ouverture ou activez la localisation de haute précision.',
                    $accuracy,
                    $maxAccuracy
                ),
            ];
        }

        // 3. Distance Haversine
        $distance = $this->haversineDistance(
            (float) $settings->geo_lat,
            (float) $settings->geo_lng,
            $lat,
            $lng
        );

        // 4. Rejette si hors zone (défaut réaliste 350m pour couvrir l'ensemble du campus)
        $radius = (float) ($settings->geo_radius_m ?? 350.0);
        if ($distance > $radius) {
            return [
                'allowed' => false,
                'distance_m' => round($distance, 1),
                'code' => 'OUT_OF_ZONE',
                'message' => sprintf(
                    'Vous êtes situé à %.0f m de l\'ISIPA Shaumba (rayon autorisé : %.0f m). Rapprochez-vous du site pour valider.',
                    $distance,
                    $radius
                ),
            ];
        }

        return [
            'allowed' => true,
            'distance_m' => round($distance, 1),
            'code' => null,
            'message' => null,
        ];
    }

    /**
     * Formule de Haversine pour calculer la distance orthodromique en mètres entre deux points géographiques.
     */
    public function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lng1Rad = deg2rad($lng1);
        $lat2Rad = deg2rad($lat2);
        $lng2Rad = deg2rad($lng2);

        $deltaLat = $lat2Rad - $lat1Rad;
        $deltaLng = $lng2Rad - $lng1Rad;

        $a = sin($deltaLat / 2) ** 2 + cos($lat1Rad) * cos($lat2Rad) * (sin($deltaLng / 2) ** 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * Journalise un contrôle GPS dans la table geo_checks (RM-05).
     */
    public function recordCheck(
        User $user,
        ClassSession $session,
        ?float $lat,
        ?float $lng,
        ?float $accuracy,
        ?float $distance,
        bool $allowed,
        ?string $reason = null
    ): GeoCheck {
        return GeoCheck::create([
            'user_id' => $user->id,
            'class_session_id' => $session->id,
            'lat' => $lat,
            'lng' => $lng,
            'accuracy_m' => $accuracy,
            'distance_m' => $distance,
            'allowed' => $allowed,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
