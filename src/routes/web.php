<?php

use App\Http\Controllers\Admin\AdicionalController;
use App\Http\Controllers\Admin\AgendaAdminController;
use App\Http\Controllers\Admin\ClienteAdminController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExcepcionCalendarioController;
use App\Http\Controllers\Admin\HorarioLaboralController;
use App\Http\Controllers\Admin\IncidenteController;
use App\Http\Controllers\Admin\ListaEsperaAdminController;
use App\Http\Controllers\Admin\MantenimientoController;
use App\Http\Controllers\Admin\PuestoController;
use App\Http\Controllers\Admin\RetoqueController;
use App\Http\Controllers\Admin\ServicioController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Agenda\AceptarOfertaEsperaController;
use App\Http\Controllers\Agenda\AceptarOfertaPublicaController;
use App\Http\Controllers\Agenda\AtencionController;
use App\Http\Controllers\Agenda\CancelarCitaController;
use App\Http\Controllers\Agenda\CancelarCitaPublicaController;
use App\Http\Controllers\Agenda\ConfirmarCitaController;
use App\Http\Controllers\Agenda\DisponibilidadController;
use App\Http\Controllers\Agenda\InscribirListaEsperaController;
use App\Http\Controllers\Agenda\ListaEsperaController;
use App\Http\Controllers\Agenda\MiAgendaController;
use App\Http\Controllers\Agenda\MisCitasController;
use App\Http\Controllers\Agenda\RechazarOfertaEsperaController;
use App\Http\Controllers\Agenda\ReenviarConfirmacionCitaController;
use App\Http\Controllers\Agenda\ReservaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\RestablecerContrasenaController;
use App\Http\Controllers\Auth\SolicitarRestablecimientoController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Perfil\CambiarContrasenaController;
use App\Http\Controllers\Perfil\MiPerfilController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web — SmartBeauty Core System
|--------------------------------------------------------------------------
| Las rutas de negocio se agregan en las siguientes iteraciones (RF-02, RF-03…).
*/

Route::redirect('/', '/panel');

// Confirmación pública mediante enlace firmado enviado por correo.
Route::get('/c/{uuid}', ConfirmarCitaController::class)
    ->middleware('signed')
    ->name('citas.confirmar');

// Cancelación pública de un solo clic desde el enlace firmado del correo (RF-07 · RN-18).
Route::get('/c/{uuid}/cancelar', CancelarCitaPublicaController::class)
    ->middleware('signed')
    ->name('citas.cancelar.publico');

// Aceptación pública del cupo de lista de espera mediante enlace firmado (RF-05 · RN-18).
Route::get('/oe/{uuid}', AceptarOfertaPublicaController::class)
    ->middleware('signed')
    ->name('ofertas.aceptar');

