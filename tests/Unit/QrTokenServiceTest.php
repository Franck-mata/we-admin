<?php

namespace Tests\Unit;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseSetting;
use App\Services\QrTokenService;
use Tests\TestCase;

class QrTokenServiceTest extends TestCase
{
    private QrTokenService $service;

    private ClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new QrTokenService;

        $course = new Course(['id' => 1]);
        $settings = new CourseSetting([
            'course_id' => 1,
            'qr_ttl_seconds' => 15,
            'qr_grace_slots' => 1,
        ]);
        $course->setRelation('settings', $settings);

        $this->session = new ClassSession([
            'course_id' => 1,
            'qr_secret' => 'secret_cle_random_1234567890',
        ]);
        $this->session->id = 42;
        $this->session->setRelation('course', $course);
    }

    public function test_generates_and_validates_token_immediately(): void
    {
        $fixedTime = 1700000000;
        $gen = $this->service->generateToken($this->session, $fixedTime);

        $this->assertNotEmpty($gen['token']);
        $this->assertLessThanOrEqual(15, $gen['expires_in']);

        $val = $this->service->validateToken($gen['token'], $this->session, $fixedTime);
        $this->assertTrue($val['valid']);
        $this->assertNull($val['code']);
    }

    public function test_accepts_token_within_grace_slot(): void
    {
        $genTime = 1700000000; // slot S
        $gen = $this->service->generateToken($this->session, $genTime);

        // 16 secondes plus tard -> slot S+1 (dans le délai de grâce de 1 slot)
        $valTime = $genTime + 16;
        $val = $this->service->validateToken($gen['token'], $this->session, $valTime);

        $this->assertTrue($val['valid']);
    }

    public function test_rejects_expired_token_beyond_grace_slot(): void
    {
        $genTime = 1700000000;
        $gen = $this->service->generateToken($this->session, $genTime);

        // 35 secondes plus tard -> slot S+2 (au-delà de la tolérance de 1 slot)
        $valTime = $genTime + 35;
        $val = $this->service->validateToken($gen['token'], $this->session, $valTime);

        $this->assertFalse($val['valid']);
        $this->assertEquals('QR_EXPIRED', $val['code']);
    }

    public function test_rejects_tampered_token(): void
    {
        $gen = $this->service->generateToken($this->session, 1700000000);
        $tampered = substr($gen['token'], 0, -4).'XXXX';

        $val = $this->service->validateToken($tampered, $this->session, 1700000000);
        $this->assertFalse($val['valid']);
        $this->assertEquals('QR_INVALID', $val['code']);
    }

    public function test_rejects_token_for_different_session(): void
    {
        $gen = $this->service->generateToken($this->session, 1700000000);

        $otherSession = new ClassSession([
            'course_id' => 1,
            'qr_secret' => 'secret_cle_random_1234567890',
        ]);
        $otherSession->id = 99;
        $otherSession->setRelation('course', $this->session->course);

        $val = $this->service->validateToken($gen['token'], $otherSession, 1700000000);
        $this->assertFalse($val['valid']);
        $this->assertEquals('QR_INVALID', $val['code']);
    }
}
