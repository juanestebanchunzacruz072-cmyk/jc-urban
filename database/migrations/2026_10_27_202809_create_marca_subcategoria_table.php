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
        Schema::create('marca_subcategoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_marca')->constrained('marcas')->cascadeOnDelete();
            $table->foreignId('id_subcategoria')->constrained('subcategorias')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['id_marca', 'id_subcategoria']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marca_subcategoria');
    }
};
