{{--
    Mail de activación de la cuenta de tutor (BR-08), según la referencia docs/design/email.jpeg.
    Los clientes de correo no soportan variables CSS, flex, grid ni hojas externas: todo el layout
    usa tablas con estilos inline derivados del contrato de tokens (resources/css/tokens.css) más el
    color primario y datos que llegan desde ClinicSettings.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activa tu cuenta de tutor</title>
</head>
<body style="margin:0;padding:0;background-color:#f6fbfe;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Helvetica,Arial,sans-serif;color:#11161b;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#f6fbfe;border-collapse:collapse;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;margin:0 auto;background-color:#ffffff;border:1px solid #e1eef5;border-radius:16px;border-collapse:separate;overflow:hidden;">

                {{-- Marca: el logotipo ya contiene el nombre y el lema de la clínica. --}}
                @if ($logoUrl !== null)
                    <tr>
                        <td align="center" style="padding:28px 24px 18px;">
                            <img src="{{ $logoUrl }}" alt="{{ $clinicName }}" width="164" style="display:block;margin:0 auto;width:164px;max-width:164px;height:auto;border:0;">
                        </td>
                    </tr>
                @endif

                {{-- Tarjeta héroe: saludo «Bienvenido» e invitación a definir la contraseña. --}}
                <tr>
                    <td style="padding:{{ $logoUrl !== null ? '4px' : '28px' }} 20px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#e4f3fa;border:1px solid #53a5a1;border-radius:16px;border-collapse:separate;">
                            <tr>
                                <td align="center" style="padding:26px 22px 24px;text-align:center;">
                                    <span style="display:inline-block;padding:5px 14px;background-color:#e3f3f2;border:1px solid #c9dcea;border-radius:999px;font-size:11px;line-height:14px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#24615e;">
                                        Activación de cuenta de tutor
                                    </span>

                                    <p style="margin:14px 0 10px;font-size:32px;line-height:38px;font-weight:700;color:#11161b;">
                                        Bienvenido
                                    </p>

                                    <p style="margin:0 auto;max-width:500px;font-size:16px;line-height:24px;color:#11161b;">
                                        Se creó tu cuenta de tutor en el sistema de la clínica.<br>
                                        Define tu contraseña con el botón de abajo para entrar a tu cuenta.
                                    </p>

                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:22px auto 0;border-collapse:separate;">
                                        <tr>
                                            <td align="center" bgcolor="{{ $primaryColor }}" style="background-color:{{ $primaryColor }};color:#ffffff;border-radius:999px;box-shadow:0 4px 14px rgba(74,116,156,0.22);">
                                                <a href="{{ $actionUrl }}"
                                                   style="display:inline-block;padding:14px 36px;font-size:16px;line-height:20px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:999px;">
                                                    <img src="{{ url('images/mail/key.png') }}" alt="" width="16" height="16" style="display:inline-block;width:16px;height:16px;vertical-align:-3px;margin-right:8px;border:0;">Definir contraseña
                                                </a>
                                            </td>
                                        </tr>
                                    </table>

                                    <p style="margin:16px 0 0;font-size:13px;line-height:19px;color:#11161b;">
                                        <img src="{{ url('images/mail/clock.png') }}" alt="" width="14" height="14" style="display:inline-block;width:14px;height:14px;vertical-align:-2px;margin-right:5px;border:0;">El enlace expira en {{ $expiresInHours }} horas por motivos de seguridad.
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Tarjetas de beneficios: sin enlace hasta que cada módulo exista, con íconos PNG raster para Outlook. --}}
                <tr>
                    <td style="padding:20px 20px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:separate;table-layout:fixed;">
                            <tr>
                                <td width="32%" valign="top" style="padding:16px 10px;background-color:#e3f3f2;border:1px solid #e1eef5;border-radius:12px;text-align:center;">
                                    <img src="{{ url('images/mail/calendar.png') }}" alt="" width="28" height="28" style="display:block;margin:0 auto 8px;width:28px;height:28px;border:0;">
                                    <p style="margin:0 0 6px;font-size:14px;line-height:19px;font-weight:700;color:#11161b;">Gestión de Citas</p>
                                    <p style="margin:0;font-size:13px;line-height:18px;color:#11161b;">Programa y consulta tus visitas</p>
                                </td>
                                <td width="2%" style="width:8px;font-size:0;line-height:0;">&nbsp;</td>
                                <td width="32%" valign="top" style="padding:16px 10px;background-color:#e3f3f2;border:1px solid #e1eef5;border-radius:12px;text-align:center;">
                                    <img src="{{ url('images/mail/clipboard.png') }}" alt="" width="28" height="28" style="display:block;margin:0 auto 8px;width:28px;height:28px;border:0;">
                                    <p style="margin:0 0 6px;font-size:14px;line-height:19px;font-weight:700;color:#11161b;">Historial Médico</p>
                                    <p style="margin:0;font-size:13px;line-height:18px;color:#11161b;">Expedientes y recetas digitales</p>
                                </td>
                                <td width="2%" style="width:8px;font-size:0;line-height:0;">&nbsp;</td>
                                <td width="32%" valign="top" style="padding:16px 10px;background-color:#e3f3f2;border:1px solid #e1eef5;border-radius:12px;text-align:center;">
                                    <img src="{{ url('images/mail/paw-shield.png') }}" alt="" width="28" height="28" style="display:block;margin:0 auto 8px;width:28px;height:28px;border:0;">
                                    <p style="margin:0 0 6px;font-size:14px;line-height:19px;font-weight:700;color:#11161b;">Carnet Sanitario</p>
                                    <p style="margin:0;font-size:13px;line-height:18px;color:#11161b;">Control de vacunas de tu mascota</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Cierre del equipo. --}}
                <tr>
                    <td align="center" style="padding:22px 20px 0;text-align:center;">
                        <p style="margin:0;font-size:14px;line-height:22px;color:#11161b;">
                            Atentamente, El Equipo de<br>
                            <strong style="color:#11161b;font-weight:700;">{{ $clinicName }}</strong>
                        </p>
                    </td>
                </tr>

                {{-- URL de respaldo, para clientes que bloquean botones. --}}
                <tr>
                    <td style="padding:18px 20px 24px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#f6fbfe;border:1px solid #e1eef5;border-radius:12px;border-collapse:separate;">
                            <tr>
                                <td align="center" style="padding:14px 16px;text-align:center;">
                                    <p style="margin:0 0 6px;font-size:13px;line-height:19px;color:#11161b;">
                                        <strong style="color:#11161b;">¿Tienes problemas con el botón?</strong> Copia y pega esta dirección URL en tu navegador:
                                    </p>
                                    <p style="margin:0;font-size:13px;line-height:19px;color:#11161b;word-break:break-all;">
                                        {{ $actionUrl }}
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Pie con los datos de la clínica que existen en ClinicSettings. --}}
                <tr>
                    <td align="center" style="padding:20px 20px 24px;background-color:#eef2f5;border-top:1px solid #e1eef5;text-align:center;">
                        @php($hasContact = $address !== null || $phone !== null || $contactEmail !== null || $website !== null)
                        @if ($address !== null || $phone !== null)
                            <p style="margin:0 0 6px;font-size:13px;line-height:20px;color:#11161b;">
                                @if ($address !== null)<img src="{{ url('images/mail/pin.png') }}" alt="" width="14" height="14" style="display:inline-block;width:14px;height:14px;vertical-align:-2px;margin-right:4px;border:0;">{{ $address }}@endif
                                @if ($address !== null && $phone !== null)&nbsp;&nbsp;|&nbsp;&nbsp;@endif
                                @if ($phone !== null)<span style="white-space:nowrap;"><img src="{{ url('images/mail/phone.png') }}" alt="" width="14" height="14" style="display:inline-block;width:14px;height:14px;vertical-align:-2px;margin-right:4px;border:0;">{{ $phone }}</span>@endif
                            </p>
                        @endif
                        @if ($contactEmail !== null || $website !== null)
                            <p style="margin:0;font-size:13px;line-height:20px;color:#11161b;">
                                @if ($contactEmail !== null)<span style="white-space:nowrap;"><img src="{{ url('images/mail/mail.png') }}" alt="" width="14" height="14" style="display:inline-block;width:14px;height:14px;vertical-align:-2px;margin-right:4px;border:0;">{{ $contactEmail }}</span>@endif
                                @if ($contactEmail !== null && $website !== null)&nbsp;&nbsp;|&nbsp;&nbsp;@endif
                                @if ($website !== null)<span style="white-space:nowrap;"><img src="{{ url('images/mail/globe.png') }}" alt="" width="14" height="14" style="display:inline-block;width:14px;height:14px;vertical-align:-2px;margin-right:4px;border:0;">{{ $website }}</span>@endif
                            </p>
                        @endif
                        @if ($hasContact)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:280px;margin:12px auto;">
                                <tr>
                                    <td style="border-top:1px solid #d5dee6;font-size:0;line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                        @endif

                        <p style="margin:0 0 4px;font-size:13px;line-height:20px;color:#11161b;">
                            Este es un correo automático, por favor no respondas a este mensaje.
                        </p>
                        <p style="margin:0;font-size:13px;line-height:20px;color:#11161b;">
                            &copy; {{ now()->year }} {{ $clinicName }}. Todos los derechos reservados.
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
