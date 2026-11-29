<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profesionales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id')->unique();
            $table->string('especialidad', 120)->nullable();
            $table->char('color_agenda', 7)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->foreign('usuario_id', 'fk_prof_usuario')
                ->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profesionales');
    }
};
