<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->unique()->constrained('courses')->cascadeOnDelete();
            $table->decimal('geo_lat', 10, 7)->default(-4.3267000); // ISIPA Shaumba
            $table->decimal('geo_lng', 10, 7)->default(15.3022000);
            $table->unsignedInteger('geo_radius_m')->default(100);
            $table->unsignedInteger('geo_max_accuracy_m')->default(50);
            $table->unsignedInteger('grading_tolerance_minutes')->default(30);
            $table->unsignedInteger('grading_step_minutes')->default(30);
            $table->unsignedInteger('grading_penalty_half_points')->default(2); // 2 demi-points = 1 point
            $table->unsignedInteger('grading_max')->default(10);
            $table->unsignedInteger('absence_threshold_minutes')->nullable();
            $table->unsignedInteger('qr_ttl_seconds')->default(15);
            $table->unsignedInteger('qr_grace_slots')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_settings');
    }
};
