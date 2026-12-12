<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

class ConfiguracionSeeder extends Seeder
{
    /** Parámetros clave-valor del sistema. */
    public function run(): void
    {
        $valores = [
            'BUSINESS_NAME' => 'Lina Diosa Nails',
            'BUSINESS_LOGO_PATH' => '',
            'SLOT_GRANULARITY_MIN' => '15',
            'WAITLIST_OFFER_MINUTES' => '15',
            'WAITLIST_MIN_LEAD_MINUTES' => '30',
            'WAITLIST_ALLOW_REOFFER' => 'true',
            'CANCELLATION_LATE_THRESHOLD_HOURS' => '2',
            'RETOUCH_ALERT_HORIZON_DAYS' => '3',
            'BUSINESS_DAYS_PER_WEEK' => '7',
        ];

        foreach ($valores as $clave => $valor) {
            Configuracion::updateOrCreate(
                ['clave' => $clave],
                ['valor' => $valor]
            );
        }
    }
}
