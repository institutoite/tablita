<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tably - @yield('title','Dashboard')</title>
    @vite(['resources/css/app.css','resources/css/dashboard.css'])
    @yield('styles')
</head>
<body>
    <header style="background:var(--brand-2);color:#fff;padding:.6rem 1rem;display:flex;justify-content:space-between;align-items:center">
        <div style="display:flex;gap:.6rem;align-items:center">
            <img src="/images/logo.svg" alt="Tably" style="height:36px" />
            <strong>Tably</strong>
        </div>

        <div style="display:flex;gap:1rem;align-items:center">
            @auth
                <a href="{{ route('profile.show') }}" title="Perfil" style="display:inline-flex;align-items:center;gap:.5rem;color:#fff;text-decoration:none">
                    <img src="{{ auth()->user()->avatar_url ?? asset('images/avatar.svg') }}" alt="Avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.7)" />
                    <span style="display:inline-block;max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ auth()->user()->nickname ?? auth()->user()->phone ?? auth()->user()->email }}</span>
                </a>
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

    @vite(['resources/js/app.js','resources/js/dashboard.js'])
    @yield('scripts')
</body>
</html>
