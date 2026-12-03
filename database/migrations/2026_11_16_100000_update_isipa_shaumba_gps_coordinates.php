<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Met à jour les coordonnées GPS de référence pour ISIPA Shaumba
     * (N° 7518, Avenue Shaumba / ex-Prince de Liège, Gombe, Kinshasa).
     *
     * Coordonnées cibles :
     * - Latitude : -4.3286000
     * - Longitude : 15.3005000
     * - Rayon toléré : 450 mètres (englobe l'intégralité du campus et ses abords)
     * - Précision max : 250 mètres (adapté aux signaux GPS atténués en intérieur)
     */
    public function up(): void
    {
        DB::table('course_settings')->update([
            'geo_lat' => -4.3286000,
            'geo_lng' => 15.3005000,
            'geo_radius_m' => 450,
            'geo_max_accuracy_m' => 250,
            'updated_at' => now(),
        ]);
    }

    /**
     * Annule la mise à jour (rollback vers les anciennes valeurs par défaut).
     */
    public function down(): void
    {
        DB::table('course_settings')->update([
            'geo_lat' => -4.3160000,
            'geo_lng' => 15.2955000,
            'geo_radius_m' => 350,
            'geo_max_accuracy_m' => 150,
            'updated_at' => now(),
        ]);
    }
};
