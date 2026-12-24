<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * O cadastro público de administradores está desativado em routes/auth.php.
 * Contas são criadas com "php artisan createadm".
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_mostra_a_pagina_inicial(): void
    {
        $this->get('/register')->assertOk()->assertViewIs('site.home');
    }

    public function test_cadastro_publico_de_usuario_esta_desativado(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertMethodNotAllowed();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
