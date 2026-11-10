<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use App\Services\NameNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $defaultTeacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);

        Course::factory()->create([
            'teacher_id' => $defaultTeacher->id,
            'title' => 'Programmation Web',
            'code' => 'DEV-301',
            'promotion' => 'L2 LMD Génie Logiciel',
            'institution_name' => 'ISIPA Shaumba',
            'academic_year' => '2025-2026',
        ]);
    }

    /**
     * Vérifie que l'écran de profil est accessible pour un utilisateur connecté.
     */
    public function test_user_can_view_profile_page(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($teacher)->get('/profile');

        $response->assertStatus(200);
        $response->assertSee('Mon Profil Utilisateur');
        $response->assertSee('Programmation Web');
        $response->assertSee('L2 LMD Génie Logiciel');
    }

    /**
     * Vérifie qu'un titulaire peut mettre à jour ses informations et celles du cours.
     */
    public function test_teacher_can_update_personal_and_course_information(): void
    {
        $teacher = User::factory()->teacher()->create([
            'must_change_password' => false,
            'last_name' => 'MUKENDI',
            'first_name' => 'Jean',
        ]);

        $response = $this->actingAs($teacher)->put('/profile', [
            'last_name' => 'MUKENDI',
            'middle_name' => 'KABEYA',
            'first_name' => 'Jean-Paul',
            'email' => 'prof.mukendi@isipa.ac.cd',
            'course_title' => 'Algorithmique Avancée & BD',
            'course_code' => 'DEV-302',
            'course_promotion' => 'L3 LMD Génie Logiciel',
            'academic_year' => '2025-2026',
        ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('success');

        $teacher->refresh();
        $this->assertEquals('Jean-Paul', $teacher->first_name);
        $this->assertEquals('KABEYA', $teacher->middle_name);
        $this->assertEquals('prof.mukendi@isipa.ac.cd', $teacher->email);

        $course = Course::first();
        $this->assertEquals('Algorithmique Avancée & BD', $course->title);
        $this->assertEquals('DEV-302', $course->code);
        $this->assertEquals('L3 LMD Génie Logiciel', $course->promotion);
    }

    /**
     * Vérifie qu'un étudiant peut modifier ses noms et que sa fiche étudiante est synchronisée.
     */
    public function test_student_can_update_names_and_sync_student_record(): void
    {
        $user = User::factory()->student()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
            'last_name' => 'ILUNGA',
            'first_name' => 'David',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'last_name' => 'ILUNGA',
            'first_name' => 'David',
            'name_key' => NameNormalizer::generateKey('ILUNGA', null, 'David'),
            'enrolled_at' => now(),
        ]);

        $response = $this->actingAs($user)->put('/profile', [
            'last_name' => 'ILUNGA',
            'middle_name' => 'TSHITENGE',
            'first_name' => 'David',
            'email' => $user->email,
        ]);

        $response->assertRedirect('/profile');

        $user->refresh();
        $this->assertEquals('TSHITENGE', $user->middle_name);

        $student->refresh();
        $this->assertEquals('TSHITENGE', $student->middle_name);
        $this->assertEquals(NameNormalizer::generateKey('ILUNGA', 'TSHITENGE', 'David'), $student->name_key);
    }

    /**
     * Vérifie qu'un étudiant ne peut pas modifier les informations du cours.
     */
    public function test_student_cannot_alter_course_information(): void
    {
        $student = User::factory()->student()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($student)->put('/profile', [
            'last_name' => $student->last_name,
            'first_name' => $student->first_name,
            'email' => $student->email,
            'course_title' => 'Cours Piraté',
            'course_promotion' => 'Promotion Fausse',
        ]);

        $course = Course::first();
        $this->assertEquals('Programmation Web', $course->title);
        $this->assertEquals('L2 LMD Génie Logiciel', $course->promotion);
    }

    /**
     * Vérifie la mise à jour du mot de passe depuis le profil avec l'ancien mot de passe.
     */
    public function test_user_can_update_password_from_profile(): void
    {
        $user = User::factory()->student()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
            'password' => Hash::make('AncienMotDePasse1!'),
        ]);

        $response = $this->actingAs($user)->put('/profile', [
            'last_name' => $user->last_name,
            'first_name' => $user->first_name,
            'email' => $user->email,
            'current_password' => 'AncienMotDePasse1!',
            'new_password' => 'NouveauMotDePasse2!',
            'new_password_confirmation' => 'NouveauMotDePasse2!',
        ]);

        $response->assertRedirect('/profile');
        $this->assertTrue(Hash::check('NouveauMotDePasse2!', $user->fresh()->password));
    }
}
