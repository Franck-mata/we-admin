<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * Crée le cours unique et ses paramètres initiaux (Section 7).
     */
    public function run(): void
    {
        $teacher = User::where('role', 'teacher')->first();

        if (! $teacher) {
            $this->call(TeacherSeeder::class);
            $teacher = User::where('role', 'teacher')->first();
        }

        $course = Course::firstOrCreate(
            ['teacher_id' => $teacher->id],
            [
                'title' => 'Gestion de Base de Données & Programmation',
                'code' => 'BDD-ISIPA',
                'institution_name' => 'ISIPA Shaumba',
                'academic_year' => '2025-2026',
                'promotion' => 'L2 LMD Génie Logiciel',
            ]
        );

        CourseSetting::firstOrCreate(
            ['course_id' => $course->id],
            [
                'geo_lat' => (float) env('ISIPA_GEO_LAT', -4.3160),
                'geo_lng' => (float) env('ISIPA_GEO_LNG', 15.2955),
                'geo_radius_m' => (int) env('ISIPA_GEO_RADIUS_M', 350),
                'geo_max_accuracy_m' => (int) env('ISIPA_GEO_MAX_ACCURACY_M', 150),
                'grading_tolerance_minutes' => (int) env('GRADING_TOLERANCE_MINUTES', 30),
                'grading_step_minutes' => (int) env('GRADING_STEP_MINUTES', 30),
                'grading_penalty_half_points' => (int) env('GRADING_PENALTY_HALF_POINTS', 2),
                'grading_max' => 10,
                'absence_threshold_minutes' => null,
                'qr_ttl_seconds' => (int) env('QR_TTL_SECONDS', 15),
                'qr_grace_slots' => (int) env('QR_GRACE_SLOTS', 1),
            ]
        );
    }
}
