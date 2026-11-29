<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('excepciones_calendario', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', ['CIERRE', 'APERTURA_EXTRA', 'HORARIO_ESPECIAL']);
            $table->date('fecha_desde');
            $table->date('fecha_hasta');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->string('motivo', 255)->nullable();
            $table->unsignedBigInteger('profesional_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['fecha_desde', 'fecha_hasta'], 'idx_excep_rango');

            $table->foreign('profesional_id', 'fk_excep_prof')
                ->references('id')->on('profesionales');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('excepciones_calendario');
    }
};
