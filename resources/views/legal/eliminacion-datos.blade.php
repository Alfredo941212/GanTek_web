
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Eliminación de datos | GanTek</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            color: #263b32;
            line-height: 1.7;
        }

        header {
            background: #185b45;
            color: white;
            padding: 28px 20px;
            text-align: center;
        }

        header h1 {
            margin: 0;
        }

        main {
            max-width: 850px;
            margin: 35px auto;
            padding: 40px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px #0000000d;
        }

        h2 {
            margin-top: 28px;
            color: #185b45;
        }

        a {
            color: #176b4b;
        }

        .contact-button {
            display: inline-block;
            padding: 12px 20px;
            margin: 12px 0;
            background: #185b45;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }

        .contact-button:hover {
            background: #104332;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            font-weight: bold;
        }

        footer {
            text-align: center;
            padding: 22px;
            color: #65766c;
        }

        @media (max-width: 600px) {
            main {
                margin: 15px;
                padding: 24px;
            }
        }
    </style>
</head>

<body>
    <header>
        <h1>GanTek</h1>
        <p>Eliminación de datos de usuario</p>
    </header>

    <main>
        <h2>1. Solicitud de eliminación de datos</h2>

        <p>
            Los usuarios de GanTek pueden solicitar
            la eliminación de los datos personales
            asociados a su cuenta, incluidos aquellos
            obtenidos mediante el inicio de sesión
            con Google o Facebook.
        </p>

        <h2>2. Procedimiento para solicitar la eliminación</h2>

        <p>
            Para solicitar la eliminación de sus datos,
            siga estos pasos:
        </p>

        <ol>
            <li>
                Envíe un correo electrónico a
                alfredo163217@gmail.com.
            </li>

            <li>
                Indique como asunto:
                "Solicitud de eliminación de datos GanTek".
            </li>

            <li>
                Proporcione el correo electrónico
                asociado a su cuenta de GanTek.
            </li>

            <li>
                Indique si desea eliminar su cuenta
                y los datos personales asociados.
            </li>

            <li>
                El equipo responsable podrá solicitar
                información adicional estrictamente
                necesaria para verificar la titularidad
                de la cuenta.
            </li>
        </ol>

        <a class="contact-button"
           href="mailto:alfredo163217@gmail.com?subject=Solicitud%20de%20eliminaci%C3%B3n%20de%20datos%20GanTek">
            Solicitar eliminación de datos
        </a>

        <h2>3. Información que puede eliminarse</h2>

        <p>
            Según la solicitud y las obligaciones
            aplicables, el proceso podrá comprender
            los datos del perfil, identificadores de
            autenticación de terceros y otros datos
            personales vinculados a la cuenta.
        </p>

        <p>
            La eliminación de registros operativos,
            como fincas, ganado, ordeños y vacunaciones,
            será evaluada considerando la titularidad
            de los datos, los derechos de otros usuarios
            y las obligaciones legales aplicables.
        </p>

        <h2>4. Atención de solicitudes</h2>

        <p>
            El responsable revisará cada solicitud,
            verificará la identidad del solicitante
            cuando sea necesario y comunicará el
            resultado mediante el correo de contacto.
        </p>

        <p>
            Los plazos y posibles excepciones se
            determinarán conforme a la legislación
            de protección de datos aplicable.
        </p>

        <h2>5. Revocar el acceso desde Facebook</h2>

        <p>
            Si utiliza Facebook para iniciar sesión,
            también puede retirar la autorización
            concedida a GanTek desde la configuración
            de aplicaciones y sitios web de Facebook.
        </p>

        <p>
            Revocar ese acceso no implica necesariamente
            la eliminación automática de los datos
            almacenados en GanTek. Para solicitar
            su eliminación, utilice el procedimiento
            indicado anteriormente.
        </p>

        <h2>6. Contacto</h2>

        <p>
            Correo de atención:
            <a href="mailto:alfredo163217@gmail.com">
                alfredo163217@gmail.com
            </a>.
        </p>

        <h2>7. Política de privacidad</h2>

        <p>
            Para obtener más información sobre el
            tratamiento de datos personales, consulte
            nuestra
            <a href="{{ route('legal.privacidad') }}">
                Política de privacidad
            </a>.
        </p>

        <a class="back" href="{{ route('login') }}">
            Volver al inicio de sesión
        </a>
    </main>

    <footer>
        © {{ date('Y') }} GanTek
    </footer>
</body>
</html>