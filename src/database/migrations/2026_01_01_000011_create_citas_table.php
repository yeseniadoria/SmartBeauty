<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('profesional_id');
            $table->unsignedBigInteger('servicio_id');
            $table->unsignedBigInteger('puesto_id')->nullable();
            $table->unsignedInteger('precio_total_clp')->default(0);
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->enum('estado', [
                'PENDIENTE_CONFIRMACION',
                'CONFIRMADA',
                'EN_ATENCION',
                'FINALIZADA',
                'CANCELADA_A_TIEMPO',
                'CANCELACION_TARDIA',
                'NO_SHOW',
            ])->default('PENDIENTE_CONFIRMACION');
            $table->string('motivo_cancel', 255)->nullable();
            $table->dateTime('cancelada_en')->nullable();
            $table->timestamps();

            $table->unique(['profesional_id', 'fecha_inicio'], 'uq_agenda_prof');
            $table->index(['fecha_inicio', 'fecha_fin'], 'idx_citas_bloque');

            $table->foreign('cliente_id', 'fk_cita_cliente')
                ->references('id')->on('clientes');
            $table->foreign('profesional_id', 'fk_cita_prof')
                ->references('id')->on('profesionales');
            $table->foreign('servicio_id', 'fk_cita_servicio')
                ->references('id')->on('servicios');
            $table->foreign('puesto_id', 'fk_cita_puesto')
                ->references('id')->on('puestos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citas');
    }
};
