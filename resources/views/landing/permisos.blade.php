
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
        <nav class="wrap nav">
            <a class="brand" href="{{ route('inicio') }}">
                Gan<span>Tek</span><small>SAMJ TECH</small>
            </a>
            <a class="btn" href="{{ route('inicio') }}">Volver al inicio</a>
        </nav>
    </header>

    <main class="wrap doc">
        <p class="eyebrow">DOCUMENTACIÓN · GANTEK 1.0.0</p>

        <h1>Permisos de la aplicación Android</h1>

        <p>
            GanTek utiliza determinados permisos del dispositivo Android
            para permitir el funcionamiento de sus funcionalidades y la
            comunicación con los servicios necesarios para la gestión
            ganadera.
        </p>

        <h2>1. Acceso a Internet</h2>

        <p>
            Permite conectar la aplicación con los servidores de GanTek
            para iniciar sesión, consultar y sincronizar información,
            registrar actividades ganaderas y utilizar los servicios
            disponibles en la plataforma.
        </p>

        <p>
            También permite establecer comunicación con servicios externos
            necesarios para el funcionamiento de la aplicación, como los
            proveedores de autenticación y los servicios de procesamiento
            de información.
        </p>

        <p>
            Android concede este permiso automáticamente, por lo que
            no requiere autorización manual del usuario.
        </p>

        <h2>2. Acceso a la cámara</h2>

        <p>
            Permite utilizar la cámara del dispositivo cuando alguna
            funcionalidad de GanTek requiere capturar fotografías o
            imágenes relacionadas con los registros de la aplicación.
        </p>

        <p>
            Cuando una función necesita acceder a la cámara, Android
            puede solicitar autorización al usuario. Este permiso
            puede administrarse o revocarse desde la configuración
            de privacidad del dispositivo.
        </p>

        <h2>3. Servicios de autenticación y conexión</h2>

        <p>
            GanTek utiliza servicios externos para permitir el acceso
            de los usuarios y mantener la comunicación con la plataforma.
            Estos servicios pueden procesar información necesaria para
            verificar la identidad y proteger las cuentas.
        </p>

        <p>
            La información relacionada con estos servicios se encuentra
            descrita en el
            <a href="{{ route('privacidad') }}">Aviso de privacidad</a>.
        </p>

        <h2>4. Pagos y suscripciones Premium</h2>

        <p>
            GanTek incorpora una modalidad de suscripción denominada
            Premium, cuya contratación y administración de pagos se
            realiza mediante la plataforma externa Mercado Pago.
        </p>

        <p>
            Para realizar una contratación, el usuario puede ser
            redirigido al servicio de Mercado Pago, donde deberá
            completar el procedimiento de autorización y pago
            correspondiente.
        </p>

        <p>
            La utilización de este servicio no implica que GanTek
            necesite solicitar permisos adicionales de cámara,
            micrófono, contactos o ubicación para procesar una
            suscripción.
        </p>

        <p>
            Los datos y medios de pago proporcionados durante la
            contratación se encuentran sujetos a las políticas
            de privacidad y condiciones de Mercado Pago.
        </p>

        <p>
            La información relacionada con los pagos, la vigencia
            de las suscripciones y la administración de los planes
            se describe en los
            <a href="{{ route('privacidad') }}">Aviso de privacidad</a>
            y
            <a href="{{ route('terminos') }}">Términos y condiciones</a>
            de GanTek.
        </p>

        <h2>5. Administración de permisos</h2>

        <p>
            El usuario puede consultar y administrar los permisos
            concedidos a GanTek desde la configuración de aplicaciones
            de su dispositivo Android.
        </p>

        <p>
            La revocación de un permiso puede limitar el funcionamiento
            de la característica que depende de él, sin que esto
            necesariamente impida utilizar las demás funcionalidades
            de la aplicación.
        </p>

        <h2>6. Protección de la información</h2>

        <p>
            Los permisos solicitados tienen como finalidad permitir
            el funcionamiento de las características correspondientes
            de GanTek. La información recopilada y su tratamiento
            se encuentran sujetos al
            <a href="{{ route('privacidad') }}">Aviso de privacidad</a>.
        </p>

        <p>
            GanTek no solicita permisos del dispositivo únicamente
            por contratar el plan Premium. Los permisos dependen
            de las funcionalidades que el usuario utilice.
        </p>

        <button class="btn print" data-print>
            Imprimir documento
        </button>
    </main>

    <footer>
        <div class="wrap footer">
            GanTek · SAMJ TECH
            <a href="mailto:contacto.gantek@gmail.com">Contacto</a>
        </div>
    </footer>
</body>

</html>
