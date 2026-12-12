<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfiguracionRequest;
use App\Models\Configuracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Gestión de los parámetros configurables del sistema (tabla `configuraciones`).
 * Permite ajustar la identidad del negocio (nombre y logo) y los parámetros
 * operativos: granularidad de agenda, tiempos de lista de espera, umbral de
 * cancelación tardía y horizonte de alertas de retoque.
 */
class ConfiguracionController extends Controller
{
    /**
     * Definición de los parámetros editables: clave, etiqueta, tipo,
     * valor por defecto, unidad y descripción de ayuda.
     *
     * @return array<int, array{clave:string,etiqueta:string,tipo:string,default:string,unidad:string,ayuda:string}>
     */
    private function parametros(): array
    {
        return [
            [
                'clave'   => 'SLOT_GRANULARITY_MIN',
                'etiqueta' => 'Granularidad de slots',
                'tipo'    => 'integer',
                'default' => '15',
                'unidad'  => 'min',
                'ayuda'   => 'Intervalo mínimo para dividir la agenda en bloques disponibles.',
            ],
            [
                'clave'   => 'WAITLIST_OFFER_MINUTES',
                'etiqueta' => 'Vigencia de la oferta',
                'tipo'    => 'integer',
                'default' => '15',
                'unidad'  => 'min',
                'ayuda'   => 'Tiempo que tiene una clienta para aceptar un cupo liberado.',
            ],
            [
                'clave'   => 'WAITLIST_MIN_LEAD_MINUTES',
                'etiqueta' => 'Antelación mínima de oferta',
                'tipo'    => 'integer',
                'default' => '30',
                'unidad'  => 'min',
                'ayuda'   => 'Un cupo solo se oferta si su inicio dista al menos esto de la hora actual.',
            ],
            [
                'clave'   => 'WAITLIST_ALLOW_REOFFER',
                'etiqueta' => 'Reoferta automática',
                'tipo'    => 'boolean',
                'default' => 'true',
                'unidad'  => '',
                'ayuda'   => 'Si se agota la cola y nadie aceptó, volver a ofertar al primero de la cola.',
            ],
            [
                'clave'   => 'CANCELLATION_LATE_THRESHOLD_HOURS',
                'etiqueta' => 'Umbral de cancelación tardía',
                'tipo'    => 'integer',
                'default' => '2',
                'unidad'  => 'h',
                'ayuda'   => 'Cancelaciones con menos de esta antelación se clasifican como tardías.',
            ],
            [
                'clave'   => 'RETOUCH_ALERT_HORIZON_DAYS',
                'etiqueta' => 'Horizonte de alerta de retoques',
                'tipo'    => 'integer',
                'default' => '3',
                'unidad'  => 'días',
                'ayuda'   => 'Días hábiles de anticipación para enviar un correo a clientas próximas a su retoque.',
            ],
            [
                'clave'   => 'BUSINESS_DAYS_PER_WEEK',
                'etiqueta' => 'Días de atención por semana',
                'tipo'    => 'integer',
                'default' => '7',
                'unidad'  => 'días',
                'ayuda'   => 'Días que opera el salón por semana (1–7); con 7 el horizonte de retoque no excluye fines de semana.',
            ],
        ];
    }

    public function index(): View
    {
        $parametros = collect($this->parametros())
            ->map(function (array $p): array {
                $p['valor'] = (string) Configuracion::obtener($p['clave'], $p['default']);

                return $p;
            })
            ->all();

        return view('admin.configuraciones.index', [
            'parametros' => $parametros,
            'nombreNegocio' => Configuracion::nombreNegocio(),
        ]);
    }

    public function update(ConfiguracionRequest $request): RedirectResponse
    {
        Configuracion::updateOrCreate(
            ['clave' => 'BUSINESS_NAME'],
            ['valor' => trim((string) $request->input('BUSINESS_NAME')), 'updated_at' => now()],
        );

        if ($request->hasFile('BUSINESS_LOGO')) {
            $this->guardarLogo($request->file('BUSINESS_LOGO'));
        }

        foreach ($this->parametros() as $parametro) {
            $clave = $parametro['clave'];
            $valor = $request->input($clave);

            Configuracion::updateOrCreate(
                ['clave' => $clave],
                ['valor' => $valor, 'updated_at' => now()],
            );
        }

        return redirect()
            ->route('admin.configuraciones.index')
            ->with('status', 'Configuración del sistema actualizada correctamente.');
    }

    /** Almacena el logo en el disco público y elimina el anterior para no acumular archivos. */
    private function guardarLogo(UploadedFile $archivo): void
    {
        $anterior = Configuracion::obtener('BUSINESS_LOGO_PATH');

        $ruta = $archivo->store('branding', 'public');

        Configuracion::updateOrCreate(
            ['clave' => 'BUSINESS_LOGO_PATH'],
            ['valor' => $ruta, 'updated_at' => now()],
        );

        if ($anterior && $anterior !== $ruta) {
            Storage::disk('public')->delete($anterior);
        }
    }
}
