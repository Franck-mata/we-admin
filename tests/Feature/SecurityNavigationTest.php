<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RouteHashService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityNavigationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Vérifie que la page 404 personnalisée s'affiche avec les images et éléments WeAdmin.
     */
    public function test_custom_404_page_is_rendered(): void
    {
        $response = $this->get('/page-inexistante-pour-tester-404');

        $response->assertStatus(404);
        $response->assertSee('Page introuvable');
        $response->assertSee('404-search.png');
        $response->assertSee('WeAdmin');
    }

    /**
     * Vérifie la résolution d'une URL hachée vers la route réelle.
     */
    public function test_hashed_route_resolves_and_redirects(): void
    {
        $hashCp = RouteHashService::getHashForRoute('cp.dashboard');
        $this->assertEquals('e5a91b3f', $hashCp);

        $response = $this->get("/r/{$hashCp}");

        $response->assertRedirect('/cp/dashboard');
    }

    /**
     * Vérifie qu'un hash inconnu renvoie une erreur 404.
     */
    public function test_unknown_hash_returns_404(): void
    {
        $response = $this->get('/r/invalide999');

        $response->assertStatus(404);
        $response->assertSee('Page introuvable');
    }

    /**
     * Vérifie que le bouton de retour sur 404 s'adapte au rôle de l'utilisateur.
     */
    public function test_404_home_button_adapts_to_user_role(): void
    {
        $student = User::factory()->student()->create([
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($student)->get('/autre-page-inexistante');

        $response->assertStatus(404);
        $response->assertSee('Retour à mon espace étudiant');
        $response->assertSee(route('student.dashboard'));
    }
}

