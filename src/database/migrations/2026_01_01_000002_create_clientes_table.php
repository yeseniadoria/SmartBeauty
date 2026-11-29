<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id')->unique();
            $table->binary('telefono_cifrado')->nullable();
            $table->char('telefono_hash', 64)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->foreign('usuario_id', 'fk_clientes_usuario')
                ->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
