<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tably - @yield('title','Dashboard')</title>
    @vite(['resources/css/app.css'])
    @yield('styles')
</head>
<body>
    <header style="background:var(--brand-2);color:#fff;padding:.6rem 1rem;display:flex;justify-content:space-between;align-items:center">
        <div style="display:flex;gap:.6rem;align-items:center">
            <img src="/images/logo.svg" alt="Tably" style="height:36px" />
            <strong>Tably</strong>
        </div>

        <div>
            @auth
                <span style="margin-right:1rem">{{ auth()->user()->phone ?? auth()->user()->email }}</span>
                <form method="POST" action="{{ route('logout') }}" style="display:inline">
                    @csrf
                    <button class="btn" type="submit">Cerrar sesión</button>
                </form>
            @endauth
        </div>
    </header>

    <div class="container">
        @yield('content')
    </div>

    @vite(['resources/js/app.js'])
    @yield('scripts')
</body>
</html>
