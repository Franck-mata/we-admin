<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\CourseSetting;
use Carbon\CarbonInterface;
use DomainException;

/**
 * Service de calcul des cotes de présence selon les règles RM-01, RM-02, RM-03.
 */
class GradingService
{
    /**
     * Calcule la cote d'une présence en fonction de l'heure d'arrivée du serveur et des réglages.
     *
     * @param  ClassSession  $session  La séance concernée
     * @param  CarbonInterface  $arrivedAt  L'heure d'arrivée constatée par le serveur
     * @return array{score: float, minutes_late: int, is_on_time: bool}
     *
     * @throws DomainException
     */
    public function calculate(ClassSession $session, CarbonInterface $arrivedAt): array
    {
        // RM-02 / RM-03 : Un scan après ou à l'heure exacte de fin est refusé
        if ($arrivedAt->greaterThanOrEqualTo($session->ends_at)) {
            throw new DomainException('SESSION_CLOSED');
        }

        /** @var CourseSetting $settings */
        $settings = $session->course->settings;

        $tolerance = (int) ($settings->grading_tolerance_minutes ?? 30);
        $step = (int) ($settings->grading_step_minutes ?? 30);
        $penaltyHalfPoints = (int) ($settings->grading_penalty_half_points ?? 2);
        $maxScore = (float) ($settings->grading_max ?? 10.0);
        $absenceThreshold = $settings->absence_threshold_minutes;

        // RM-01 : On ignore les secondes (8 h 30 min 59 s compte comme 8 h 30)
        $startsTruncated = $session->starts_at->copy()->setSecond(0)->setMicrosecond(0);
        $arrivedTruncated = $arrivedAt->copy()->setSecond(0)->setMicrosecond(0);

        if ($arrivedTruncated->lessThanOrEqualTo($startsTruncated)) {
            $minutesLate = 0;
        } else {
            $minutesLate = (int) $startsTruncated->diffInMinutes($arrivedTruncated);
        }

        // RM-03 : Seuil éventuel de retard limite au-delà duquel le scan est refusé
        if ($absenceThreshold !== null && $minutesLate > $absenceThreshold) {
            throw new DomainException('LATE_THRESHOLD_EXCEEDED');
        }

        if ($minutesLate <= $tolerance) {
            $score = $maxScore;
        } else {
            $n = (int) ceil(($minutesLate - $tolerance) / $step);
            // Demi-points entiers pour éviter les dérives de flottants
            $penalty = ($n * $penaltyHalfPoints) / 2.0;
            $score = max(0.0, $maxScore - $penalty);
        }

        return [
            'score' => round($score, 1),
            'minutes_late' => $minutesLate,
            'is_on_time' => ($score >= $maxScore),
        ];
    }
}
