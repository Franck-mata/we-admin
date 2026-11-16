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
        $addStatus = ! Schema::hasColumn('absence_justifications', 'status');
        $addScore = ! Schema::hasColumn('absence_justifications', 'score');

        if ($addStatus || $addScore) {
            Schema::table('absence_justifications', function (Blueprint $table) use ($addStatus, $addScore): void {
                if ($addStatus) {
                    $table->string('status')->default('justified')->after('reason');
                }

                if ($addScore) {
                    $table->decimal('score', 3, 1)->nullable()->after('status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absence_justifications', function (Blueprint $table) {
            $table->dropColumn(['status', 'score']);
        });
    }
};
