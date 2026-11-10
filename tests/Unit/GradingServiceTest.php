<?php

namespace Tests\Unit;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Services\GradingService;
use Carbon\Carbon;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GradingServiceTest extends TestCase
{
    private GradingService $service;

    private ClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GradingService;

        $course = new Course([
            'id' => 1,
            'title' => 'Algorithmique',
            'code' => 'INFO-101',
        ]);

        $settings = new CourseSetting([
            'course_id' => 1,
            'grading_tolerance_minutes' => 30,
            'grading_step_minutes' => 30,
            'grading_penalty_half_points' => 2, // 1 point par pas
            'grading_max' => 10.0,
            'absence_threshold_minutes' => null,
        ]);

        $course->setRelation('settings', $settings);

        $this->session = new ClassSession([
            'id' => 1,
            'course_id' => 1,
            'opens_at' => Carbon::parse('2026-11-10 07:30:00', 'Africa/Kinshasa'),
            'starts_at' => Carbon::parse('2026-11-10 08:00:00', 'Africa/Kinshasa'),
            'ends_at' => Carbon::parse('2026-11-10 12:00:00', 'Africa/Kinshasa'),
        ]);

        $this->session->setRelation('course', $course);
    }

    /**
     * Test complet de la table RM-02.
     */
    #[DataProvider('rm02TestCases')]
    public function test_rm02_exact_boundary_cases(string $time, ?float $expectedScore, bool $shouldThrow = false): void
    {
        $arrivedAt = Carbon::parse("2026-11-10 {$time}", 'Africa/Kinshasa');

        if ($shouldThrow) {
            $this->expectException(DomainException::class);
            $this->service->calculate($this->session, $arrivedAt);

            return;
        }

        $result = $this->service->calculate($this->session, $arrivedAt);
        $this->assertEquals($expectedScore, $result['score'], "Heure {$time} a produit {$result['score']} au lieu de {$expectedScore}");
    }

    public static function rm02TestCases(): array
    {
        return [
            ['07:45:00', 10.0],
            ['08:00:00', 10.0],
            ['08:30:00', 10.0],
            ['08:30:59', 10.0],
            ['08:31:00', 9.0],
            ['09:00:59', 9.0],
            ['09:01:00', 8.0],
            ['09:30:00', 8.0],
            ['09:31:00', 7.0],
            ['10:00:00', 7.0],
            ['10:01:00', 6.0],
            ['10:30:00', 6.0],
            ['10:31:00', 5.0],
            ['11:00:00', 5.0],
            ['11:01:00', 4.0],
            ['11:30:00', 4.0],
            ['11:31:00', 3.0],
            ['11:59:59', 3.0],
            ['12:00:00', null, true], // Session terminée
        ];
    }
}