// Invitados
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    // Registro público de clientas (RF-01)
    Route::get('/register', [RegistroController::class, 'create'])->name('registro.create');
    Route::post('/register', [RegistroController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('registro.store');

    // Recuperación de contraseña por correo
    Route::get('/forgot-password', [SolicitarRestablecimientoController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [SolicitarRestablecimientoController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{id}', [RestablecerContrasenaController::class, 'show'])->name('password.reset');
    Route::post('/reset-password/{id}', [RestablecerContrasenaController::class, 'update'])->name('password.update');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Autenticados
Route::middleware('auth')->group(function () {
    Route::get('/panel', [PanelController::class, 'index'])->name('panel');
});

// Administración — Gestión paramétrica del catálogo de servicios (RF-02)
Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Tablero de rendimiento y ocupación (RF-09)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

        // Agenda del negocio — todas las citas (RF-03/RF-04)
        Route::get('/agenda', [AgendaAdminController::class, 'index'])->name('agenda.index');
        Route::post('/agenda/{cita}/cancelar', [AgendaAdminController::class, 'cancelar'])->name('agenda.cancelar');
        Route::post('/agenda/{cita}/no-show', [AgendaAdminController::class, 'noShow'])->name('agenda.no-show');

        // Lista de espera global y ofertas de cupo (RF-05)
        Route::get('/lista-espera', [ListaEsperaAdminController::class, 'index'])->name('lista-espera.index');

        // Clientas — ficha e historial (RF-01/RF-06)
        Route::get('/clientes', [ClienteAdminController::class, 'index'])->name('clientes.index');
        Route::get('/clientes/{cliente}', [ClienteAdminController::class, 'show'])->name('clientes.show');

        // Catálogo de servicios
        Route::get('/servicios', [ServicioController::class, 'index'])->name('servicios.index');
        Route::post('/servicios', [ServicioController::class, 'store'])->name('servicios.store');
        Route::put('/servicios/{servicio}', [ServicioController::class, 'update'])->name('servicios.update');
        Route::patch('/servicios/{servicio}/deshabilitar', [ServicioController::class, 'deshabilitar'])->name('servicios.deshabilitar');
        Route::patch('/servicios/{servicio}/habilitar', [ServicioController::class, 'habilitar'])->name('servicios.habilitar');

        // Adicionales
        Route::get('/adicionales', [AdicionalController::class, 'index'])->name('adicionales.index');
        Route::post('/adicionales', [AdicionalController::class, 'store'])->name('adicionales.store');
        Route::put('/adicionales/{adicional}', [AdicionalController::class, 'update'])->name('adicionales.update');
        Route::put('/adicionales/{adicional}/precios', [AdicionalController::class, 'precios'])->name('adicionales.precios');
        Route::patch('/adicionales/{adicional}/deshabilitar', [AdicionalController::class, 'deshabilitar'])->name('adicionales.deshabilitar');
        Route::patch('/adicionales/{adicional}/habilitar', [AdicionalController::class, 'habilitar'])->name('adicionales.habilitar');

        // Puestos
        Route::get('/puestos', [PuestoController::class, 'index'])->name('puestos.index');
        Route::post('/puestos', [PuestoController::class, 'store'])->name('puestos.store');
        Route::put('/puestos/{puesto}', [PuestoController::class, 'update'])->name('puestos.update');
        Route::patch('/puestos/{puesto}/deshabilitar', [PuestoController::class, 'deshabilitar'])->name('puestos.deshabilitar');
        Route::patch('/puestos/{puesto}/habilitar', [PuestoController::class, 'habilitar'])->name('puestos.habilitar');

        // Horarios laborales por profesional (RN-22)
        Route::get('/horarios', [HorarioLaboralController::class, 'index'])->name('horarios.index');
        Route::post('/horarios', [HorarioLaboralController::class, 'store'])->name('horarios.store');
        Route::put('/horarios/{horario}', [HorarioLaboralController::class, 'update'])->name('horarios.update');
        Route::delete('/horarios/{horario}', [HorarioLaboralController::class, 'destroy'])->name('horarios.destroy');

        // Excepciones de calendario (RN-22)
        Route::get('/excepciones', [ExcepcionCalendarioController::class, 'index'])->name('excepciones.index');
        Route::post('/excepciones', [ExcepcionCalendarioController::class, 'store'])->name('excepciones.store');
        Route::put('/excepciones/{excepcion}', [ExcepcionCalendarioController::class, 'update'])->name('excepciones.update');
        Route::patch('/excepciones/{excepcion}/deshabilitar', [ExcepcionCalendarioController::class, 'deshabilitar'])->name('excepciones.deshabilitar');
        Route::patch('/excepciones/{excepcion}/habilitar', [ExcepcionCalendarioController::class, 'habilitar'])->name('excepciones.habilitar');

        // Ciclos de retoque y fidelización (RF-06)
        Route::get('/retoques', [RetoqueController::class, 'index'])->name('retoques.index');

        // Bitácora de incidentes operacionales, solo lectura (RF-08 · RN-21)
        Route::get('/incidentes', [IncidenteController::class, 'index'])->name('incidentes.index');

        // Usuarios y especialistas (RF-01)
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/deshabilitar', [UsuarioController::class, 'deshabilitar'])->name('usuarios.deshabilitar');
        Route::patch('/usuarios/{usuario}/habilitar', [UsuarioController::class, 'habilitar'])->name('usuarios.habilitar');

        // Configuración del sistema (parámetros clave-valor)
        Route::get('/configuracion', [ConfiguracionController::class, 'index'])->name('configuraciones.index');
        Route::put('/configuracion', [ConfiguracionController::class, 'update'])->name('configuraciones.update');

        // Mantenimiento y estado del sistema
        Route::get('/mantenimiento', [MantenimientoController::class, 'index'])->name('mantenimiento.index');
    });

// Cliente — motor de reservas (RF-03)
Route::middleware(['auth', 'role:CLIENTE'])->group(function () {
    Route::get('/agenda/disponibilidad', [DisponibilidadController::class, 'index'])->name('reservar.index');
    Route::get('/agenda/disponibilidad/slots', [DisponibilidadController::class, 'slots'])->name('reservar.slots');
    Route::post('/agenda/reservar', [ReservaController::class, 'store'])->name('reservar.store');
    Route::get('/mis-citas', [MisCitasController::class, 'index'])->name('mis-citas.index');
    Route::post('/citas/{uuid}/cancelar', CancelarCitaController::class)->name('citas.cancelar');
    Route::post('/citas/{uuid}/confirmacion', ReenviarConfirmacionCitaController::class)
        ->middleware('throttle:3,10')
        ->name('citas.confirmacion.reenviar');

    // Lista de espera: inscripción y gestión de la oferta vigente (RF-05)
    Route::get('/lista-espera', [ListaEsperaController::class, 'index'])->name('lista-espera.index');
    Route::post('/lista-espera', InscribirListaEsperaController::class)->name('lista-espera.store');
    Route::post('/lista-espera/{uuid}/aceptar', AceptarOfertaEsperaController::class)->name('lista-espera.aceptar');
    Route::post('/lista-espera/{uuid}/rechazar', RechazarOfertaEsperaController::class)->name('lista-espera.rechazar');
});

// Profesional — agenda propia (RF-03)
Route::middleware(['auth', 'role:PROFESIONAL,ADMIN'])->group(function () {
    Route::get('/mi-agenda', [MiAgendaController::class, 'index'])->name('agenda.index');
});

// Profesional — máquina de estados de la atención (RF-03/RF-04, SPECS §7/§8)
Route::middleware(['auth', 'role:PROFESIONAL'])->group(function () {
    Route::post('/atenciones/{cita}/iniciar', [AtencionController::class, 'iniciar'])->name('atenciones.iniciar');
    Route::post('/atenciones/{cita}/finalizar', [AtencionController::class, 'finalizar'])->name('atenciones.finalizar');
    Route::post('/atenciones/{cita}/no-show', [AtencionController::class, 'noShow'])->name('atenciones.no-show');
});

// Profesional — perfil propio, color de agenda (RF-01)
Route::middleware(['auth', 'role:PROFESIONAL'])->group(function () {
    Route::get('/mi-perfil', [MiPerfilController::class, 'edit'])->name('perfil.edit');
    Route::put('/mi-perfil', [MiPerfilController::class, 'update'])->name('perfil.update');
});

// Todos los usuarios autenticados — cambio de contraseña propio
Route::middleware(['auth'])->group(function () {
    Route::get('/cambiar-contrasena', [CambiarContrasenaController::class, 'edit'])->name('perfil.contrasena.edit');
    Route::put('/cambiar-contrasena', [CambiarContrasenaController::class, 'update'])->name('perfil.contrasena.update');
});
