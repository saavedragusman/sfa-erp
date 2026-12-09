{{--
    Mail de activación de la cuenta de tutor (BR-08), según la referencia docs/design/email.jpeg.
    Los clientes de correo no soportan variables CSS ni hojas externas: los estilos van inline y del
    contrato de tokens solo se interpolan los valores de la clínica (color primario) y del diseño.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activa tu cuenta de tutor</title>
</head>
<body style="margin:0;padding:0;background-color:#f6fbfe;font-family:'Montserrat','Helvetica Neue',Helvetica,Arial,sans-serif;color:#11161b;">
<div style="width:100%;background-color:#f6fbfe;padding:24px 12px;">
    <div style="max-width:600px;margin:0 auto;background-color:#ffffff;border-radius:16px;box-shadow:0 1px 2px rgba(17,22,27,.06);overflow:hidden;">

        {{-- Marca: el logotipo ya contiene el nombre y el lema de la clínica. --}}
        <div style="padding:28px 28px 12px;text-align:center;">
            @if ($logoUrl !== null)
                <img src="{{ $logoUrl }}" alt="{{ $clinicName }}" width="128" style="display:inline-block;width:128px;max-width:128px;height:auto;border:0;">
            @endif

            <p style="margin:16px 0 0;font-size:24px;line-height:30px;font-weight:700;color:{{ $primaryColor }};">
                Bienvenido
            </p>
        </div>

        {{-- Tarjeta héroe: invitación a definir la contraseña. --}}
        <div style="margin:8px 24px 0;padding:24px;background-color:#e4f3fa;border:1px solid #53a5a1;border-radius:16px;text-align:center;">
            <p style="margin:0 0 12px;font-size:11px;line-height:16px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#2e5577;">
                Activación de cuenta de tutor
            </p>

            <p style="margin:0 0 8px;font-size:15px;line-height:22px;">
                Se creó tu cuenta de tutor en el sistema de la clínica.<br>
                Define tu contraseña con el botón de abajo para entrar a tu cuenta.
            </p>

            <p style="margin:20px 0 0;">
                <a href="{{ $actionUrl }}"
                   style="display:inline-block;padding:14px 28px;background-color:{{ $primaryColor }};color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;border-radius:999px;">
                    Definir contraseña
                </a>
            </p>

            <p style="margin:16px 0 0;font-size:12px;line-height:18px;color:#4b5563;">
                El enlace expira en {{ $expiresInHours }} horas por motivos de seguridad.
            </p>
        </div>

        {{-- URL de respaldo, para clientes que bloquean botones. --}}
        <div style="margin:20px 24px 0;padding:14px 16px;background-color:#eef2f5;border-radius:12px;">
            <p style="margin:0 0 6px;font-size:12px;line-height:18px;color:#4b5563;">
                ¿Tienes problemas con el botón? Copia y pega esta dirección URL en tu navegador:
            </p>
            <p style="margin:0;font-size:12px;line-height:18px;color:#2e5577;word-break:break-all;">
                {{ $actionUrl }}
            </p>
        </div>

        {{-- Tarjetas de beneficios: todavía sin enlace, para recordar agregarlo cuando cada módulo exista. --}}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 24px 0;width:calc(100% - 48px);border-collapse:separate;border-spacing:8px 0;">
            <tr>
                <td width="33.33%" valign="top" style="padding:14px 12px;background-color:#e3f3f2;border-radius:12px;text-align:center;">
                    <p style="margin:0 0 6px;font-size:13px;line-height:18px;font-weight:700;color:#11161b;">Gestión de Citas</p>
                    <p style="margin:0;font-size:12px;line-height:17px;color:#4b5563;">Programa y consulta tus visitas</p>
                </td>
                <td width="33.33%" valign="top" style="padding:14px 12px;background-color:#e3f3f2;border-radius:12px;text-align:center;">
                    <p style="margin:0 0 6px;font-size:13px;line-height:18px;font-weight:700;color:#11161b;">Historial Médico</p>
                    <p style="margin:0;font-size:12px;line-height:17px;color:#4b5563;">Expedientes y recetas digitales</p>
                </td>
                <td width="33.33%" valign="top" style="padding:14px 12px;background-color:#e3f3f2;border-radius:12px;text-align:center;">
                    <p style="margin:0 0 6px;font-size:13px;line-height:18px;font-weight:700;color:#11161b;">Carnet Sanitario</p>
                    <p style="margin:0;font-size:12px;line-height:17px;color:#4b5563;">Control de vacunas de tu mascota</p>
                </td>
            </tr>
        </table>

        <div style="padding:20px 24px 0;text-align:center;">
            <p style="margin:0;font-size:13px;line-height:20px;color:#11161b;">
                Atentamente, El Equipo de {{ $clinicName }}
            </p>
        </div>

        {{-- Pie con los datos de la clínica que hoy existen en ClinicSettings. --}}
        <div style="margin-top:20px;padding:20px 24px 24px;background-color:#eef2f5;text-align:center;">
            @if ($address !== null || $phone !== null || $contactEmail !== null || $website !== null)
                <p style="margin:0 0 8px;font-size:12px;line-height:18px;color:#4b5563;">
                    @if ($address !== null){{ $address }}@endif
                    @if ($address !== null && $phone !== null) &nbsp;|&nbsp; @endif
                    @if ($phone !== null){{ $phone }}@endif
                </p>
                <p style="margin:0 0 8px;font-size:12px;line-height:18px;color:#4b5563;">
                    @if ($contactEmail !== null){{ $contactEmail }}@endif
                    @if ($contactEmail !== null && $website !== null) &nbsp;|&nbsp; @endif
                    @if ($website !== null){{ $website }}@endif
                </p>
            @endif

            <p style="margin:0 0 4px;font-size:12px;line-height:18px;color:#4b5563;">
                Este es un correo automático, por favor no respondas a este mensaje.
            </p>
            <p style="margin:0;font-size:12px;line-height:18px;color:#4b5563;">
                &copy; {{ now()->year }} {{ $clinicName }}. Todos los derechos reservados.
            </p>
        </div>
    </div>
</div>
</body>
</html>
