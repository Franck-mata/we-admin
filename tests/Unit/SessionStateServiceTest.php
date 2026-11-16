<?php

namespace Tests\Unit;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\SessionStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SessionStateServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SessionStateService $service;

    protected Course $course;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SessionStateService;
        $this->teacher = User::factory()->teacher()->create();
        $this->course = Course::factory()->create(['teacher_id' => $this->teacher->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(); // Réinitialiser le temps simulé
        parent::tearDown();
    }

    /**
     * Teste le calcul du statut effectif sans tâche cron (RM-10).
     */
    public function test_calculates_effective_status_dynamically(): void
    {
        $opensAt = Carbon::create(2026, 11, 10, 7, 30, 0, 'Africa/Kinshasa');
        $startsAt = Carbon::create(2026, 11, 10, 8, 0, 0, 'Africa/Kinshasa');
        $endsAt = Carbon::create(2026, 11, 10, 12, 0, 0, 'Africa/Kinshasa');

        $session = ClassSession::factory()->create([
            'course_id' => $this->course->id,
            'opens_at' => $opensAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'scheduled',
            'closed_at' => null,
        ]);

        // 1. Avant l'ouverture (07:15) -> scheduled
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 7, 15, 0, 'Africa/Kinshasa'));
        $this->assertEquals('scheduled', $this->service->getEffectiveStatus($session));
        $this->assertTrue($session->isScheduled());
        $this->assertFalse($session->isOpen());

        // 2. Dès l'ouverture des scans (07:30) -> open
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 7, 30, 0, 'Africa/Kinshasa'));
        $this->assertEquals('open', $this->service->getEffectiveStatus($session));
        $this->assertTrue($session->isOpen());

        // 3. En plein cours (10:00) -> open
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 10, 0, 0, 'Africa/Kinshasa'));
        $this->assertEquals('open', $this->service->getEffectiveStatus($session));

        // 4. Une seconde avant la fin (11:59:59) -> open
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 11, 59, 59, 'Africa/Kinshasa'));
        $this->assertEquals('open', $this->service->getEffectiveStatus($session));

        // 5. Après la fin prévue, le professeur doit encore clôturer l'appel.
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 12, 0, 0, 'Africa/Kinshasa'));
        $this->assertEquals('awaiting_close', $this->service->getEffectiveStatus($session));
        $this->assertFalse($session->isClosed());
        $this->assertFalse($session->isOpen());

        // 6. Si le professeur clôture la séance -> closed
        $session->closed_at = Carbon::now();
        $this->assertEquals('closed', $this->service->getEffectiveStatus($session));

        // 7. Si status est cancelled -> cancelled
        $session->status = 'cancelled';
        $this->assertEquals('cancelled', $this->service->getEffectiveStatus($session));
        $this->assertTrue($session->isCancelled());
    }

    /**
     * Teste l'interdiction de chevauchement de séances (RM-11).
     */
    public function test_prevents_overlapping_sessions(): void
    {
        $opensAt1 = Carbon::create(2026, 11, 10, 7, 30, 0);
        $startsAt1 = Carbon::create(2026, 11, 10, 8, 0, 0);
        $endsAt1 = Carbon::create(2026, 11, 10, 12, 0, 0);

        $this->service->schedule($this->course, $this->teacher, $opensAt1, $startsAt1, $endsAt1);

        // Tentative de programmation chevauchante (ex: 10:00 à 14:00)
        $this->expectException(ValidationException::class);

        $opensAt2 = Carbon::create(2026, 11, 10, 10, 0, 0);
        $startsAt2 = Carbon::create(2026, 11, 10, 10, 30, 0);
        $endsAt2 = Carbon::create(2026, 11, 10, 14, 0, 0);

        $this->service->schedule($this->course, $this->teacher, $opensAt2, $startsAt2, $endsAt2);
    }

    /**
     * Teste « Ouvrir maintenant » avec durée par défaut (RM-09).
     */
    public function test_open_now_creates_active_session(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 10, 8, 0, 0));

        $session = $this->service->openNow($this->course, $this->teacher);

        $this->assertEquals('open', $session->effective_status);
        $this->assertNotNull($session->qr_secret);
        $this->assertEquals(64, strlen($session->qr_secret));
        $this->assertEquals('2026-11-10 08:00:00', $session->opens_at->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-11-10 12:00:00', $session->ends_at->format('Y-m-d H:i:s'));
    }
}
