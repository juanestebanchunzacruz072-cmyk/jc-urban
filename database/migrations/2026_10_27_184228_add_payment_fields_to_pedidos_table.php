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
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('metodo_pago', 50)->default('tarjeta')->after('id_estado');
            $table->string('referencia_pago', 100)->nullable()->after('metodo_pago');
            $table->string('banco', 100)->nullable()->after('referencia_pago');
            $table->string('ultimos_digitos', 4)->nullable()->after('banco');
            $table->unsignedSmallInteger('cuotas')->nullable()->after('ultimos_digitos');
            $table->text('detalles_pago')->nullable()->after('cuotas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn([
                'metodo_pago',
                'referencia_pago',
                'banco',
                'ultimos_digitos',
                'cuotas',
                'detalles_pago',
            ]);
        });
    }
};
