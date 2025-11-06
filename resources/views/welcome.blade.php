<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tably</title>
    @vite(['resources/css/app.css','resources/css/landing.css'])
</head>
<body>
    <header class="site-header">
        <div class="nav-wrap">
            <a href="#inicio" class="brand"><img src="/images/logo.svg" alt="Tably"/> <span>Tably</span></a>
            <nav class="menu">
                <a href="#inicio">Inicio</a>
                <a href="#caracteristicas">Características</a>
                <a href="#secciones">Secciones</a>
                <a href="#contacto">Contacto</a>
            </nav>
            <div class="cta">
                @auth
                    <a class="btn" href="{{ route('dashboard') }}">Ir al sistema</a>
                @else
                    <a class="btn" href="{{ route('register.phone.show') }}">Registrarse</a>
                    <a class="btn primary" href="{{ route('login.phone.password.show') }}">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        <section id="inicio" class="hero section reveal">
            <div>
                <h1>Aprende multiplicando, jugando y midiendo tu progreso</h1>
                <p class="lead">Sesiones ágiles, opciones grandes, resumen de resultados y modo con tiempo. Todo con tus colores y estilo.</p>
                <div class="cta" style="margin-top:.6rem">
                    @auth
                        <a class="btn primary" href="{{ route('dashboard.multiplication') }}">Empezar a jugar</a>
                        <a class="btn" href="{{ route('dashboard') }}">Ver preferencias</a>
                    @else
                        <a class="btn primary" href="{{ route('login.phone.password.show') }}">Iniciar sesión</a>
                        <a class="btn" href="{{ route('register.phone.show') }}">Registrarse</a>
                    @endauth
                </div>
            </div>
            <div class="art">
                <img src="/images/hero-illustration.svg" alt="Ilustración Tably">
            </div>
        </section>

        <section id="caracteristicas" class="section reveal">
            <h2>Características</h2>
            <div class="features">
                <div class="feature-card"><h3>Aprende jugando</h3><p>Preguntas claras, opciones grandes y feedback inmediato.</p></div>
                <div class="feature-card"><h3>Modo con tiempo</h3><p>Elige segundos por pregunta y aumenta el reto.</p></div>
                <div class="feature-card"><h3>Tu avance</h3><p>Resumen por sesión: aciertos, errores, tiempos y tablas.</p></div>
                <div class="feature-card"><h3>Preferencias</h3><p>Selecciona qué tablas practicar y guarda tu configuración.</p></div>
            </div>
        </section>

        <section id="secciones" class="section reveal">
            <h2>Secciones</h2>
            <div class="catalog">
                <a href="{{ route('sections.show','aprende-tablas') }}"><h3>Aprende la tabla jugando</h3><p>Practica y mejora cada día.</p></a>
                <a href="{{ route('sections.show','necesitas-clases') }}"><h3>¿Necesitas clases?</h3><p>Clases personalizadas y flexibles.</p></a>
                <a href="{{ route('sections.show','apoyo-escolar') }}"><h3>Apoyo escolar</h3><p>Refuerzo de materias y tareas.</p></a>
                <a href="{{ route('sections.show','programacion') }}"><h3>Clases de programación</h3><p>Desde cero a proyectos reales.</p></a>
                <a href="{{ route('sections.show','preuniversitarios') }}"><h3>Clases preuniversitarios</h3><p>Prepárate para ingresar.</p></a>
                <a href="{{ route('sections.show','robotica') }}"><h3>Clases de robótica</h3><p>Construye y programa robots.</p></a>
                <a href="{{ route('sections.show','contenido-redes') }}"><h3>Contenido para redes</h3><p>Crea contenido atractivo.</p></a>
                <a href="{{ route('sections.show','ajedrez') }}"><h3>Ajedrez</h3><p>Estrategia y táctica.</p></a>
                <a href="{{ route('sections.show','becas-cre') }}"><h3>Becas CRE</h3><p>Información y preparación.</p></a>
                <a href="{{ route('sections.show','tareas') }}"><h3>Prácticos o tareas</h3><p>Resolución acompañada.</p></a>
                <a href="{{ route('sections.show','dibujos') }}"><h3>Dibujos</h3><p>Creatividad y técnica.</p></a>
                <a href="{{ route('sections.show','proyectos-robotica') }}"><h3>Proyectos de robótica</h3><p>De la idea al prototipo.</p></a>
                <a href="{{ route('sections.show','experimentos') }}"><h3>Experimentos</h3><p>Ciencia divertida.</p></a>
                <a href="{{ route('sections.show','bth') }}"><h3>BTH</h3><p>Recursos para BTH.</p></a>
            </div>
        </section>

        <section id="contacto" class="section reveal">
            <h2>Contacto</h2>
            <div class="contact">
                <div class="card">
                    <p>¿Te interesa alguna sección? Regístrate o inicia sesión para más detalles y acceso.</p>
                    <div class="cta" style="margin-top:.6rem">
                        @guest
                            <a class="btn" href="{{ route('register.phone.show') }}">Registrarse</a>
                            <a class="btn primary" href="{{ route('login.phone.password.show') }}">Iniciar sesión</a>
                        @else
                            <a class="btn primary" href="{{ route('dashboard') }}">Ir al sistema</a>
                        @endguest
                    </div>
                </div>
                <div class="card">
                    <p>Puedes revisar más información en las secciones o escribirnos desde la app. Próximamente: formulario de contacto.</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="foot-wrap">
            <span>Tably • {{ date('Y') }}</span>
            <nav class="menu">
                <a href="#inicio">Inicio</a>
                <a href="#secciones">Secciones</a>
                <a href="#contacto">Contacto</a>
            </nav>
        </div>
    </footer>

    @vite(['resources/js/app.js','resources/js/landing.js'])
</body>
</html>
