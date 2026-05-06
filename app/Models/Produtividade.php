<?php

namespace App\Models;

use Database\Factories\ProdutividadeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produtividade extends Model
{
    /** @use HasFactory<ProdutividadeFactory> */
    use HasFactory;

    protected $fillable = [
        'linha_produto',
        'data_producao',
        'quantidade_produzida',
        'quantidade_defeitos',
    ];

    protected $casts = [
        'data_producao' => 'date',
    ];

    public const LINHAS = [
        'Geladeira',
        'Máquina de Lavar',
        'TV',
        'Ar-Condicionado',
    ];
}
