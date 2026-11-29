<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('descripcion', 255)->nullable();
            $table->unsignedInteger('precio_clp');
            $table->unsignedSmallInteger('duracion_min');
            $table->enum('tipo_tecnica', ['ESMALTADO', 'ACRILICO', 'OTRO'])->default('OTRO');
            $table->unsignedSmallInteger('ciclo_retoque_dias')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};
