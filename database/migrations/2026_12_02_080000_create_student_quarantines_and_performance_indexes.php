<?php

use App\Services\NameNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('sorted_name_key')->nullable()->after('name_key')->index();
            $table->boolean('is_quarantined')->default(false)->after('sorted_name_key')->index();

            $table->index(['auditoire_id', 'name_key'], 'idx_students_aud_name_key');
            $table->index(['auditoire_id', 'is_quarantined', 'enrolled_at'], 'idx_students_aud_quar_enrolled');
        });

        // Backfill de sorted_name_key pour les fiches existantes
        DB::table('students')
            ->select(['id', 'last_name', 'middle_name', 'first_name'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $sortedKey = NameNormalizer::generateSortedKey(
                        $row->last_name,
                        $row->middle_name,
                        $row->first_name
                    );
                    DB::table('students')
                        ->where('id', $row->id)
                        ->update(['sorted_name_key' => $sortedKey]);
                }
            });

        // Table de réservation / quarantaine des étudiants fantômes et doublons
        Schema::create('student_quarantines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('auditoire_id')->nullable()->constrained('auditoires')->nullOnDelete();
            $table->foreignId('matched_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('reason', 60);
            $table->string('status', 30)->default('quarantined')->index();
            $table->string('student_name_snapshot', 200);
            $table->string('student_email_snapshot', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('detected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'auditoire_id'], 'idx_quarantine_status_aud');
            $table->index(['student_id', 'status'], 'idx_quarantine_student_status');
        });

        // Index SQL composites pour optimiser les requêtes multi-auditoires
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->index(['session_type', 'auditoire_id', 'status', 'closed_at'], 'idx_sessions_type_aud_status');
            $table->index(['owner_id', 'session_type', 'starts_at'], 'idx_sessions_owner_type_start');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->index(['type', 'auditoire_id'], 'idx_courses_type_aud');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'auditoire_id', 'is_active'], 'idx_users_role_aud_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_role_aud_active');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex('idx_courses_type_aud');
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropIndex('idx_sessions_type_aud_status');
            $table->dropIndex('idx_sessions_owner_type_start');
        });

        Schema::dropIfExists('student_quarantines');

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('idx_students_aud_name_key');
            $table->dropIndex('idx_students_aud_quar_enrolled');
            $table->dropColumn(['sorted_name_key', 'is_quarantined']);
        });
    }
};
