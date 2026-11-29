<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correo_log', function (Blueprint $table) {
            $table->id();
            $table->char('uuid_firma', 36);
            $table->enum('tipo', ['CONFIRMACION', 'RECORDATORIO_24H', 'OFERTA_ESPERA', 'RETOQUE']);
            $table->string('destinatario', 150);
            $table->string('origen_tipo', 40)->nullable();
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->enum('estado', ['PENDIENTE', 'ENVIADO', 'FALLIDO', 'REINTENTANDO'])->default('PENDIENTE');
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->string('error_msg', 255)->nullable();
            $table->dateTime('enviado_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correo_log');
    }
};
