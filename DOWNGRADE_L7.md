# Reconstrução do Projeto em Laravel 7 — Contexto Completo

> Guia para recriar o **Dashboard de Eficiência de Produção — Planta A** do zero em Laravel 7, mantendo a paridade funcional com a versão atual em Laravel 13.

---

## Stack Alvo

| Camada | Versão |
|---|---|
| PHP | 7.4 ou 8.0 (L7 não suporta oficialmente 8.1+) |
| Laravel | 7.x |
| MySQL | 8 |
| Frontend | Blade + Tailwind via CDN |
| Testes | PHPUnit 8.5 / 9 (vem com L7) |

---

## Diferenças L13 → L7 (resumo)

| Item | L13 | L7 |
|---|---|---|
| Models | `app/Models/` | `app/` (raiz) |
| Factories | Classes `extends Factory` | Closures globais `$factory->define(...)` |
| Seeders | `database/seeders/` | `database/seeds/` |
| Migrations | Classe anônima `return new class extends Migration` | Classe nomeada `class CreateXTable extends Migration` |
| Frontend | Vite + `@vite` | Mix ou CDN; sem `@vite` |
| HTTP Kernel | Implícito (L11+) | `app/Http/Kernel.php` explícito |
| `bootstrap/app.php` | Novo formato (L11+) | Formato clássico |
| `config/*` | Algumas configs implícitas | Todos os arquivos publicados |
| Helper `fake()` | Disponível | **Não existe** — usar `factory()` ou `Faker\Factory::create()` |
| `withoutVite()` | Disponível em testes | Não existe |
| Test feature `RefreshDatabase` | OK | OK (igual) |
| `enum` em migration | OK | OK (igual) |
| Return types tipados | OK | OK em PHP 7.4+ |

---

## Passo 1 — Criar Projeto

```bash
composer create-project --prefer-dist laravel/laravel:^7.0 lg-desafio-l7
cd lg-desafio-l7
```

---

## Passo 2 — Banco de Dados

```bash
mysql -u root -p -e "CREATE DATABASE lg_desafio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

`.env`:

```env
APP_NAME="LG Dashboard"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lg_desafio
DB_USERNAME=root
DB_PASSWORD=sua_senha
```

```bash
php artisan key:generate
```

---

## Passo 3 — Migration

```bash
php artisan make:migration create_produtividades_table
```

`database/migrations/XXXX_XX_XX_XXXXXX_create_produtividades_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProdutividadesTable extends Migration
{
    public function up()
    {
        Schema::create('produtividades', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->enum('linha_produto', ['Geladeira', 'Máquina de Lavar', 'TV', 'Ar-Condicionado']);
            $table->date('data_producao');
            $table->unsignedInteger('quantidade_produzida');
            $table->unsignedInteger('quantidade_defeitos');
            $table->timestamps();

            $table->index('linha_produto');
            $table->index('data_producao');
        });
    }

    public function down()
    {
        Schema::dropIfExists('produtividades');
    }
}
```

> **Atenção:** L7 **não** aceita `return new class extends Migration {}`. Use classe nomeada.

---

## Passo 4 — Model

```bash
php artisan make:model Produtividade
```

`app/Produtividade.php`:

```php
<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Produtividade extends Model
{
    protected $fillable = [
        'linha_produto',
        'data_producao',
        'quantidade_produzida',
        'quantidade_defeitos',
    ];

    protected $casts = [
        'data_producao' => 'date',
    ];

    const LINHAS = [
        'Geladeira',
        'Máquina de Lavar',
        'TV',
        'Ar-Condicionado',
    ];
}
```

> **Atenção:** L7 cria models em `app/`, não em `app/Models/`. Namespace é `App\`.

---

## Passo 5 — Factory (estilo L7)

`database/factories/ProdutividadeFactory.php`:

```php
<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Produtividade;
use Faker\Generator as Faker;

