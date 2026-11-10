<?php

namespace Tests\Unit;

use App\Models\CourseSetting;
use App\Services\GeoService;
use Tests\TestCase;

class GeoServiceTest extends TestCase
{
    private GeoService $service;

    private CourseSetting $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GeoService;

        // Position approximative ISIPA Shaumba : -4.3250, 15.3050
        $this->settings = new CourseSetting([
            'geo_lat' => -4.32500000,
            'geo_lng' => 15.30500000,
            'geo_radius_m' => 100,
            'geo_max_accuracy_m' => 50,
        ]);
    }

    public function test_rejects_missing_or_invalid_coordinates(): void
    {
        $res = $this->service->check(null, 15.305, 10.0, $this->settings);
        $this->assertFalse($res['allowed']);
        $this->assertEquals('GEO_MISSING', $res['code']);

        $res2 = $this->service->check(-4.325, null, 10.0, $this->settings);
        $this->assertFalse($res2['allowed']);
        $this->assertEquals('GEO_MISSING', $res2['code']);

        $res3 = $this->service->check(-95.0, 15.305, 10.0, $this->settings);
        $this->assertFalse($res3['allowed']);
        $this->assertEquals('GEO_MISSING', $res3['code']);
    }

    public function test_rejects_low_accuracy(): void
    {
        // Précision 60 m > max 50 m
        $res = $this->service->check(-4.325, 15.305, 60.0, $this->settings);
        $this->assertFalse($res['allowed']);
        $this->assertEquals('LOW_ACCURACY', $res['code']);
    }

    public function test_rejects_out_of_zone(): void
    {
        // 500 mètres plus loin
        $res = $this->service->check(-4.3300, 15.3050, 15.0, $this->settings);
        $this->assertFalse($res['allowed']);
        $this->assertEquals('OUT_OF_ZONE', $res['code']);
        $this->assertGreaterThan(100, $res['distance_m']);
    }

    public function test_allows_valid_position_inside_radius(): void
    {
        // Exactement au centre avec 10m de précision
        $res = $this->service->check(-4.32500000, 15.30500000, 10.0, $this->settings);
        $this->assertTrue($res['allowed']);
        $this->assertNull($res['code']);
        $this->assertEquals(0.0, $res['distance_m']);

        // À ~25 mètres du centre
        $res2 = $this->service->check(-4.32515000, 15.30500000, 15.0, $this->settings);
        $this->assertTrue($res2['allowed']);
        $this->assertLessThanOrEqual(100, $res2['distance_m']);
    }

    public function test_haversine_distance_calculation(): void
    {
        // Distance connue entre Paris et Londres : ~343 km
        $dist = $this->service->haversineDistance(48.8566, 2.3522, 51.5074, -0.1278);
        $this->assertEqualsWithDelta(343500, $dist, 2000); // delta 2 km
    }
}
