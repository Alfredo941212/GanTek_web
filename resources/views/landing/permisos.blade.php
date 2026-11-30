<!doctype html>
<html lang="es-MX">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Permisos de la aplicación | GanTek</title>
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
        <h1>Permisos de la aplicación Android</h1>
        <p>GanTek utiliza los siguientes permisos para ofrecer sus funciones en dispositivos Android:</p>
        <h2>Acceso a Internet</h2>
        <p>Permite conectar la aplicación con GanTek y los servicios de autenticación para acceder a tu cuenta y
            consultar información. Android concede este permiso automáticamente.</p>
        <h2>Cámara</h2>
        <p>Permite acceder a la cámara del dispositivo. Cuando una función necesite utilizarla, Android puede solicitar
            tu autorización. Puedes administrar este permiso desde la configuración de tu dispositivo.</p>
        <button class="btn print" data-print>Imprimir documento</button>
    </main>
    <footer>
        <div class="wrap footer">GanTek · SAMJ TECH <a href="mailto:contacto.gantek@gmail.com">Contacto</a></div>
    </footer>
</body>

</html>