$factory->define(Produtividade::class, function (Faker $faker) {
    $produzida = $faker->numberBetween(200, 1000);
    $defeitos = $faker->numberBetween(0, (int) ($produzida * 0.15));

    return [
        'linha_produto' => $faker->randomElement(Produtividade::LINHAS),
        'data_producao' => $faker->dateTimeBetween('2026-01-01', '2026-01-31')->format('Y-m-d'),
        'quantidade_produzida' => $produzida,
        'quantidade_defeitos' => $defeitos,
    ];
});
```

> **Atenção:** L7 usa **closure global** `$factory->define(...)`. **Não** crie classe `extends Factory`.

---

## Passo 6 — Seeder

```bash
php artisan make:seeder ProdutividadeSeeder
```

`database/seeds/ProdutividadeSeeder.php`:

```php
<?php

use App\Produtividade;
use Illuminate\Database\Seeder;

class ProdutividadeSeeder extends Seeder
{
    public function run()
    {
        $faker = \Faker\Factory::create();

        foreach (Produtividade::LINHAS as $linha) {
            for ($dia = 1; $dia <= 31; $dia++) {
                $produzida = $faker->numberBetween(200, 1000);
                $defeitos = $faker->numberBetween(0, (int) ($produzida * 0.15));

                Produtividade::create([
                    'linha_produto' => $linha,
                    'data_producao' => sprintf('2026-01-%02d', $dia),
                    'quantidade_produzida' => $produzida,
                    'quantidade_defeitos' => $defeitos,
                ]);
            }
        }
    }
}
```

`database/seeds/DatabaseSeeder.php`:

```php
<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(ProdutividadeSeeder::class);
    }
}
```

> **Atenção:** Pasta é `database/seeds/` em L7, não `database/seeders/`.

```bash
composer dump-autoload
php artisan migrate --seed
```

---

## Passo 7 — Controller

```bash
php artisan make:controller DashboardController
```

`app/Http/Controllers/DashboardController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Produtividade;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $linhaParam = $request->query('linha');
        $linhaSelecionada = ($linhaParam && in_array($linhaParam, Produtividade::LINHAS, true))
            ? $linhaParam
            : null;

        $query = Produtividade::query()
            ->selectRaw('
                linha_produto,
                SUM(quantidade_produzida) as total_produzida,
                SUM(quantidade_defeitos) as total_defeitos,
                ROUND((SUM(quantidade_produzida) - SUM(quantidade_defeitos)) * 1.0 / NULLIF(SUM(quantidade_produzida), 0) * 100, 2) as eficiencia
            ')
            ->groupBy('linha_produto')
            ->orderBy('linha_produto');

        if ($linhaSelecionada) {
            $query->where('linha_produto', $linhaSelecionada);
        }

        $dados = $query->get();

        $resumo = Produtividade::query()
            ->selectRaw('
                SUM(quantidade_produzida) as total_produzida,
                SUM(quantidade_defeitos) as total_defeitos,
                ROUND((SUM(quantidade_produzida) - SUM(quantidade_defeitos)) * 1.0 / NULLIF(SUM(quantidade_produzida), 0) * 100, 2) as eficiencia
            ')
            ->first();

        return view('dashboard', [
            'dados' => $dados,
            'linhas' => Produtividade::LINHAS,
            'linhaSelecionada' => $linhaSelecionada,
            'resumo' => $resumo,
        ]);
    }
}
```

---

## Passo 8 — Rota

`routes/web.php`:

```php
<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
```

---

## Passo 9 — View

`resources/views/dashboard.blade.php`:

```blade
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Eficiência — Planta A | LG Electronics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body    { font-family: 'Plus Jakarta Sans', sans-serif; }
        .f-mono { font-family: 'IBM Plex Mono', monospace; }
    </style>
