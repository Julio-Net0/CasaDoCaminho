# Casa do Caminho

Site e painel administrativo do Centro Espírita Casa do Caminho, de Três Pontas (MG). O site apresenta a casa e divulga notícias e eventos. O painel organiza voluntários, famílias atendidas e doações.

## Funcionalidades

**Site público**

- Página inicial com notícias e eventos
- Páginas institucionais e de contato
- Cadastro de voluntários e inscrição em eventos

**Painel administrativo** (exige login)

- Notícias e eventos, com envio de imagens JPG, PNG ou WebP
- Colaboradores
- Famílias atendidas e seus filhos
- Estoque de produtos para doação
- Registro de doações, que desconta a quantidade do estoque e recusa a saída quando não há itens suficientes

## Tecnologias

- PHP 8.2+ e Laravel 12
- MySQL
- Blade, Bootstrap 5, Tailwind CSS e Alpine.js
- Vite

## Como rodar

Você precisa de PHP 8.2 ou superior, Composer, Node.js e MySQL.

1. Clone o repositório e instale as dependências:

   ```bash
   git clone https://github.com/Julio-Net0/CasaDoCaminho.git
   cd CasaDoCaminho
   composer install
   npm install
   ```

2. Crie o arquivo de configuração e a chave da aplicação:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Crie um banco no MySQL e preencha `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no `.env`.

4. Crie as tabelas, com os dados de estado civil e escolaridade, e o link para as imagens enviadas:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. Crie o usuário administrador. O comando pede e-mail e uma senha de pelo menos 12 caracteres:

   ```bash
   php artisan createadm
   ```

6. Gere os arquivos do front-end e inicie o servidor:

   ```bash
   npm run build
   php artisan serve
   ```

O site abre em <http://127.0.0.1:8000> e o login do painel fica em `/login`. Durante o desenvolvimento, use `npm run dev` em outro terminal no lugar de `npm run build`.

## Testes

Os testes apagam e recriam as tabelas do banco configurado. Crie um banco só para eles e nunca use o que tem dados reais.

No Linux ou macOS:

```bash
DB_DATABASE=casadocaminho_testes php artisan test
```

No PowerShell:

```powershell
$env:DB_DATABASE = "casadocaminho_testes"
php artisan test
Remove-Item Env:DB_DATABASE
```

## Estrutura

| Caminho | Conteúdo |
|---|---|
| `app/Http/Controllers` | Regras do site e do painel |
| `app/Models` | Modelos do banco de dados |
| `app/Console/Commands` | Comando `createadm` |
| `database` | Migrações e dados iniciais |
| `resources/views/site` | Páginas do site e do painel |
| `routes/web.php` | Rotas |
