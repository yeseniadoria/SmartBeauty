<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CitaNoCancelableException;
use App\Exceptions\TransicionCitaInvalidaException;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Profesional;
use App\Services\AtencionService;
use App\Services\CancelacionService;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Agenda del negocio — todas las citas, con filtros y acciones de supervisión (RF-03/RF-04).
 */
class AgendaAdminController extends Controller
{
    /** Estados visibles de la cita, usados también como filtro de la vista. */
    public const ESTADOS = [
        Cita::ESTADO_PENDIENTE_CONFIRMACION,
        Cita::ESTADO_CONFIRMADA,
        Cita::ESTADO_EN_ATENCION,
        Cita::ESTADO_FINALIZADA,
        Cita::ESTADO_CANCELADA_A_TIEMPO,
        Cita::ESTADO_CANCELACION_TARDIA,
        Cita::ESTADO_NO_SHOW,
    ];

    public function __construct(
        private readonly CancelacionService $cancelacion,
        private readonly AtencionService $atencion,
    ) {
    }

    public function index(Request $request): View
    {
        $desde = $this->fechaValida($request->string('desde')->toString()) ?? now()->toDateString();
        $hasta = $this->fechaValida($request->string('hasta')->toString()) ?? $desde;

        if (Carbon::parse($desde)->gt(Carbon::parse($hasta))) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $profesionalId = $request->integer('profesional_id') ?: null;
        $estado = $request->string('estado')->toString();
        $estado = in_array($estado, self::ESTADOS, true) ? $estado : null;

        $citas = Cita::query()
            ->with(['cliente.usuario', 'profesional.usuario', 'servicio', 'puesto'])
            ->whereBetween('fecha_inicio', [
                Carbon::parse($desde)->startOfDay(),
                Carbon::parse($hasta)->endOfDay(),
            ])
            ->when($profesionalId, fn ($query) => $query->where('profesional_id', $profesionalId))
            ->when($estado, fn ($query) => $query->where('estado', $estado))
            ->orderBy('fecha_inicio')
            ->get();

        return view('admin.agenda.index', [
            'citas' => $citas,
            'desde' => $desde,
            'hasta' => $hasta,
            'profesionalId' => $profesionalId,
            'estado' => $estado,
            'estados' => self::ESTADOS,
            'profesionales' => Profesional::with('usuario')->orderBy('id')->get(),
        ]);
    }

    public function cancelar(Request $request, Cita $cita): RedirectResponse
    {
        try {
            // La administración puede cancelar cualquier cita aún no ocurrida,
            // sin importar su estado (pendiente, confirmada o en atención).
            $this->cancelacion->cancelar(
                $cita->uuid,
                $cita->cliente,
                $request->string('motivo')->toString() ?: null,
                $request->user(),
                Cita::ESTADOS_CANCELABLES_ADMIN,
            );
        } catch (CitaNoCancelableException $exception) {
            return redirect()
                ->route('admin.agenda.index')
                ->withErrors(['agenda' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.agenda.index')
            ->with('status', 'La cita fue cancelada y el cupo quedó liberado.');
    }

    public function noShow(Request $request, Cita $cita): RedirectResponse
    {
        try {
            $this->atencion->registrarNoShow($cita, $request->user()->id);
        } catch (TransicionCitaInvalidaException $exception) {
            return redirect()
                ->route('admin.agenda.index')
                ->withErrors(['agenda' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.agenda.index')
            ->with('status', 'Se registró la inasistencia de la clienta.');
    }

    /** Acepta solo fechas ISO Y-m-d válidas; cualquier otro valor se ignora. */
    private function fechaValida(string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor ? $valor : null;
    }
}
