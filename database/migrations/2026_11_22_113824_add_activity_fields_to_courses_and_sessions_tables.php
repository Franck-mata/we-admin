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
        Schema::table('courses', function (Blueprint $table) {
            $table->string('type', 30)->default('main')->after('code'); // 'main' (cours principal) ou 'activity' (activité/autre cours CP)
            $table->foreignId('created_by_user_id')->nullable()->after('teacher_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->string('session_type', 30)->default('main')->after('course_id'); // 'main' ou 'activity'
            $table->decimal('lat', 10, 8)->nullable()->after('qr_secret'); // Position GPS capturée lors de l'ouverture
            $table->decimal('lng', 11, 8)->nullable()->after('lat');
            $table->decimal('radius_m', 8, 2)->nullable()->after('lng');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn(['session_type', 'lat', 'lng', 'radius_m']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['type']);
        });
    }
};
