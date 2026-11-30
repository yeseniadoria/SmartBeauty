<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->unsignedBigInteger('puesto_id')->nullable()->after('usuario_id');

            $table->foreign('puesto_id', 'fk_prof_puesto')
                ->references('id')->on('puestos');

            $table->unique('puesto_id', 'uq_prof_puesto');
        });
    }

    public function down(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->dropUnique('uq_prof_puesto');
            $table->dropForeign('fk_prof_puesto');
            $table->dropColumn('puesto_id');
        });
    }
};
