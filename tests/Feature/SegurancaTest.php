<?php

namespace Tests\Feature;

use App\Models\Colaborador;
use App\Models\ColaboradorEvento;
use App\Models\Evento;
use App\Models\Noticia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SegurancaTest extends TestCase
{
    use RefreshDatabase;

    private const CPF = '529.982.247-25';

    private function evento(): Evento
    {
        return Evento::create([
            'titulo' => 'Evento', 'descricao' => 'Desc', 'imagem' => 'images/a.jpg', 'dataEvento' => '2030-01-01 10:00:00',
        ]);
    }

    private function colaborador(): Colaborador
    {
        return Colaborador::create([
            'CPF' => self::CPF, 'Nome' => 'Fulano Teste', 'Endereco' => 'Rua Secreta 1', 'Telefone' => '+55(31)99999-0000',
            'Nascimento' => '1990-01-01', 'Email' => 'fulano@example.com', 'Disponibilidade' => 'Sempre',
            'Religiao' => 'Teste', 'Afinidade' => 'Teste', 'Senha' => Hash::make('senha-de-teste'),
        ]);
    }

    private function dados(array $extra = []): array
    {
        return $extra + [
            'Nome' => 'Nome Novo', 'Endereco' => 'Rua 2', 'Telefone' => '+55(31)98888-0000', 'Nascimento' => '1990-01-01',
            'Email' => 'novo@example.com', 'Disponibilidade' => 'Sempre', 'Religiao' => 'Teste', 'Afinidade' => 'Teste',
        ];
    }

    // Autenticação

    public static function rotasAdministrativas(): array
    {
        $rotas = [];
        foreach (['noticias', 'eventos', 'colaboradores', 'doacoes', 'tipodoacoes', 'filhos', 'familias'] as $grupo) {
            $rotas["$grupo lista"] = ['get', "/$grupo/lista"];
            $rotas["$grupo cadastrar"] = ['get', "/$grupo/cadastrar"];
            $rotas["$grupo deletar"] = ['get', "/$grupo/deletar/1"];
            $rotas["$grupo gravar"] = ['post', "/$grupo"];
            $rotas["$grupo editar"] = ['post', "/$grupo/1"];
        }

        return $rotas + [
            'familias info' => ['get', '/familias/info/1'],
            'tipodoacoes incrementa' => ['post', '/tipodoacoes/incrementa/1'],
        ];
    }

    #[DataProvider('rotasAdministrativas')]
    public function test_rota_administrativa_exige_login(string $metodo, string $url): void
    {
        $this->$metodo($url)->assertRedirect('/login');
    }

    public function test_administrador_acessa_as_listas_protegidas(): void
    {
        $this->colaborador();
        $this->actingAs(User::factory()->create());

        $this->get('/colaboradores/lista')->assertOk()->assertSee('Fulano Teste');
        $this->get('/familias/lista')->assertOk();
        $this->get('/tipodoacoes/lista')->assertOk();
    }

    public function test_paginas_publicas_continuam_abertas(): void
    {
        $this->evento();

        foreach (['/', '/sobrenos', '/ajudar', '/precisamos', '/contato', '/login', '/registrar?cpf=1&idprojeto=1'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // Upload de imagens

    public static function arquivosProibidos(): array
    {
        $php = '<?php echo 1;';

        return [
            'php' => ['shell.php', $php],
            'php com extensao de imagem' => ['shell.jpg', $php],
            'imagem com extensao php' => ['shell.php', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')],
            'html' => ['pagina.html', '<html><script>alert(1)</script></html>'],
            'svg' => ['x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
        ];
    }

    // UploadedFile::fake() deduz o tipo pelo nome; aqui o conteúdo precisa ser conferido de verdade
    private function arquivo(string $nome, string $conteudo): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($caminho, $conteudo);

        return new UploadedFile($caminho, $nome, null, null, true);
    }

    #[DataProvider('arquivosProibidos')]
    public function test_upload_de_arquivo_proibido_e_recusado(string $nome, string $conteudo): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $evento = $this->evento();
        $noticia = Noticia::create(['titulo' => 'N', 'descricao' => 'D', 'imagem' => 'images/a.jpg']);
        $dados = ['titulo' => 'T', 'descricao' => 'D', 'dataEvento' => '2030-01-01T10:00'];

        foreach (['/noticias', "/noticias/{$noticia->id}", '/eventos', "/eventos/{$evento->id}"] as $url) {
            $this->post($url, $dados + ['imagem' => $this->arquivo($nome, $conteudo)])
                ->assertSessionHasErrors(['imagem' => 'Envie uma imagem válida nos formatos JPG, PNG ou WEBP.']);
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(1, Noticia::count());
        $this->assertSame(1, Evento::count());
    }

    public function test_imagem_valida_recebe_nome_aleatorio(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $dados = ['titulo' => 'T', 'descricao' => 'D', 'dataEvento' => '2030-01-01T10:00'];

        $this->post('/eventos', $dados + ['imagem' => UploadedFile::fake()->image('original.png')])->assertRedirect('/eventos/lista');
        $evento = Evento::firstOrFail();
        $this->get("/eventos/editar/{$evento->id}")->assertOk();
        $this->post("/eventos/{$evento->id}", $dados + ['imagem' => UploadedFile::fake()->image('original.jpg')])->assertRedirect('/eventos/lista');
        $this->assertMatchesRegularExpression('#^images/[A-Za-z0-9]{40}\.jpg$#', $evento->refresh()->imagem);
        Storage::disk('public')->assertExists($evento->imagem);

        $this->post('/noticias', $dados + ['imagem' => UploadedFile::fake()->image('original.webp')])->assertRedirect('/noticias/lista');
        $noticia = Noticia::firstOrFail();
        $this->assertMatchesRegularExpression('#^public/images/[A-Za-z0-9]{40}\.webp$#', $noticia->imagem);
        $arquivo = public_path('images/'.basename($noticia->imagem));
        $this->assertFileExists($arquivo);
        File::delete($arquivo);

        $this->post("/noticias/{$noticia->id}", $dados + ['imagem' => UploadedFile::fake()->image('original.png')])->assertRedirect('/noticias/lista');
        Storage::disk('public')->assertExists($noticia->refresh()->imagem);
    }

    // Comando createadm

    public function test_createadm_pede_os_dados_e_nao_mostra_a_senha(): void
    {
        $this->artisan('createadm')
            ->expectsQuestion('E-mail do administrador', 'admin@example.com')
            ->expectsQuestion('Senha do administrador (mínimo de 12 caracteres)', 'senha-longa-de-teste')
            ->doesntExpectOutputToContain('senha-longa-de-teste')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('senha-longa-de-teste', User::where('email', 'admin@example.com')->firstOrFail()->password));
    }

    public function test_createadm_recusa_senha_curta(): void
    {
        $this->artisan('createadm')
            ->expectsQuestion('E-mail do administrador', 'admin@example.com')
            ->expectsQuestion('Senha do administrador (mínimo de 12 caracteres)', 'curta')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    // Fluxo /registrar

    public function test_cpf_cadastrado_nao_mostra_dados_sem_senha(): void
    {
        $evento = $this->evento();
        $this->colaborador();

        $this->get('/registrar?'.http_build_query(['cpf' => self::CPF, 'idprojeto' => $evento->id]))
            ->assertOk()
            ->assertSee('name="Senha"', false)
            ->assertDontSee('Fulano Teste')
            ->assertDontSee('Rua Secreta 1')
            ->assertDontSee('fulano@example.com');
    }

    public function test_senha_errada_nao_mostra_dados_nem_libera_participacao(): void
    {
        $evento = $this->evento();
        $this->colaborador();

        $this->post('/registrar/verificar', ['CPF' => self::CPF, 'Senha' => 'errada', 'id' => $evento->id])
            ->assertRedirect('/')->assertSessionHas('danger', 'Senha inválida');
        $this->post('/registrar/participar', $this->dados(['CPF' => self::CPF, 'id' => $evento->id]))
            ->assertRedirect('/')->assertSessionHas('danger');

        $this->assertSame(0, ColaboradorEvento::count());
        $this->assertSame('Fulano Teste', Colaborador::first()->Nome);
    }

    public function test_senha_correta_mostra_dados_e_permite_participar(): void
    {
        $evento = $this->evento();
        $this->colaborador();
        $credenciais = ['CPF' => self::CPF, 'Senha' => 'senha-de-teste', 'id' => $evento->id];

        $this->post('/registrar/verificar', $credenciais)->assertOk()->assertSee('Rua Secreta 1');
        $this->post('/registrar/participar', $this->dados(['id' => $evento->id]))
            ->assertRedirect('/')->assertSessionHas('success');

        $this->assertSame(1, ColaboradorEvento::count());
        $this->assertSame('Nome Novo', Colaborador::first()->Nome);

        $this->post('/registrar/verificar', $credenciais)
            ->assertRedirect('/')->assertSessionHas('danger', 'Você já participa desse evento');
    }

    public function test_tentativas_de_senha_sao_limitadas(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post('/registrar/verificar', ['CPF' => self::CPF, 'Senha' => 'errada'])->assertRedirect('/');
        }

        $this->post('/registrar/verificar', ['CPF' => self::CPF, 'Senha' => 'errada'])->assertTooManyRequests();
    }

    public function test_novo_colaborador_consegue_se_registrar(): void
    {
        $evento = $this->evento();

        $this->get('/registrar?'.http_build_query(['cpf' => self::CPF, 'idprojeto' => $evento->id]))->assertOk()->assertSee('Cadastre-se');
        $this->post('/registrar/salvar', $this->dados(['CPF' => self::CPF, 'Senha' => 'senha-de-teste', 'id' => $evento->id]))
            ->assertRedirect('/')->assertSessionHas('success');

        $this->assertSame(1, ColaboradorEvento::count());
    }
}
