<!doctype html>
<html lang="es-MX">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="GanTek, tecnología ganadera inteligente en Chiapas">
    <title>GanTek | Tu ganado, en buenas manos</title>
    <link rel="icon" href="{{ asset('landing/assets/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('landing/css/styles.css') }}">
    <script defer src="{{ asset('landing/js/main.js') }}"></script>
</head>

<body>
    <div id="cookie-notice" class="cookie-notice" role="region" aria-label="Aviso de cookies" hidden>
        <p>Usamos cookies necesarias para mantener tu sesión y proteger tu cuenta. Consulta nuestro <a
                href="{{ route('privacidad') }}">aviso de privacidad</a>.</p>
        <button class="btn" id="cookie-notice-dismiss" type="button">Entendido</button>
    </div>
    <header class="header">
        <nav class="wrap nav"><a class="brand" href="{{ route('inicio') }}"><img
                    src="{{ asset('landing/assets/logo.svg') }}" alt="GanTek"></a><button class="menu"
                aria-controls="links" aria-expanded="false">Menú ☰</button>
            <div id="links"><a href="#inicio">Inicio</a><a href="#planes">Planes</a><a href="#funciones">Funciones</a><a
                    href="#tecnologia">Tecnología</a><a href="#app">Aplicación</a><a href="#equipo">Nosotros</a><a
                    href="#contacto">Contacto</a><a class="btn" href="{{ route('login') }}">Iniciar sesión ↗</a>
            </div>
        </nav>
    </header>
    <main>
        <section id="inicio" class="hero">
            <div class="wrap hero-inner">
                <div>
                    <p class="eyebrow">TECNOLOGÍA GANADERA INTELIGENTE</p>
                    <h1>Tu ganado,<br><em>en buenas manos.</em></h1>
                    <p>Organiza tu finca, controla la producción lechera y cuida la salud de tu ganado con una
                        plataforma diseñada para el campo.</p>
                    <div class="actions"><a class="btn light" href="{{ route('login') }}">Acceder a GanTek ↗</a><a
                            class="btn outline" href="#funciones">Conocer funciones</a></div>
                </div>
            </div>
        </section>
        <div class="wrap highlights">
            <div><b>Web + Android</b><small>Gestión en campo y oficina</small></div>
            <div><b>Inteligencia artificial</b><small>Asistencia con Claude</small></div>
            <div><b>Chiapas, México</b><small>Enfoque ganadero regional</small></div>
            <div><b>Versión 1.0.0</b><small>Desarrollado por SAMJ TECH</small></div>
        </div>
        <section id="planes" class="wrap section" aria-labelledby="planes-titulo">
            <h2 id="planes-titulo">Elige tu plan</h2>
            <div class="plans-grid">
                <article class="plan-card">
                    <h3>Gratis</h3>
                    <p class="plan-price">$0 MXN</p>
                    <p>Organiza tu rancho y lleva el control diario de tu ganado.</p>
                    <ul>
                        <li>Hasta 10 animales</li>
                        <li>Hasta 2 lotes</li>
                        <li>1 finca</li>
                    </ul>
                    <a class="btn" href="{{ auth()->check() ? route('dashboard') : route('login', ['plan' => 'gratis']) }}">Empezar gratis</a>
                </article>
                <article class="plan-card plan-premium">
                    <h3>Premium</h3>
                    <p class="plan-price">${{ number_format((float) config('services.mercado_pago.monthly_price'), 2) }} MXN al mes</p>
                    <p>Gestiona tu rancho con registros de ganado, lotes y fincas sin límite.</p>
                    <ul>
                        <li>Ganado, lotes y fincas sin límite</li>
                        <li>Control de producción y reportes</li>
                    </ul>
