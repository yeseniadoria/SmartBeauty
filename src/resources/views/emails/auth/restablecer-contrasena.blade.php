@use('App\Models\Configuracion')
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recupera tu contraseña</title>
</head>
<body style="margin: 0; background: #f1f5f9; color: #1e293b; font-family: Arial, sans-serif;">
    <main style="max-width: 560px; margin: 32px auto; padding: 24px; background: #fff; border-radius: 12px;">
        @if ($logoNegocio = Configuracion::logoUrl())
            <img src="{{ $logoNegocio }}" alt="{{ Configuracion::nombreNegocio() }}" style="display: block; max-height: 48px; margin-bottom: 16px;">
        @endif
        <h1 style="margin-top: 0; color: #be185d;">Recupera tu contraseña</h1>
        <p>Hola {{ $usuario->nombre }},</p>
        <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en SmartBeauty ({{ Configuracion::nombreNegocio() }}).</p>
        <p>Usa el siguiente enlace para establecer una nueva contraseña. Es válido por 1 hora:</p>
        <p>
            <a href="{{ $urlRestablecimiento }}"
               style="display: inline-block; padding: 12px 18px; border-radius: 8px; background: #db2777; color: #fff; text-decoration: none;">
                Restablecer contraseña
            </a>
        </p>
        <p style="font-size: 13px; color: #64748b;">
            Si no solicitaste este cambio, puedes ignorar este correo; tu contraseña seguirá siendo la misma.
        </p>
    </main>
</body>
</html>
