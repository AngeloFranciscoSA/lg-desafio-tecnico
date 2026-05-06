<?php

namespace Database\Factories;

use App\Models\Produtividade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produtividade>
 */
class ProdutividadeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $produzida = $this->faker->numberBetween(200, 1000);
        $defeitos = $this->faker->numberBetween(0, (int) ($produzida * 0.15));

        return [
            'linha_produto' => $this->faker->randomElement(Produtividade::LINHAS),
            'data_producao' => $this->faker->dateTimeBetween('2026-01-01', '2026-01-31')->format('Y-m-d'),
            'quantidade_produzida' => $produzida,
            'quantidade_defeitos' => $defeitos,
        ];
    }
}
