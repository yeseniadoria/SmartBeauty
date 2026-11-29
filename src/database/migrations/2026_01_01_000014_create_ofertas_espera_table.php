<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ofertas_espera', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lista_espera_id');
            $table->unsignedBigInteger('cita_liberada_id')->nullable();
            $table->char('uuid_firma', 36)->unique();
            $table->unsignedInteger('precio_ofertado_clp');
            $table->enum('estado', ['ENVIADA', 'ACEPTADA', 'RECHAZADA', 'EXPIRADA'])->default('ENVIADA');
            $table->dateTime('expira_en');
            $table->dateTime('resuelta_en')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('lista_espera_id', 'fk_oferta_espera')
                ->references('id')->on('lista_espera');
            $table->foreign('cita_liberada_id', 'fk_oferta_cita')
                ->references('id')->on('citas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ofertas_espera');
    }
};
