@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recordatorio de tu cita</title>
</head>
<body style="margin: 0; background: #f1f5f9; color: #1e293b; font-family: Arial, sans-serif;">
    <main style="max-width: 560px; margin: 32px auto; padding: 24px; background: #fff; border-radius: 12px;">
        @if ($logoNegocio = Configuracion::logoUrl())
            <img src="{{ $logoNegocio }}" alt="{{ Configuracion::nombreNegocio() }}" style="display: block; max-height: 48px; margin-bottom: 16px;">
        @endif
        <h1 style="margin-top: 0; color: #be185d;">Tu cita es pronto</h1>
        <p>Hola {{ $cita->cliente->usuario->nombre }},</p>
        <p>Te recordamos tu próxima hora en {{ Configuracion::nombreNegocio() }}:</p>
        <ul>
            <li><strong>Servicio:</strong> {{ $cita->servicio->nombre }}</li>
            <li><strong>Fecha:</strong> {{ $cita->fecha_inicio->format('d/m/Y') }}</li>
            <li><strong>Hora:</strong> {{ $cita->fecha_inicio->format('H:i') }}</li>
            <li><strong>Especialista:</strong> {{ $cita->profesional->usuario->nombre }}</li>
        </ul>
        <p>Confirma tu asistencia o cancela con un solo clic:</p>
        <p>
            <a href="{{ $urlConfirmacion }}"
               style="display: inline-block; padding: 12px 18px; margin-right: 8px; border-radius: 8px; background: #db2777; color: #fff; text-decoration: none;">
                Confirmar asistencia
            </a>
            <a href="{{ $urlCancelacion }}"
               style="display: inline-block; padding: 12px 18px; border-radius: 8px; background: #fff; color: #be185d; border: 1px solid #f9a8d4; text-decoration: none;">
                Cancelar cita
            </a>
        </p>
        <p style="font-size: 13px; color: #64748b;">
            Si ya no puedes asistir, cancelar con antelación nos ayuda a ofrecer el cupo a otra clienta.
        </p>
    </main>
</body>
</html>
