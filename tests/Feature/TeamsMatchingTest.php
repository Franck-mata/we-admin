<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\TeamsAccount;
use App\Models\User;
use App\Services\TeamsMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamsMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_matches_student_name_regardless_of_word_order_or_case(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'last_name' => 'AGANZE',
            'middle_name' => 'MUDERHWA',
            'first_name' => 'DAVID',
        ]);

        Student::factory()->create(['user_id' => $user->id]);

        $service = app(TeamsMatchingService::class);
        $matched = $service->findMatchingUser('David Aganze Muderhwa');

        $this->assertNotNull($matched);
        $this->assertEquals($user->id, $matched->id);
    }

    public function test_student_sees_teams_card_and_can_acknowledge(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'last_name' => 'AHAMA',
            'middle_name' => 'LIMBENGA',
            'first_name' => 'DIVIN',
            'is_active' => true,
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);

        Student::factory()->create(['user_id' => $user->id]);

        $account = TeamsAccount::create([
            'full_name' => 'AHAMA LIMBENGA DIVIN',
            'normalized_name' => 'ahama divin limbenga',
            'teams_email' => 'ahama.limbengadivin@students.isipa.ac.cd',
            'initial_password' => 'Isipa2026',
            'user_id' => $user->id,
            'is_acknowledged' => false,
        ]);

        $response = $this->actingAs($user)->get(route('student.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('ahama.limbengadivin@students.isipa.ac.cd');
        $response->assertSee('Isipa2026');

        // Acquittement
        $ackResponse = $this->actingAs($user)->post(route('teams.acknowledge'));
        $ackResponse->assertRedirect();

        $account->refresh();
        $this->assertTrue($account->is_acknowledged);

        // La carte disparaît du tableau de bord
        $response2 = $this->actingAs($user)->get(route('student.dashboard'));
        $response2->assertDontSee('id="teams-alert-card"', false);

        // Mais reste accessible sur son historique
        $historyResponse = $this->actingAs($user)->get(route('student.history'));
        $historyResponse->assertSee('ahama.limbengadivin@students.isipa.ac.cd');
    }

    public function test_cp_can_view_and_manually_link_teams_account(): void
    {
        $cpUser = User::factory()->create([
            'role' => 'cp',
            'is_active' => true,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
        ]);

        $studentUser = User::factory()->create([
            'role' => 'student',
            'last_name' => 'KASONGO',
            'first_name' => 'Jean',
        ]);

        $account = TeamsAccount::create([
            'full_name' => 'KASONGO TSHIMANGA Jean',
            'normalized_name' => 'jean kasongo tshimanga',
            'teams_email' => 'kasongo.jean@students.isipa.ac.cd',
            'initial_password' => 'Isipa2026',
            'user_id' => null,
        ]);

        $response = $this->actingAs($cpUser)->get(route('cp.teams.index'));
        $response->assertStatus(200);
        $response->assertSee('KASONGO TSHIMANGA Jean');

        // Liaison manuelle
        $linkResponse = $this->actingAs($cpUser)->post(route('cp.teams.link', $account), [
            'user_id' => $studentUser->id,
        ]);

        $linkResponse->assertRedirect(route('cp.teams.index'));
        $account->refresh();
        $this->assertEquals($studentUser->id, $account->user_id);
    }
}
