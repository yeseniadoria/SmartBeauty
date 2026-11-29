<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registro_incidentes', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', [
                'CANCELACION_TARDIA',
                'FALLA_CORREO',
                'INASISTENCIA',
                'COLISION_AGENDA',
                'OFERTA_EXPIRADA',
                'OTRO',
            ]);
            $table->enum('severidad', ['Baja', 'Media', 'Alta']);
            $table->string('descripcion', 500);
            $table->string('entidad_ref_tipo', 40)->nullable();
            $table->unsignedBigInteger('entidad_ref_id')->nullable();
            $table->string('accion_contingencia', 500);
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->timestamp('created_at');

            $table->foreign('usuario_id', 'fk_incidente_usuario')
                ->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registro_incidentes');
    }
};
