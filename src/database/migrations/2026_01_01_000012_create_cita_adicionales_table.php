<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cita_adicionales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cita_id');
            $table->unsignedBigInteger('adicional_id');
            $table->unsignedInteger('precio_clp');
            $table->unsignedSmallInteger('duracion_min')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->unique(['cita_id', 'adicional_id'], 'uq_cita_adicional');

            $table->foreign('cita_id', 'fk_ca_cita')
                ->references('id')->on('citas');
            $table->foreign('adicional_id', 'fk_ca_adicional')
                ->references('id')->on('adicionales');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cita_adicionales');
    }
};
