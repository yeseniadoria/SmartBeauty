<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lista_espera', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('servicio_id');
            $table->date('fecha_objetivo');
            $table->enum('estado', ['EN_COLA', 'OFERTADO', 'EXPIRADO', 'CONFIRMADO', 'RETIRADO'])
                ->default('EN_COLA');
            $table->dateTime('oferta_expira_en')->nullable();
            $table->unsignedInteger('orden');
            $table->timestamps();

            $table->index(['fecha_objetivo', 'servicio_id', 'estado', 'orden'], 'idx_espera_cola');

            $table->foreign('cliente_id', 'fk_espera_cliente')
                ->references('id')->on('clientes');
            $table->foreign('servicio_id', 'fk_espera_servicio')
                ->references('id')->on('servicios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lista_espera');
    }
};
