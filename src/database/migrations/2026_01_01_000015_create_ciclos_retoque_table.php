<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ciclos_retoque', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('cita_id');
            $table->unsignedBigInteger('servicio_id');
            $table->date('fecha_estimada');
            $table->enum('estado', ['PENDIENTE_RECORDATORIO', 'RECORDADO', 'ATENDIDO', 'DESCARTADO'])
                ->default('PENDIENTE_RECORDATORIO');
            $table->timestamps();

            $table->unique('cita_id', 'uq_ciclo_cita');
            $table->index(['estado', 'fecha_estimada'], 'idx_ciclo_alerta');

            $table->foreign('cliente_id', 'fk_ciclo_cliente')
                ->references('id')->on('clientes');
            $table->foreign('cita_id', 'fk_ciclo_cita')
                ->references('id')->on('citas');
            $table->foreign('servicio_id', 'fk_ciclo_servicio')
                ->references('id')->on('servicios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ciclos_retoque');
    }
};
