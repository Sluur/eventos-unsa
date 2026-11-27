<x-mail::message>
# ¡Hola, {{ $nombre }}!

Te dimos acceso a {{ config('app.name') }} como disertante. Desde tu cuenta vas a poder editar la descripción de tus eventos, subir materiales, ver los inscriptos y tomar asistencia.

Para entrar, primero creá tu contraseña:

<x-mail::button :url="$url">
Crear mi contraseña
</x-mail::button>

El enlace vence en {{ $minutos }} minutos. Si venció, pedile al organizador que te reenvíe la invitación o usá "¿Olvidaste tu contraseña?" en el ingreso.

Saludos,<br>
{{ config('app.name') }}
</x-mail::message>
