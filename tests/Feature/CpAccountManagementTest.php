<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CpAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que le titulaire peut accéder à la gestion des comptes CP/CPA.
     */
    public function test_teacher_can_view_cp_accounts_page(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($teacher)->get('/teacher/cp-accounts');

        $response->assertStatus(200);
        $response->assertSee('Nouveau compte CP ou CPA');
    }

    /**
     * Vérifie que la création d'un CP crée aussi sa fiche dans la liste du cours (RM-18).
     */
    public function test_teacher_can_create_cp_account_with_linked_student(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($teacher)->post('/teacher/cp-accounts', [
            'role' => 'cp',
            'last_name' => 'KASEREKA',
            'middle_name' => 'MUVUNGA',
            'first_name' => 'Patrick',
            'email' => 'cp.kasereka@isipa.cd',
            'password' => 'Provisoire2026!',
        ]);

        $response->assertRedirect('/teacher/cp-accounts');

        $cp = User::where('email', 'cp.kasereka@isipa.cd')->first();
        $this->assertNotNull($cp);
        $this->assertEquals('cp', $cp->role);
        $this->assertTrue($cp->must_change_password);
        $this->assertNull($cp->profile_confirmed_at);
        $this->assertNotNull($cp->email_verified_at); // Considéré vérifié (RM-20)

        // Fiche étudiante créée immédiatement (RM-18)
        $student = Student::where('user_id', $cp->id)->first();
        $this->assertNotNull($student);
        $this->assertEquals('KASEREKA', $student->last_name);
        $this->assertEquals('Patrick', $student->first_name);
        $this->assertNotNull($student->enrolled_at);
        $this->assertEquals(NameNormalizer::generateKey('KASEREKA', 'MUVUNGA', 'Patrick'), $student->name_key);
    }

    /**
     * Vérifie que le titulaire peut activer / désactiver un compte CP/CPA.
     */
    public function test_teacher_can_toggle_cp_account_status(): void
    {
        $teacher = User::factory()->teacher()->create(['must_change_password' => false]);
        $cp = User::factory()->cp()->create(['is_active' => true]);

        $response = $this->actingAs($teacher)->patch("/teacher/cp-accounts/{$cp->id}/toggle");

        $response->assertSessionHas('success');
        $this->assertFalse($cp->fresh()->is_active);

        // Réactivation
        $this->actingAs($teacher)->patch("/teacher/cp-accounts/{$cp->id}/toggle");
        $this->assertTrue($cp->fresh()->is_active);
    }

    /**
     * Vérifie que le titulaire peut réinitialiser le mot de passe d'un CP/CPA.
     */
    public function test_teacher_can_reset_cp_password(): void
    {
        $teacher = User::factory()->teacher()->create(['must_change_password' => false]);
        $cp = User::factory()->cp()->create();

        $response = $this->actingAs($teacher)->patch("/teacher/cp-accounts/{$cp->id}/reset-password", [
            'password' => 'NouveauProvisoire2026!',
        ]);

        $response->assertSessionHas('success');
        $freshCp = $cp->fresh();
        $this->assertTrue($freshCp->must_change_password);
        $this->assertTrue(Hash::check('NouveauProvisoire2026!', $freshCp->password));
    }

    /**
     * Vérifie la validation manuelle de l'e-mail d'un étudiant par le titulaire (RM-20).
     */
    public function test_teacher_can_manually_verify_student_email(): void
    {
        $teacher = User::factory()->teacher()->create(['must_change_password' => false]);
        $student = User::factory()->student()->unverified()->create();

        $response = $this->actingAs($teacher)->patch("/teacher/students/{$student->id}/verify-email");

        $response->assertSessionHas('success');
        $this->assertTrue($student->fresh()->hasVerifiedEmail());
    }
}
