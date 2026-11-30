<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const TIPOS = [
        'CONFIRMACION',
        'RECORDATORIO_24H',
        'OFERTA_ESPERA',
        'RETOQUE',
        'RESTAURACION_CONTRASENA',
    ];

    public function up(): void
    {
        $tiposSql = implode(',', array_map(fn (string $t) => "'{$t}'", self::TIPOS));

        if (DB::getDriverName() === 'sqlite') {
            // SQLite no soporta ALTER COLUMN; se recrea la columna.
            Schema::table('correo_log', function (Blueprint $table): void {
                $table->dropColumn('tipo');
            });

            Schema::table('correo_log', function (Blueprint $table): void {
                $table->enum('tipo', self::TIPOS)->after('destinatario');
            });

            return;
        }

        DB::statement("ALTER TABLE correo_log MODIFY COLUMN tipo ENUM({$tiposSql}) NOT NULL");
    }

    public function down(): void
    {
        $tiposOriginales = "'CONFIRMACION','RECORDATORIO_24H','OFERTA_ESPERA','RETOQUE'";

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('correo_log', function (Blueprint $table): void {
                $table->dropColumn('tipo');
            });

            Schema::table('correo_log', function (Blueprint $table): void {
                $table->enum('tipo', ['CONFIRMACION', 'RECORDATORIO_24H', 'OFERTA_ESPERA', 'RETOQUE'])->after('destinatario');
            });

            return;
        }

        DB::statement("ALTER TABLE correo_log MODIFY COLUMN tipo ENUM({$tiposOriginales}) NOT NULL");
    }
};
