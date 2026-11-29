<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adicionales_servicio', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('adicional_id');
            $table->unsignedBigInteger('servicio_id');
            $table->unsignedInteger('precio_clp')->default(0);
            $table->unsignedSmallInteger('duracion_min')->default(0);
            $table->boolean('activo')->default(true);

            $table->unique(['adicional_id', 'servicio_id'], 'uq_adic_serv');

            $table->foreign('adicional_id', 'fk_ads_adicional')
                ->references('id')->on('adicionales');
            $table->foreign('servicio_id', 'fk_ads_servicio')
                ->references('id')->on('servicios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adicionales_servicio');
    }
};