<a class="btn" href="{{ app(\App\Services\MercadoPagoSubscriptionService::class)->publicCheckoutUrl() ?? (app()->isLocal() ? 'https://mpago.la/2Q2EP4T' : null) ?? (auth()->check() ? route('subscription.show') : route('login', ['plan' => 'premium'])) }}">Elegir Premium</a>                </article>
            </div>
        </section>
        <section id="funciones" class="wrap section">
            <p class="eyebrow">SOLUCIONES PARA EL CAMPO</p>
            <h2>Todo lo esencial para tu finca.</h2>
            <p class="intro">Centraliza tus registros y consulta información relevante para la gestión diaria.</p>
            <div class="filters" aria-label="Filtrar funciones"><button class="chip active" data-filter="all"
                    aria-pressed="true">Todas</button><button class="chip" data-filter="gestion"
                    aria-pressed="false">Gestión</button><button class="chip" data-filter="tecnologia"
                    aria-pressed="false">Tecnología</button></div>
            <div class="feature-grid">
                <article class="feature" data-category="gestion">
                    <div><span class="feature-icon" aria-hidden="true">▦</span>
                        <h3>Gestión de fincas y lotes</h3>
                        <p>Organiza tus unidades de producción y distribuye los animales por lotes.</p><button
                            class="text-btn" data-preview="{{ asset('landing/assets/web.webp') }}"
                            data-caption="Gestión de fincas y lotes">Ver pantalla ↗</button>
                    </div><img loading="lazy" src="{{ asset('landing/assets/web.webp') }}"
                        alt="Pantalla de Gestión de fincas y lotes">
                </article>
                <article class="feature" data-category="gestion">
                    <div><span class="feature-icon" aria-hidden="true">◎</span>
                        <h3>Registro de ganado</h3>
                        <p>Consulta aretes, razas, pesos y estado de tus bovinos.</p><button class="text-btn"
                            data-preview="{{ asset('landing/assets/ganado.webp') }}"
                            data-caption="Registro de ganado">Ver pantalla ↗</button>
                    </div><img loading="lazy" src="{{ asset('landing/assets/ganado.webp') }}"
                        alt="Pantalla de Registro de ganado">
                </article>
                <article class="feature" data-category="gestion">
                    <div><span class="feature-icon" aria-hidden="true">◈</span>
                        <h3>Producción lechera</h3>
                        <p>Registra ordeños y consulta indicadores de producción.</p><button class="text-btn"
                            data-preview="{{ asset('landing/assets/mobile.webp') }}"
                            data-caption="Producción lechera">Ver pantalla ↗</button>
                    </div><img loading="lazy" src="{{ asset('landing/assets/mobile.webp') }}"
                        alt="Pantalla de Producción lechera">
                </article>
                <article class="feature" data-category="gestion">
                    <div><span class="feature-icon" aria-hidden="true">✚</span>
                        <h3>Salud animal</h3>
                        <p>Administra vacunas, veterinarios y alertas sanitarias.</p><button class="text-btn"
                            data-preview="{{ asset('landing/assets/web.webp') }}" data-caption="Salud animal">Ver
                            pantalla ↗</button>
                    </div><img loading="lazy" src="{{ asset('landing/assets/web.webp') }}"
                        alt="Pantalla de Salud animal">
                </article>
                <article class="feature" data-category="tecnologia">
                    <div><span class="feature-icon" aria-hidden="true">✧</span>
                        <h3>Asistente inteligente</h3>
                        <p>Consulta producción, vacunas y tareas con asistencia de Claude.</p><button class="text-btn"
                            data-preview="{{ asset('landing/assets/ia.webp') }}"
                            data-caption="Asistente inteligente">Ver pantalla ↗</button>
                    </div><img loading="lazy" src="{{ asset('landing/assets/ia.webp') }}"
                        alt="Pantalla de Asistente inteligente">
                </article>
            </div>
        </section>
        <section class="wrap">
            <div class="banner">
                <div>
                    <p class="eyebrow">DEL CAMPO A LA INFORMACIÓN</p>
                    <h2>Decisiones basadas en tus registros.</h2>
                    <p>Consulta animales activos, vacunas próximas y alertas de baja producción desde el panel web.</p>
                    <a class="btn light" href="{{ route('login') }}">Explorar plataforma ↗</a>
                </div><button class="preview" data-preview="{{ asset('landing/assets/web.webp') }}"
                    data-caption="Panel web de GanTek"><img src="{{ asset('landing/assets/web.webp') }}"
                        alt="Panel web real de GanTek"></button>
            </div>
        </section>
        <section id="tecnologia" class="wrap section split">
            <div>
                <p class="eyebrow">ECOSISTEMA GANTEK</p>
                <h2>La tecnología al servicio de tu ganadería.</h2>
                <p>Consulta y organiza la información de tu ganado desde la computadora o tu teléfono. Algunas funciones
                    de la aplicación móvil permiten guardar registros en el dispositivo y sincronizarlos.</p>
                <div class="benefits">
                    <div><b>01 · Organización</b>
                        <p>Fincas, lotes, ganado y actividades.</p>
                    </div>
                    <div><b>02 · Asistencia</b>
                        <p>Consultas con inteligencia artificial.</p>
                    </div>
                    <div><b>03 · Seguimiento</b>
                        <p>Producción, vacunas y agenda.</p>
                    </div>
                    <div><b>04 · Acceso</b>
                        <p>Consulta tus registros desde la web y la aplicación móvil.</p>
                    </div>
                </div>
            </div><button class="preview tech-image" data-preview="{{ asset('landing/assets/login.webp') }}"
                data-caption="Acceso a GanTek Web"><img src="{{ asset('landing/assets/login.webp') }}"
                    alt="Inicio de sesión real de GanTek"></button>
        </section>
        <section id="app" class="soft">
            <div class="wrap section split">
                <div>
                    <p class="eyebrow">GANTEK MÓVIL · ANDROID</p>
                    <h2>Tu finca, donde tú estés.</h2>
                    <p>Consulta tus registros, identifica animales y organiza actividades desde tu teléfono.</p>
                    <p>Versión 1.0.0 · Acceso con correo y Google.</p><button class="btn" id="apk"
                        type="button">Descargar aplicación</button>
                    <p id="apk-status" class="small" role="status">La descarga se habilitará al publicar la APK.
                    </p>
                    <div class="actions"><button class="chip" id="prev"
                            aria-label="Captura anterior">←</button><button class="chip" id="next"
                            aria-label="Captura siguiente">→</button><span id="slide-label" aria-live="polite">Ganado
                            registrado · 1 de 3</span></div>
                </div>
                <div class="phone"><button class="preview" id="phone-preview"
                        data-preview="{{ asset('landing/assets/ganado.webp') }}"
                        data-caption="Ganado registrado"><img id="phone-image"
                            src="{{ asset('landing/assets/ganado.webp') }}" alt="Ganado registrado"></button></div>
            </div>
        </section>
        <section id="equipo" class="wrap section">
            <p class="eyebrow">QUIÉNES SOMOS</p>
            <h2>Conoce al equipo SAMJ TECH.</h2>
            <p class="intro">Estudiantes de Ingeniería en Desarrollo y Gestión de Software de la Universidad
                Tecnológica de la Selva.</p><img class="company-logo"
                src="{{ asset('landing/assets/samjtech.svg') }}" alt="SAMJ TECH">
            <div class="team">
                <article>
                    <div class="avatar">AT</div>
                    <h3>Alfredo Ton Gómez</h3>
                    <p>Scrum Master</p>
                </article>
                <article>
                    <div class="avatar">SG</div>
                    <h3>Sherlyn Guillén Mérida</h3>
                    <p>Tester</p>
                </article>
                <article>
                    <div class="avatar">MG</div>
                    <h3>Miriam Janneth Gómez Aguila</h3>
                    <p>Desarrolladora</p>
                </article>
                <article>
                    <div class="avatar">JG</div>
                    <h3>Joan Sebastian Gómez Hernandé</h3>
                    <p>Desarrollador</p>
                </article>
            </div>
        </section>
        <section class="soft" id="documentos">
            <div class="wrap section">
                <p class="eyebrow">TRANSPARENCIA Y SEGURIDAD</p>
                <h2>Documentación de GanTek.</h2>
                <div class="docs">
                    <article><span class="feature-icon">▤</span>
                        <h3>Aviso de privacidad</h3>
                        <p>Tratamiento y confidencialidad de la información.</p><a
                            href="{{ route('privacidad') }}">Consultar documento</a>
                    </article>
                    <article><span class="feature-icon">▤</span>
                        <h3>Términos y condiciones</h3>
                        <p>Condiciones de acceso y uso del sistema.</p><a href="{{ route('terminos') }}">Consultar
                            documento</a>
                    </article>
                    <article><span class="feature-icon">▤</span>
                        <h3>Permisos de la aplicación</h3>
                        <p>Permisos y justificación de uso.</p><a href="{{ route('permisos') }}">Consultar
                            documento</a>
                    </article>
                </div>
            </div>
        </section>
        <section id="contacto" class="wrap section split">
            <div>
                <p class="eyebrow">CONTACTO</p>
                <h2>Estamos para ayudarte.</h2>
                <p>Para consultas sobre GanTek, escribe al equipo SAMJ TECH.</p><a
                    href="mailto:contacto.gantek@gmail.com">contacto.gantek@gmail.com</a>
                <p>Ocosingo, Chiapas · México</p>
            </div>
            <form id="contact-form" class="contact-form" action="{{ route('contacto.store') }}" method="POST">
                @csrf
                <h3>Envíanos un mensaje</h3>
                <p class="contact-intro">Completa los campos y nos pondremos en contacto contigo.</p>
                <label>Nombre<input name="nombre" required minlength="2" maxlength="100"
                        pattern="[\p{L}\p{M}]+([ .'’\-]+[\p{L}\p{M}]+)*"
                        title="Escribe tu nombre sin números ni símbolos especiales." autocomplete="name"
                        placeholder="Ej. María Gómez" value="{{ old('nombre') }}"></label><label>Correo
                    electrónico<input type="email" name="correo" required maxlength="254" autocomplete="email"
                        placeholder="Ej. maria@ejemplo.com" value="{{ old('correo') }}"></label><label>Mensaje
                    <textarea name="mensaje" required maxlength="1500" rows="4"
                        placeholder="Ej. Me gustaría conocer más sobre GanTek.">{{ old('mensaje') }}</textarea>
                </label><button class="btn" type="submit">Enviar mensaje ↗</button>
                @if (session('contact_status'))
                    <div id="form-status" class="contact-alert contact-alert-success" role="alert" tabindex="-1">
                        {{ session('contact_status') }}</div>
                @endif
                @if ($errors->any())
                    <div id="contact-errors" class="contact-alert contact-alert-error" role="alert"
                        tabindex="-1">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div id="contact-feedback" class="contact-alert contact-alert-error" role="alert" tabindex="-1"
                    hidden></div>
            </form>
            <dialog id="contact-success" aria-labelledby="contact-success-title"
                aria-describedby="contact-success-message">
                <div class="contact-success-icon" aria-hidden="true">✓</div>
                <h3 id="contact-success-title">Mensaje enviado</h3>
                <p id="contact-success-message">Gracias por comunicarte con nosotros.</p>
                <button class="btn" type="button" id="contact-success-close">Entendido</button>
            </dialog>
        </section>
    </main>
    <footer>
        <div class="wrap footer">
            <div><img src="{{ asset('landing/assets/logo.svg') }}" alt="GanTek">
                <p>Tu ganado, en buenas manos.</p>
            </div>
            <div><b>Explorar</b><a href="#funciones">Funciones</a><a href="#equipo">Equipo</a><a
                    href="#app">Aplicación</a></div>
            <div><b>Legal</b><a href="{{ route('privacidad') }}">Privacidad</a><a
                    href="{{ route('terminos') }}">Términos</a><a href="{{ route('permisos') }}">Permisos</a></div>
            <div><b>SAMJ TECH</b><a href="mailto:contacto.gantek@gmail.com">Contacto</a>
                <p>© <span id="year">2026</span> GanTek</p>
            </div>
        </div>
    </footer>
    <dialog id="gallery"><button class="close" aria-label="Cerrar imagen">×</button><img id="gallery-image"
            alt="">
        <p id="gallery-caption"></p>
    </dialog><button id="top" class="top" aria-label="Volver arriba" hidden>↑</button>
</body>

</html>