</head>
<body class="bg-[#f4f5f7] min-h-screen text-gray-900 antialiased">

    {{-- HEADER --}}
    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <span class="text-[#a50034] font-bold text-lg tracking-tight flex-shrink-0">LG Electronics</span>
                <span class="hidden sm:block w-px h-5 bg-gray-200"></span>
                <span class="hidden sm:block text-sm text-gray-500 font-medium truncate">
                    Dashboard de Eficiência de Produção — Planta A
                </span>
            </div>
            <span class="flex-shrink-0 text-[11px] font-bold text-gray-500 bg-gray-100 border border-gray-200 rounded-full px-3 py-1 uppercase tracking-widest">
                Jan 2026
            </span>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">

        {{-- SUMMARY CARDS --}}
        @php
            $ef       = $resumo->eficiencia ?? 0;
            $efColor  = $ef >= 95 ? 'text-green-600'  : ($ef >= 85 ? 'text-amber-600'  : 'text-red-600');
            $efLabel  = $ef >= 95 ? 'Excelente'        : ($ef >= 85 ? 'Dentro da meta'  : 'Abaixo da meta');
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Produzido</span>
                </div>
                <p class="f-mono text-[2rem] font-medium text-gray-900 leading-none">
                    {{ number_format($resumo->total_produzida ?? 0, 0, ',', '.') }}
                </p>
                <p class="text-xs text-gray-400 mt-2">unidades · jan/2026</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Defeitos</span>
                </div>
                <p class="f-mono text-[2rem] font-medium text-gray-900 leading-none">
                    {{ number_format($resumo->total_defeitos ?? 0, 0, ',', '.') }}
                </p>
                <p class="text-xs text-gray-400 mt-2">unidades com não-conformidade</p>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center gap-2 mb-3">
                    <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Eficiência Geral</span>
                </div>
                <p class="f-mono text-[2rem] font-medium leading-none {{ $efColor }}">
                    {{ number_format($ef, 2, ',', '.') }}%
                </p>
                <p class="text-xs text-gray-400 mt-2">{{ $efLabel }}</p>
            </div>
        </div>

        {{-- FILTER BAR --}}
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider mr-1">Linha:</span>

            <a href="{{ route('dashboard') }}"
               class="px-3 py-1.5 rounded text-sm font-semibold transition-colors duration-150
                      {{ !$linhaSelecionada
                          ? 'bg-[#a50034] text-white'
                          : 'border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-700' }}">
                Todas
            </a>

            @foreach ($linhas as $linha)
                <a href="{{ route('dashboard', ['linha' => $linha]) }}"
                   class="px-3 py-1.5 rounded text-sm font-semibold transition-colors duration-150
                          {{ $linhaSelecionada === $linha
                              ? 'bg-[#a50034] text-white'
                              : 'border border-gray-300 text-gray-500 hover:bg-gray-100 hover:text-gray-700' }}">
                    {{ $linha }}
                </a>
            @endforeach
        </div>

        {{-- TABLE --}}
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">

            <div class="px-6 py-3 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Eficiência por Linha de Produção
                    @if ($linhaSelecionada)
                        <span class="text-gray-300 mx-1">·</span>
                        <span class="text-gray-600 normal-case tracking-normal">{{ $linhaSelecionada }}</span>
                    @endif
                </h2>
                <span class="text-[11px] text-gray-400 f-mono">{{ $dados->count() }} {{ $dados->count() === 1 ? 'linha' : 'linhas' }}</span>
            </div>

            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200">
                        <th class="px-6 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Linha de Produto</th>
                        <th class="px-6 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Qtd. Produzida</th>
                        <th class="px-6 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Qtd. Defeitos</th>
                        <th class="px-6 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Eficiência</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dados as $i => $item)
                        @php
                            $leftBorders = [
                                'Geladeira'        => 'border-l-blue-400',
                                'Máquina de Lavar' => 'border-l-cyan-500',
                                'TV'               => 'border-l-violet-500',
                                'Ar-Condicionado'  => 'border-l-emerald-500',
                            ];
                            $lb = $leftBorders[$item->linha_produto] ?? 'border-l-gray-300';

                            $ief      = $item->eficiencia;
                            $iefColor = $ief >= 95 ? 'text-green-600'  : ($ief >= 85 ? 'text-amber-600'  : 'text-red-600');
                            $iefBar   = $ief >= 95 ? 'bg-green-500'    : ($ief >= 85 ? 'bg-amber-500'    : 'bg-red-500');
                            $stripe   = $i % 2 !== 0 ? 'bg-gray-50/60' : 'bg-white';
                        @endphp
                        <tr class="{{ $stripe }} border-b border-gray-100 hover:bg-gray-50 transition-colors duration-100">
                            <td class="px-6 py-4 border-l-4 {{ $lb }}">
                                <span class="text-sm font-semibold text-gray-800">{{ $item->linha_produto }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="f-mono text-sm text-gray-700">
                                    {{ number_format($item->total_produzida, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="f-mono text-sm text-gray-500">
                                    {{ number_format($item->total_defeitos, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="f-mono text-sm font-semibold {{ $iefColor }}">
                                    {{ number_format($ief, 2, ',', '.') }}%
                                </span>
                                <div class="mt-1.5 h-1 w-28 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $iefBar }}" style="width: {{ min($ief, 100) }}%"></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center text-sm text-gray-400">
                                Nenhum dado encontrado para o filtro selecionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </main>

    <footer class="border-t border-gray-200 bg-gray-100 mt-8 py-4">
        <p class="text-center text-[11px] text-gray-400 tracking-wide">
            Período: Janeiro 2026 &nbsp;·&nbsp; Planta A &nbsp;·&nbsp; LG Electronics
        </p>
    </footer>

</body>
</html>
```

---

## Passo 10 — Testes

```bash
php artisan make:test DashboardTest
php artisan make:test ProdutividadeTest --unit
```

`tests/Feature/DashboardTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Produtividade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_ok()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('dashboard');
    }

    public function test_dashboard_passes_required_variables_to_view()
    {
        $response = $this->get('/');

        $response->assertViewHasAll(['dados', 'linhas', 'linhaSelecionada', 'resumo']);
    }

    public function test_dashboard_shows_all_lines_when_no_filter()
    {
        factory(Produtividade::class)->create(['linha_produto' => 'Geladeira']);
        factory(Produtividade::class)->create(['linha_produto' => 'TV']);

        $response = $this->get('/');

        $dados = $response->viewData('dados');
        $this->assertCount(2, $dados);
        $this->assertNull($response->viewData('linhaSelecionada'));
    }

    public function test_dashboard_filters_by_linha()
    {
        factory(Produtividade::class)->create(['linha_produto' => 'Geladeira', 'quantidade_produzida' => 500, 'quantidade_defeitos' => 10]);
        factory(Produtividade::class)->create(['linha_produto' => 'TV', 'quantidade_produzida' => 300, 'quantidade_defeitos' => 5]);

        $response = $this->get('/?linha=TV');

        $dados = $response->viewData('dados');
        $this->assertCount(1, $dados);
        $this->assertEquals('TV', $dados->first()->linha_produto);
        $this->assertEquals('TV', $response->viewData('linhaSelecionada'));
    }

    public function test_dashboard_ignores_invalid_linha_filter()
    {
        factory(Produtividade::class)->create(['linha_produto' => 'Geladeira']);
        factory(Produtividade::class)->create(['linha_produto' => 'TV']);

        $response = $this->get('/?linha=LinhaInvalida');

        $response->assertStatus(200);
        $dados = $response->viewData('dados');
        $this->assertCount(2, $dados);
        $this->assertNull($response->viewData('linhaSelecionada'));
    }

    public function test_dashboard_calculates_efficiency_correctly()
    {
        factory(Produtividade::class)->create([
            'linha_produto'        => 'TV',
            'data_producao'        => '2026-01-01',
            'quantidade_produzida' => 1000,
            'quantidade_defeitos'  => 100,
        ]);

        $response = $this->get('/?linha=TV');

        $dados = $response->viewData('dados');
        $this->assertCount(1, $dados);
        $this->assertEquals(90.00, $dados->first()->eficiencia);
    }

    public function test_dashboard_aggregates_multiple_records_per_linha()
    {
        factory(Produtividade::class)->create([
            'linha_produto'        => 'Geladeira',
            'quantidade_produzida' => 600,
            'quantidade_defeitos'  => 0,
        ]);
        factory(Produtividade::class)->create([
            'linha_produto'        => 'Geladeira',
            'quantidade_produzida' => 400,
            'quantidade_defeitos'  => 0,
        ]);

        $response = $this->get('/?linha=Geladeira');

        $dados = $response->viewData('dados');
        $this->assertEquals(1000, $dados->first()->total_produzida);
        $this->assertEquals(100.00, $dados->first()->eficiencia);
    }

    public function test_resumo_always_reflects_global_totals_regardless_of_filter()
    {
        factory(Produtividade::class)->create(['linha_produto' => 'Geladeira', 'quantidade_produzida' => 800, 'quantidade_defeitos' => 0]);
        factory(Produtividade::class)->create(['linha_produto' => 'TV', 'quantidade_produzida' => 200, 'quantidade_defeitos' => 0]);

        $response = $this->get('/?linha=TV');

        $resumo = $response->viewData('resumo');
        $this->assertEquals(1000, $resumo->total_produzida);
    }

    public function test_dashboard_shows_all_four_linhas_in_filter_list()
    {
        $response = $this->get('/');

        $linhas = $response->viewData('linhas');
        $this->assertContains('Geladeira', $linhas);
        $this->assertContains('Máquina de Lavar', $linhas);
        $this->assertContains('TV', $linhas);
        $this->assertContains('Ar-Condicionado', $linhas);
    }

    public function test_dashboard_returns_empty_dados_when_no_records()
    {
        $response = $this->get('/');

        $dados = $response->viewData('dados');
        $this->assertCount(0, $dados);
    }
}
```

> **Atenção:** L7 usa `factory(Produtividade::class)->create([...])`, **não** `Produtividade::factory()->create([...])`. Removido `withoutVite()`.

`tests/Unit/ProdutividadeTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Produtividade;
use PHPUnit\Framework\TestCase;

class ProdutividadeTest extends TestCase
{
    public function test_linhas_constant_has_four_entries()
    {
        $this->assertCount(4, Produtividade::LINHAS);
    }

    public function test_linhas_constant_contains_expected_values()
    {
        $this->assertContains('Geladeira', Produtividade::LINHAS);
        $this->assertContains('Máquina de Lavar', Produtividade::LINHAS);
        $this->assertContains('TV', Produtividade::LINHAS);
        $this->assertContains('Ar-Condicionado', Produtividade::LINHAS);
    }

    public function test_model_fillable_includes_all_production_fields()
    {
        $model = new Produtividade();
        $fillable = $model->getFillable();

        $this->assertContains('linha_produto', $fillable);
        $this->assertContains('data_producao', $fillable);
        $this->assertContains('quantidade_produzida', $fillable);
        $this->assertContains('quantidade_defeitos', $fillable);
    }

    public function test_data_producao_is_cast_to_date()
    {
        $casts = (new Produtividade())->getCasts();

        $this->assertArrayHasKey('data_producao', $casts);
        $this->assertEquals('date', $casts['data_producao']);
    }
}
```

`phpunit.xml` — confirmar bloco para banco em memória:

```xml
<php>
    <server name="APP_ENV" value="testing"/>
    <server name="DB_CONNECTION" value="sqlite"/>
    <server name="DB_DATABASE" value=":memory:"/>
    ...
</php>
```

> Banco em memória SQLite para testes. Migration com `enum` funciona em SQLite (vira TEXT). Se der problema, troque `enum` por `string` na migration.

Rodar:

```bash
php artisan test
# ou
vendor/bin/phpunit
```

---

## Passo 11 — Rodar Aplicação

```bash
php artisan serve
# http://localhost:8000
```

---

## Passo 12 — README do Novo Projeto

```markdown
# Dashboard de Eficiência de Produção — Planta A | LG Electronics

Dashboard Laravel 7 para visualização da eficiência de produção da Planta A
durante janeiro/2026, com filtro por linha de produto.

## Tecnologias
- PHP 7.4+
- Laravel 7
- MySQL 8
- Tailwind CSS (CDN)

## Como rodar

```bash
git clone <url>
cd lg-desafio-l7

composer install
cp .env.example .env
php artisan key:generate

# Criar DB
mysql -u root -p -e "CREATE DATABASE lg_desafio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Ajustar credenciais no .env

php artisan migrate --seed
php artisan serve
# http://localhost:8000
```

## Tabela `produtividades`

| Coluna | Tipo |
|---|---|
| id | BIGINT UNSIGNED, PK |
| linha_produto | ENUM('Geladeira','Máquina de Lavar','TV','Ar-Condicionado') |
| data_producao | DATE |
| quantidade_produzida | INT UNSIGNED |
| quantidade_defeitos | INT UNSIGNED |
| created_at, updated_at | TIMESTAMP |

## INSERT de exemplo

```sql
INSERT INTO produtividades (linha_produto, data_producao, quantidade_produzida, quantidade_defeitos, created_at, updated_at) VALUES
('Geladeira',        '2026-01-01', 850,  42, NOW(), NOW()),
('Geladeira',        '2026-01-02', 920,  18, NOW(), NOW()),
('Máquina de Lavar', '2026-01-01', 610,  30, NOW(), NOW()),
('Máquina de Lavar', '2026-01-02', 540,  55, NOW(), NOW()),
('TV',               '2026-01-01', 990,  10, NOW(), NOW()),
('TV',               '2026-01-02', 875,  38, NOW(), NOW()),
('Ar-Condicionado',  '2026-01-01', 430,  60, NOW(), NOW()),
('Ar-Condicionado',  '2026-01-02', 510,  25, NOW(), NOW());
```

## Cálculo de eficiência

```
eficiência (%) = (produzida - defeitos) / produzida × 100
```

## Testes

```bash
php artisan test
```
```

---

## Pegadinhas Frequentes (L7)

1. **`factory(Model::class)`** em vez de `Model::factory()`
2. **`database/seeds/`** em vez de `database/seeders/`
3. **Models em `app/`**, namespace `App\`, não `App\Models\`
4. **Migration sem classe anônima** — usar classe nomeada
5. **`fake()` helper não existe** — usar `Faker\Factory::create()`
6. **`@vite` não existe** — usar Mix, CDN ou `<script>` direto
7. **PHP 8.1+** funciona mas não é oficialmente suportado (cuidado com warnings de depreciação)
8. **`composer dump-autoload`** após criar factory/seeder novos
9. **`php artisan db:seed --class=ProdutividadeSeeder`** se quiser rodar só um
10. **SQLite em testes** — `enum` vira TEXT; ok para os asserts atuais

---

## Checklist Final

- [ ] `composer create-project laravel/laravel:^7.0`
- [ ] `.env` com MySQL configurado
- [ ] Migration criada (classe nomeada)
- [ ] Model `App\Produtividade` com `LINHAS` const
- [ ] Factory closure-style
- [ ] Seeder em `database/seeds/`
- [ ] `composer dump-autoload`
- [ ] `php artisan migrate --seed` roda sem erro
- [ ] Controller `DashboardController@index`
- [ ] Rota `/` apontando para o controller
- [ ] View `dashboard.blade.php` com Tailwind CDN
- [ ] Testes feature + unit migrados (sintaxe `factory()`)
- [ ] `php artisan test` verde
- [ ] README atualizado
- [ ] `php artisan serve` exibe dashboard funcional
