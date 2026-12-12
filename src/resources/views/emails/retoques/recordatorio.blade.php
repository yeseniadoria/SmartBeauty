@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Es hora de agendar tu retoque</title>
</head>
<body style="margin: 0; background: #f1f5f9; color: #1e293b; font-family: Arial, sans-serif;">
    <main style="max-width: 560px; margin: 32px auto; padding: 24px; background: #fff; border-radius: 12px;">
        @if ($logoNegocio = Configuracion::logoUrl())
            <img src="{{ $logoNegocio }}" alt="{{ Configuracion::nombreNegocio() }}" style="display: block; max-height: 48px; margin-bottom: 16px;">
        @endif
        <h1 style="margin-top: 0; color: #be185d;">¿Agendamos tu retoque?</h1>
        <p>Hola {{ $ciclo->cliente->usuario->nombre }},</p>
        <p>Según tu última atención, se acerca el momento recomendado para retocar tu servicio:</p>
        <ul>
            <li><strong>Servicio:</strong> {{ $ciclo->servicio->nombre }}</li>
            <li><strong>Fecha estimada:</strong> {{ $ciclo->fecha_estimada->format('d/m/Y') }}</li>
        </ul>
        <p>Elige una hora disponible para que podamos atenderte en {{ Configuracion::nombreNegocio() }}.</p>
        <p>
            <a href="{{ $urlReserva }}"
               style="display: inline-block; padding: 12px 18px; border-radius: 8px; background: #db2777; color: #fff; text-decoration: none;">
                Agendar mi retoque
            </a>
        </p>
        <p style="font-size: 13px; color: #64748b;">
            Este es un recordatorio automático. Si ya reservaste, puedes ignorar este mensaje.
        </p>
    </main>
</body>
</html>
