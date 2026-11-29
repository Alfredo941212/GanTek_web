
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GanTek - Recuperar contraseña</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #f5f7f4;
        }

        /* Contenedor principal */
        .recovery-container {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            padding: 40px 20px;
        }

        /* Imagen de ondas verdes */
        .background-waves {
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            height: 65%;
            background-image: url("{{ asset('images/ondas-verdes.png') }}");
            background-repeat: no-repeat;
            background-position: center bottom;
            background-size: 100% 100%;
            pointer-events: none;
            opacity: 0.85;
            z-index: 0;
        }

        /* Tarjeta de recuperación */
        .recovery-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 460px;
            padding: 38px;
            background-color: rgba(255, 255, 255, 0.97);
            border: 1px solid #e1e9df;
            border-radius: 24px;
            box-shadow: 0 15px 45px rgba(22, 89, 74, 0.12);
        }

        /* Nombre de GanTek */
        .brand-name {
            font-size: 34px;
            font-weight: 750;
            letter-spacing: 1px;
            color: #16594a;
            text-align: center;
        }

        .brand-subtitle {
            font-size: 10px;
            letter-spacing: 2px;
            color: #668379;
            text-align: center;
            margin-top: 4px;
            margin-bottom: 26px;
        }

        /* Icono de seguridad */
        .security-icon {
            width: 76px;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            background-color: #edf5e8;
            border: 1px solid #dcebd5;
            border-radius: 50%;
            color: #216b4d;
        }

        .recovery-title {
            font-size: 23px;
            font-weight: 700;
            color: #174e40;
            text-align: center;
            margin-bottom: 10px;
        }

        .recovery-description {
            font-size: 14px;
            line-height: 1.7;
            color: #718078;
            text-align: center;
            margin-bottom: 28px;
        }

        /* Etiqueta del correo */
        .input-label {
            display: block;
            color: #344b40;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .input-container {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #739184;
            pointer-events: none;
        }

        /* Campo de correo */
        .email-input {
            width: 100%;
            padding: 14px 14px 14px 44px;
            font-size: 14px;
            color: #344b40;
            background-color: #fafcf9;
            border: 1px solid #d6e1d5;
            border-radius: 10px;
            outline: none;
            transition: all 0.2s ease;
        }

        .email-input::placeholder {
            color: #96a19b;
        }

        .email-input:focus {
            border-color: #43835c;
            box-shadow: 0 0 0 4px rgba(67, 131, 92, 0.12);
            background-color: #ffffff;
        }

        /* Botón de recuperación */
        .recovery-button {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 14px 12px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #16594a, #32834f);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .recovery-button:hover {
            background: linear-gradient(135deg, #104638, #246b40);
            box-shadow: 0 6px 16px rgba(22, 89, 74, 0.22);
            transform: translateY(-2px);
        }

        .recovery-button:active {
            transform: translateY(0);
        }

        .recovery-button:focus-visible,
        .back-link:focus-visible {
            outline: 3px solid #95c749;
            outline-offset: 4px;
        }

        /* Separador */
        .separator {
            width: 100%;
            height: 1px;
            background-color: #e6ece5;
            margin: 26px 0 22px;
        }

        /* Regresar al inicio de sesión */
        .back-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #216b4d;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: #123f32;
            text-decoration: underline;
        }

        /* Texto inferior */
        .footer-text {
            position: relative;
            z-index: 1;
            color: #16594a;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 2px;
            text-align: center;
            margin-top: 30px;
        }

        /* Adaptación para dispositivos móviles */
        @media (max-width: 600px) {
            .recovery-container {
                padding: 25px 16px;
            }

            .recovery-card {
                padding: 28px 22px;
                border-radius: 20px;
            }

            .brand-name {
                font-size: 30px;
            }

            .recovery-title {
                font-size: 21px;
            }

            .background-waves {
                height: 45%;
                background-size: cover;
            }

            .footer-text {
                font-size: 9px;
                letter-spacing: 1px;
            }

            .security-icon {
                width: 65px;
                height: 65px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                transition: none !important;
            }

            .recovery-button:hover {
                transform: none;
            }
        }
    </style>
</head>

<body>

    <main class="recovery-container">

        <!-- Fondo decorativo -->
        <div class="background-waves" aria-hidden="true"></div>

        <!-- Tarjeta principal -->
        <div class="recovery-card">

            <!-- Identidad de GanTek -->
            <h1 class="brand-name">
                GanTek
            </h1>

            <p class="brand-subtitle">
                TECNOLOGÍA GANADERA INTELIGENTE
            </p>

            <!-- Icono de candado -->
            <div class="security-icon" aria-hidden="true">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="34"
                    height="34"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    stroke-linecap="round"
                    stroke-linejoin="round">

                    <rect x="4" y="11" width="16" height="11" rx="2"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    <circle cx="12" cy="16" r="1"/>
                    <path d="M12 17v2"/>

                </svg>

            </div>

            <!-- Título -->
            <h2 class="recovery-title">
                Recuperar contraseña
            </h2>

            <p class="recovery-description">
                Ingresa el correo electrónico asociado a tu cuenta
                y te enviaremos las instrucciones para restablecer
                tu contraseña.
            </p>

            {{-- Mensaje después de solicitar la recuperación --}}
            @if (session('status'))

                <div
                    role="status"
                    class="bg-green-50 border border-green-200
                           text-green-800 px-4 py-3 rounded-xl
                           mb-5 text-sm">

                    {{ session('status') }}

                </div>

            @endif

            {{-- Errores de validación --}}
            @if ($errors->any())

                <div
                    role="alert"
                    class="bg-red-50 border border-red-200
                           text-red-700 px-4 py-3 rounded-xl mb-5">

                    <ul class="list-disc list-inside text-sm">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif

            <!-- Formulario de recuperación -->
            <form action="{{ route('password.email') }}" method="POST">

                @csrf

                <div class="mb-6">

                    <label for="email" class="input-label">
                        Correo electrónico
                    </label>

                    <div class="input-container">

                        <!-- Icono de correo -->
                        <span class="input-icon" aria-hidden="true">

                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                width="19"
                                height="19"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round">

                                <rect x="2" y="4" width="20" height="16" rx="3"/>
                                <path d="m2 6 10 7L22 6"/>

                            </svg>

                        </span>

                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            maxlength="255"
                            autocomplete="email"
                            placeholder="ejemplo@correo.com"
                            class="email-input"
                            required
                            autofocus
                        >

                    </div>

                </div>

                <!-- Botón de envío -->
                <button type="submit" class="recovery-button">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <path d="m22 2-7 20-4-9-9-4Z"/>
                        <path d="M22 2 11 13"/>

                    </svg>

                    Enviar enlace de recuperación

                </button>

            </form>

            <div class="separator"></div>

            <!-- Volver al inicio de sesión -->
            <div class="text-center">

                <a href="{{ route('login') }}" class="back-link">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="17"
                        height="17"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <path d="m12 19-7-7 7-7"/>
                        <path d="M5 12h14"/>

                    </svg>

                    Volver a iniciar sesión

                </a>

            </div>

        </div>

        <!-- Pie de página -->
        <footer class="footer-text">
            &copy; {{ date('Y') }} GANTEK · TECNOLOGÍA GANADERA
        </footer>

    </main>

</body>
</html>
