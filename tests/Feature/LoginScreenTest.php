<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginScreenTest extends TestCase
{
    /**
     * Vérifie que la racine redirige vers l'écran de connexion.
     */
    public function test_root_redirects_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    /**
     * Vérifie que l'écran de connexion est accessible et contient les éléments clés.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('ISIPA');
        $response->assertSee('Attendance');
        $response->assertSee('Adresse e-mail');
        $response->assertSee('Mot de passe');
        $response->assertSee('Se connecter');
    }
}
