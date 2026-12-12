@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Se liberó un cupo</title>
</head>
<body style="margin: 0; background: #f1f5f9; color: #1e293b; font-family: Arial, sans-serif;">
    @php
        $cita = $oferta->cita;
        $cliente = $oferta->listaEspera?->cliente?->usuario?->nombre;
    @endphp
    <main style="max-width: 560px; margin: 32px auto; padding: 24px; background: #fff; border-radius: 12px;">
        @if ($logoNegocio = Configuracion::logoUrl())
            <img src="{{ $logoNegocio }}" alt="{{ Configuracion::nombreNegocio() }}" style="display: block; max-height: 48px; margin-bottom: 16px;">
        @endif
        <h1 style="margin-top: 0; color: #be185d;">¡Se liberó un cupo para ti!</h1>
        <p>Hola {{ $cliente }},</p>
        <p>Se liberó una hora que coincide con tu inscripción en la lista de espera:</p>
        <ul>
            <li><strong>Servicio:</strong> {{ $cita->servicio->nombre }}</li>
            <li><strong>Fecha:</strong> {{ $cita->fecha_inicio->format('d/m/Y') }}</li>
            <li><strong>Hora:</strong> {{ $cita->fecha_inicio->format('H:i') }}</li>
            <li><strong>Especialista:</strong> {{ $cita->profesional->usuario->nombre }}</li>
        </ul>
        <p>
            Este cupo queda reservado para ti hasta
            <strong>{{ $oferta->expira_en->format('H:i') }}</strong>. Confirma antes de que expire.
        </p>
        <p>
            <a href="{{ $urlAceptar }}"
               style="display: inline-block; padding: 12px 18px; border-radius: 8px; background: #db2777; color: #fff; text-decoration: none;">
                Aceptar el cupo
            </a>
        </p>
        <p style="font-size: 13px; color: #64748b;">
            Si no puedes tomar esta hora, ignora este correo y se ofrecerá a la siguiente clienta en espera.
        </p>
    </main>
</body>
</html>
