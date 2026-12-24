<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * A recuperação de senha está desativada em routes/auth.php.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_telas_de_recuperacao_de_senha_estao_desativadas(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/reset-password/token')->assertNotFound();
    }

    public function test_pedido_de_recuperacao_nao_envia_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();

        Notification::assertNothingSent();
    }

    public function test_senha_nao_pode_ser_redefinida_sem_login(): void
    {
        $user = User::factory()->create();
        $senhaAtual = $user->password;

        $this->post('/reset-password', [
            'token' => 'token',
            'email' => $user->email,
            'password' => 'nova-senha',
            'password_confirmation' => 'nova-senha',
        ])->assertNotFound();

        $this->assertSame($senhaAtual, $user->fresh()->password);
    }
}
