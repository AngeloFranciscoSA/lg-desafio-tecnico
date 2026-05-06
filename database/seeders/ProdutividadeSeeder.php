<?php

namespace Database\Seeders;

use App\Models\Produtividade;
use Illuminate\Database\Seeder;

class ProdutividadeSeeder extends Seeder
{
    public function run(): void
    {
        // 1 registro por linha por dia útil de janeiro/2026 (31 dias × 4 linhas = 124 registros)
        foreach (Produtividade::LINHAS as $linha) {
            for ($dia = 1; $dia <= 31; $dia++) {
                $data = sprintf('2026-01-%02d', $dia);
                $produzida = fake()->numberBetween(200, 1000);
                $defeitos = fake()->numberBetween(0, (int) ($produzida * 0.15));

                Produtividade::create([
                    'linha_produto' => $linha,
                    'data_producao' => $data,
                    'quantidade_produzida' => $produzida,
                    'quantidade_defeitos' => $defeitos,
                ]);
            }
        }
    }
}
