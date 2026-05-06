<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('produtividades', function (Blueprint $table) {
            $table->id();
            $table->enum('linha_produto', ['Geladeira', 'Máquina de Lavar', 'TV', 'Ar-Condicionado']);
            $table->date('data_producao');
            $table->unsignedInteger('quantidade_produzida');
            $table->unsignedInteger('quantidade_defeitos');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produtividades');
    }
};
