@extends('layouts.app')

@section('title', $section->title)

@section('styles')
<style>
.hero{background:linear-gradient(135deg, var(--brand-1, #26baa5), var(--brand-2, #375f7a));color:#fff;border-radius:10px;padding:1rem 1.2rem;margin-bottom:1rem}
.hero h1{margin:.2rem 0;font-size:clamp(1.4rem,3.6vw,1.9rem)}
.content{background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:1rem}
.actions{margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap}
.btn{display:inline-block;padding:.5rem .9rem;border-radius:6px;border:1px solid #ccc;background:#fff;color:#333;text-decoration:none}
.btn.primary{background:var(--brand-1,#26baa5);color:#fff;border-color:transparent}
.btn.ghost{border-color:#375f7a;color:#375f7a;background:#fff}
</style>
@endsection

@section('content')
    <div class="hero">
        <h1>{{ $section->title }}</h1>
        <p style="margin:0.2rem 0 0 0; opacity:.95">{{ $section->desc }}</p>
    </div>

    <div class="content">
        @if ($section->slug === 'aprende-tablas')
            <p>Para comenzar a jugar, inicia sesión y abre la actividad de multiplicación. Podrás elegir tablas, ver tu progreso y activar el modo con tiempo.</p>
            <div class="actions">
                @auth
                    <a class="btn primary" href="{{ route('dashboard.multiplication') }}">Empezar a jugar</a>
                    <a class="btn" href="{{ route('dashboard') }}">Preferencias</a>
                @else
                    <a class="btn primary" href="{{ route('login.phone.password.show') }}">Iniciar sesión</a>
                    <a class="btn ghost" href="{{ route('register.phone.show') }}">Registrarse</a>
                @endauth
            </div>
        @else
            <p>Esta sección contiene información y recursos. Si te interesa, puedes registrarte o iniciar sesión para recibir novedades y acceso a contenidos específicos.</p>
            <div class="actions">
                @guest
                    <a class="btn primary" href="{{ route('register.phone.show') }}">Registrarse</a>
                    <a class="btn" href="{{ route('login.phone.password.show') }}">Iniciar sesión</a>
                @else
                    <a class="btn primary" href="{{ route('dashboard') }}">Ir al sistema</a>
                @endguest
            </div>
        @endif
    </div>
@endsection
