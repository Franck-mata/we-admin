<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeacherSeeder extends Seeder
{
    /**
     * Crée le compte titulaire initial selon les variables .env (RM-16).
     */
    public function run(): void
    {
        $email = env('TEACHER_EMAIL', 'prof@weadmin.cd');
        $initialPassword = env('TEACHER_INITIAL_PASSWORD', 'WeAdmin2026!');

        User::updateOrCreate(
            ['email' => mb_strtolower($email, 'UTF-8')],
            [
                'role' => 'teacher',
                'password' => Hash::make($initialPassword),
                'last_name' => 'KANYINDA',
                'middle_name' => 'MUKENDI',
                'first_name' => 'Professeur',
                'must_change_password' => true,
                'email_verified_at' => now(),
                'profile_confirmed_at' => now(),
                'is_active' => true,
            ]
        );
    }
}
