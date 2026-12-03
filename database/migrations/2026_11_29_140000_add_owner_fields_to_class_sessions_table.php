<?php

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
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('course_id')->constrained('users')->cascadeOnDelete();
            $table->string('owner_role', 20)->default('teacher')->after('owner_id');

            $table->index(['owner_id', 'status']);
            $table->index(['owner_role', 'status']);
        });

        // Remplir owner_id à partir de created_by pour les lignes existantes
        if (Schema::hasColumn('class_sessions', 'created_by')) {
            DB::table('class_sessions')->whereNull('owner_id')->update([
                'owner_id' => DB::raw('created_by'),
            ]);
        }

        // Remplir owner_role selon le rôle effectif de l'utilisateur
        $users = DB::table('users')->select('id', 'role')->get();
        foreach ($users as $user) {
            DB::table('class_sessions')
                ->where('owner_id', $user->id)
                ->update(['owner_role' => $user->role ?? 'teacher']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['owner_role']);
        });
    }
};
