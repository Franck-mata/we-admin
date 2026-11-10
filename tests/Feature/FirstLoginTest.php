<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FirstLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que l'écran de première connexion s'affiche pour un CP avec profil non confirmé.
     */
    public function test_first_login_screen_can_be_rendered_for_unconfirmed_cp(): void
    {
        $cp = User::factory()->cp()->create([
            'last_name' => 'KASEREKA',
            'first_name' => 'Patrick',
        ]);

        $response = $this->actingAs($cp)->get('/first-login');

        $response->assertStatus(200);
        $response->assertSee('Bienvenue sur votre espace');
        $response->assertSee('KASEREKA');
        $response->assertSee('Patrick');
    }

    /**
     * Vérifie qu'un CP peut corriger son identité, définir son mot de passe et confirmer son profil (RM-18).
     */
    public function test_cp_can_confirm_profile_and_update_information(): void
    {
        $cp = User::factory()->cp()->create([
            'last_name' => 'KASEREKA',
            'middle_name' => null,
            'first_name' => 'Patrik', // Faute d'orthographe à corriger
        ]);

        $student = Student::create([
            'user_id' => $cp->id,
            'last_name' => 'KASEREKA',
            'first_name' => 'Patrik',
            'name_key' => NameNormalizer::generateKey('KASEREKA', null, 'Patrik'),
            'enrolled_at' => now(),
        ]);

        $response = $this->actingAs($cp)->post('/first-login', [
            'last_name' => 'KASEREKA',
            'middle_name' => 'MUVUNGA',
            'first_name' => 'Patrick', // Correction
            'password' => 'MonNouveauMdp123!',
            'password_confirmation' => 'MonNouveauMdp123!',
        ]);

        $response->assertRedirect('/cp/dashboard');

        $freshCp = $cp->fresh();
        $this->assertNotNull($freshCp->profile_confirmed_at);
        $this->assertFalse($freshCp->must_change_password);
        $this->assertEquals('Patrick', $freshCp->first_name);
        $this->assertEquals('MUVUNGA', $freshCp->middle_name);
        $this->assertTrue(Hash::check('MonNouveauMdp123!', $freshCp->password));

        // Vérification de la synchronisation de la fiche étudiante liée (RM-18)
        $freshStudent = $student->fresh();
        $this->assertEquals('Patrick', $freshStudent->first_name);
        $this->assertEquals('MUVUNGA', $freshStudent->middle_name);
        $this->assertEquals(NameNormalizer::generateKey('KASEREKA', 'MUVUNGA', 'Patrick'), $freshStudent->name_key);
    }
}
