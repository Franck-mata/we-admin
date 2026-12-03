<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute l'empreinte matérielle de l'appareil à la table des présences
     * afin d'empêcher qu'un même téléphone soit utilisé pour scanner plusieurs fois dans la même séance.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('device_fingerprint', 64)->nullable()->after('distance_m');
            $table->index(['class_session_id', 'device_fingerprint']);
        });
    }

    /**
     * Annule la migration.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex(['class_session_id', 'device_fingerprint']);
            $table->dropColumn('device_fingerprint');
        });
    }
};
