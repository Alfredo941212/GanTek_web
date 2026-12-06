<!doctype html>
<html lang="es-MX">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Términos y condiciones de uso | GanTek</title>
    <link rel="stylesheet" href="{{ asset('landing/css/styles.css') }}">
    <script defer src="{{ asset('landing/js/main.js') }}"></script>
</head>

<body>
    <header>
        <nav class="wrap nav"><a class="brand" href="{{ route('inicio') }}">Gan<span>Tek</span><small>SAMJ
                    TECH</small></a><a class="btn" href="{{ route('inicio') }}">Volver al inicio</a></nav>
    </header>
    <main class="wrap doc">
        <p class="eyebrow">DOCUMENTACIÓN · GANTEK 1.0.0</p>
        <h1>Términos y condiciones de uso</h1>
        <h2>1. Objeto</h2>
        <p>GanTek es un software de apoyo a la gestión ganadera desarrollado por el equipo SAMJ TECH, con acceso web y
            aplicación móvil.</p>
        <h2>2. Cuentas y uso permitido</h2>
        <p>Debes proporcionar información correcta, proteger tu contraseña y utilizar el sistema para actividades
            autorizadas. No debes acceder a cuentas de otras personas ni interferir con el funcionamiento del servicio.
        </p>
        <h2>3. Licencia y propiedad intelectual</h2>
        <p>La propuesta de licencia, pendiente de aprobación por los titulares, permite acceder a GanTek y utilizarlo
            sin otorgar propiedad sobre el software. El permiso de uso sería personal y no exclusivo: otras personas
            también podrían utilizar el sistema, pero no podrías transferir tu autorización. Copiar, modificar,
            distribuir o vender el software requeriría autorización de sus titulares. Los componentes de terceros
            conservan sus propias licencias.</p>
        <h2>4. Información y decisiones</h2>
        <p>Debes verificar que tus registros sean correctos. Las respuestas del asistente y los datos de producción son
            herramientas de apoyo y no sustituyen la opinión de un profesional veterinario.</p>
        <h2>5. Privacidad y disponibilidad</h2>
        <p>El tratamiento de datos se describe en el <a href="{{ route('privacidad') }}">aviso de privacidad</a>. El
            servicio puede interrumpirse por mantenimiento, fallas técnicas o causas ajenas al equipo.</p>
        <h2>6. Contacto</h2>
        <p>Para consultas sobre el sistema, escribe a <a
                href="mailto:contacto.gantek@gmail.com">contacto.gantek@gmail.com</a>.</p>
        <button class="btn print" data-print>Imprimir documento</button>
    </main>
    <footer>
        <div class="wrap footer">GanTek · SAMJ TECH <a href="mailto:contacto.gantek@gmail.com">Contacto</a></div>
    </footer>
</body>

</html>
