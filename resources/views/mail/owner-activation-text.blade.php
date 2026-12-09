Bienvenido

Se creó tu cuenta de tutor en {{ $clinicName }}.

Define tu contraseña con este enlace:
{{ $actionUrl }}

El enlace expira en {{ $expiresInHours }} horas por motivos de seguridad.

Atentamente, El Equipo de {{ $clinicName }}

Este es un correo automático, por favor no respondas a este mensaje.
@if ($address !== null || $phone !== null)
{{ $address ?? '' }}@if ($address !== null && $phone !== null) | @endif{{ $phone ?? '' }}
@endif
@if ($contactEmail !== null || $website !== null)
{{ $contactEmail ?? '' }}@if ($contactEmail !== null && $website !== null) | @endif{{ $website ?? '' }}
@endif
