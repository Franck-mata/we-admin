<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Exécute les seeders de l'application.
     */
    public function run(): void
    {
        $this->call([
            TeacherSeeder::class,
            CourseSeeder::class,
        ]);
    }
}
