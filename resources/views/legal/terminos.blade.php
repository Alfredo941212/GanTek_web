
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Términos y condiciones | GanTek</title>

    <style>
        * { box-sizing: border-box; }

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

        header h1 { margin: 0; }

        main {
            max-width: 850px;
            margin: 35px auto;
            background: white;
            padding: 40px;
            border-radius: 14px;
            box-shadow: 0 5px 25px #0000000d;
        }

        h2 {
            color: #185b45;
            margin-top: 28px;
        }

        a { color: #176b4b; }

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
        <p>Términos y condiciones de uso</p>
    </header>

    <main>
        <h2>1. Introducción</h2>
        <p>
            Estos términos establecen las condiciones para
            utilizar GanTek, una plataforma web y móvil
            destinada a la administración de actividades
            ganaderas.
        </p>

        <h2>2. Funcionalidades</h2>
        <p>
            GanTek permite gestionar información de fincas,
            lotes, ganado, ordeños, vacunaciones, tareas
            y reportes relacionados con la producción ganadera.
        </p>

        <h2>3. Registro y cuentas</h2>
        <p>
            Los usuarios deben proporcionar información
            correcta al registrarse y mantener la
            confidencialidad de sus credenciales.
        </p>
        <p>
            GanTek puede permitir el registro o acceso
            mediante correo electrónico, Google y Facebook,
            según la disponibilidad de dichos servicios.
        </p>

        <h2>4. Responsabilidades del usuario</h2>
        <p>
            El usuario es responsable de la exactitud
            de los datos que registra, del uso autorizado
            de su cuenta y de respetar los derechos de
            otras personas.
        </p>

        <h2>5. Uso permitido</h2>
        <p>
            GanTek debe utilizarse para fines legítimos
            relacionados con la gestión ganadera.
            Se prohíbe intentar acceder sin autorización
            a cuentas, información o componentes del sistema.
        </p>

        <h2>6. Licencia de uso</h2>
        <p>
            Salvo que exista un acuerdo escrito diferente,
            el acceso al servicio otorga al usuario una
            licencia limitada, no exclusiva, no transferible
            y revocable para utilizar sus funcionalidades.
        </p>
        <p>
            Esta autorización no implica la transferencia
            de derechos sobre el código fuente, los diseños
            o los demás elementos del software.
        </p>

        <h2>7. Disponibilidad del servicio</h2>
        <p>
            GanTek puede requerir mantenimiento,
            actualizaciones o interrupciones temporales.
            La disponibilidad continua no está garantizada.
        </p>

        <h2>8. Información y reportes</h2>
        <p>
            Los reportes, recomendaciones y análisis
            generados por el sistema dependen de la
            información disponible.
        </p>
        <p>
            El usuario debe verificar los resultados
            antes de utilizarlos para tomar decisiones
            operativas, sanitarias o económicas.
        </p>

        <h2>9. Protección de datos</h2>
        <p>
            El tratamiento de datos personales se describe
            en nuestra
            <a href="{{ route('legal.privacidad') }}">
                Política de privacidad
            </a>.
        </p>

        <h2>10. Suspensión de cuentas</h2>
        <p>
            El acceso podrá restringirse cuando existan
            incumplimientos de estos términos o riesgos
            para la seguridad del servicio, conforme
            a las condiciones y procedimientos aplicables.
        </p>

        <h2>11. Cambios en los términos</h2>
        <p>
            Los términos podrán actualizarse cuando
            cambien las funcionalidades o las condiciones
            de operación del servicio.
        </p>

        <h2>12. Contacto</h2>
        <p>
            Para consultas relacionadas con GanTek:
            <a href="mailto:alfredo163217@gmail.com">
                alfredo163217@gmail.com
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
