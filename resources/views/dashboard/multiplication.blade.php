@extends('layouts.app')

@section('content')
<div class="dashboard-wrap focus">
    <!-- Botón flotante para mostrar menú -->
    <button id="practice-menu-toggle" class="fab" aria-label="Mostrar menú">☰</button>

    <!-- Cajón lateral (drawer) oculto por defecto -->
    <aside id="practice-drawer" class="drawer" aria-hidden="true">
        <div class="drawer-header">
            <img src="/images/logo.svg" alt="Tably" class="brand-logo" />
            <button id="practice-menu-close" class="drawer-close" aria-label="Cerrar">×</button>
        </div>
        <nav class="menu">
            <ul>
                <li class="menu-section">Juegos</li>
                <li><a href="{{ route('dashboard') }}">Volver al panel</a></li>
            </ul>
        </nav>
    </aside>
    <div id="drawer-backdrop" class="drawer-backdrop" hidden></div>

    <main class="main">
        <h1>Practicar tablas</h1>

        <div id="activity" data-tables='@json($tables)' data-submit-url="{{ route('dashboard.multiplication.submit') }}" data-target="{{ $target }}" data-timed="{{ $timed ? 1 : 0 }}" data-per-ms="{{ $perMs }}">
            <div id="question" class="question">Cargando...</div>
            <div id="timer" class="timer" hidden>10.0s</div>
            <div id="choices" class="choices"></div>
            <div id="status" class="status"></div>
            <div id="progress" class="progress"></div>
            <div class="controls">
                <a href="{{ route('dashboard') }}" class="btn">Volver</a>
                <button id="skip" class="btn primary" type="button">Siguiente</button>
                <button id="finish" class="btn" type="button">Terminar</button>
                <button id="reset" class="btn" type="button">Reiniciar</button>
            </div>
            <div id="summary" class="summary" hidden></div>
        </div>
    </main>
</div>

@endsection

@section('styles')
    @vite('resources/css/dashboard.css')
@endsection

@section('scripts')
    @vite('resources/js/dashboard.js')
@endsection
