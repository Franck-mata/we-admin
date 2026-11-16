<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentListTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_list_paginates_every_student_record_including_pending_enrollment(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'must_change_password' => false,
        ]);

        foreach (range('A', 'O') as $letter) {
            Student::factory()->create([
                'last_name' => "Etudiant {$letter}",
                'middle_name' => null,
                'first_name' => "Prenom {$letter}",
                'name_key' => "etudiant {$letter} prenom {$letter}",
            ]);
        }

        Student::factory()->pendingEnrollment()->create([
            'last_name' => 'Etudiant P',
            'middle_name' => null,
            'first_name' => 'Prenom P',
            'name_key' => 'etudiant p prenom p',
        ]);

        $firstPage = $this->actingAs($teacher)->get(route('teacher.students.index'));

        $firstPage->assertOk()
            ->assertSee('16 étudiants')
            ->assertSee('Times New Roman')
            ->assertSee('Suivant')
            ->assertDontSee('Rang')
            ->assertDontSee('bi-trophy-fill')
            ->assertViewHas('leaderboard', function ($leaderboard): bool {
                return $leaderboard->total() === 16
                    && $leaderboard->count() === 15
                    && $leaderboard->hasMorePages();
            });

        $secondPage = $this->get(route('teacher.students.index', ['page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Etudiant P')
            ->assertDontSee('Suivant')
            ->assertViewHas('leaderboard', function ($leaderboard): bool {
                return $leaderboard->total() === 16
                    && $leaderboard->count() === 1
                    && ! $leaderboard->hasMorePages();
            });
    }

    public function test_teacher_list_includes_existing_student_accounts_after_backfill(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);
        $studentAccount = User::factory()->student()->create([
            'last_name' => 'Ancien Etudiant',
            'middle_name' => 'Postnom',
            'first_name' => 'Prenom',
        ]);

        $migration = require database_path('migrations/2026_11_11_074519_backfill_student_records_for_existing_accounts.php');
        $migration->up();

        $this->assertDatabaseHas('students', [
            'user_id' => $studentAccount->id,
            'last_name' => 'Ancien Etudiant',
        ]);

        $this->actingAs($teacher)
            ->get(route('teacher.students.index'))
            ->assertOk()
            ->assertSee('Ancien Etudiant')
            ->assertSee('Prenom');
    }
}
