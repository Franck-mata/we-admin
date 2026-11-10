<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie qu'un visiteur non connecté est redirigé vers la connexion.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/teacher/dashboard')->assertRedirect('/login');
        $this->get('/cp/dashboard')->assertRedirect('/login');
        $this->get('/student/dashboard')->assertRedirect('/login');
        $this->get('/teacher/cp-accounts')->assertRedirect('/login');
    }

    /**
     * Vérifie qu'un étudiant ne peut pas accéder aux espaces Titulaire et CP (403).
     */
    public function test_student_cannot_access_teacher_or_cp_routes(): void
    {
        $student = User::factory()->student()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($student)->get('/teacher/dashboard')->assertStatus(403);
        $this->actingAs($student)->get('/teacher/cp-accounts')->assertStatus(403);
        $this->actingAs($student)->get('/cp/dashboard')->assertStatus(403);
    }

    /**
     * Vérifie qu'un CP ne peut pas accéder à l'espace Titulaire (403).
     */
    public function test_cp_cannot_access_teacher_routes(): void
    {
        $cp = User::factory()->cp()->create([
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($cp)->get('/teacher/dashboard')->assertStatus(403);
        $this->actingAs($cp)->get('/teacher/cp-accounts')->assertStatus(403);
    }

    /**
     * Vérifie que le titulaire accède à son tableau de bord (200).
     */
    public function test_teacher_can_access_teacher_dashboard(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);

        $this->actingAs($teacher)->get('/teacher/dashboard')->assertStatus(200);
    }

    /**
     * Vérifie que le CP accède à son tableau de bord après confirmation (200).
     */
    public function test_confirmed_cp_can_access_cp_dashboard(): void
    {
        $cp = User::factory()->cp()->create([
            'profile_confirmed_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($cp)->get('/cp/dashboard')->assertStatus(200);
    }

    /**
     * Vérifie qu'un étudiant vérifié accède à son tableau de bord (200).
     */
    public function test_verified_student_can_access_student_dashboard(): void
    {
        $student = User::factory()->student()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->actingAs($student)->get('/student/dashboard')->assertStatus(200);
    }
}
