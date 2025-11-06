@extends('layouts.app')

@section('content')
<div class="dashboard-wrap">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="/images/logo.svg" alt="Tably" class="brand-logo" />
            <button id="sidebar-toggle" class="sidebar-toggle">☰</button>
        </div>

        <nav class="menu">
            <ul>
                <li class="menu-section">Juegos</li>
                <li><a href="{{ route('dashboard.multiplication') }}">Tabla de multiplicar</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Botón flotante para abrir menú en móvil -->
    <button id="practice-menu-toggle" class="fab" aria-label="Mostrar menú" title="Menú">☰</button>

    <!-- Cajón de navegación reutilizable en móvil -->
    <aside id="practice-drawer" class="drawer" aria-hidden="true">
        <div class="drawer-header">
            <strong>Menú</strong>
            <button id="practice-menu-close" class="drawer-close" aria-label="Cerrar">×</button>
        </div>
        <nav class="menu">
            <ul>
                <li class="menu-section">Juegos</li>
                <li><a href="{{ route('dashboard') }}">Panel</a></li>
                <li><a href="{{ route('dashboard.multiplication') }}">Tabla de multiplicar</a></li>
            </ul>
        </nav>
    </aside>
    <div id="drawer-backdrop" class="drawer-backdrop" hidden></div>

    <main class="main">
        <h1 style="text-align:center;">Panel de usuario</h1>

        @if(session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        <section class="preferences">
            <h2>Selecciona las tablas para practicar</h2>
            <form method="POST" action="{{ route('dashboard.practice.save') }}">
                @csrf
                <div class="tables-grid">
                    @for($i = 1; $i <= 11; $i++)
                        <label class="table-choice">
                            <input type="checkbox" name="tables[]" value="{{ $i }}" {{ in_array($i, $selected) ? 'checked' : '' }} />
                            {{ $i }}
                        </label>
                    @endfor
                </div>
                <div style="margin-top:1rem;display:flex;align-items:center;gap:.6rem">
                    <label style="display:flex;align-items:center;gap:.4rem">
                        <input type="checkbox" name="timed" value="1" {{ !empty($timed) ? 'checked' : '' }} />
                        Modo con tiempo (10s por pregunta)
                    </label>
                    <label style="display:flex;align-items:center;gap:.4rem">
                        Tiempo por pregunta:
                        <select name="time_per_question" class="select">
                            @php $curSeconds = (isset($perMs) ? intdiv($perMs,1000) : 10); @endphp
                            @foreach([5,10,15,20,30] as $sec)
                                <option value="{{ $sec }}" {{ $curSeconds === $sec ? 'selected' : '' }}>{{ $sec }}s</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div style="margin-top:1rem;">
                    <button class="btn primary">Guardar preferencias</button>
                    <a class="btn" href="{{ route('dashboard.multiplication') }}">Practicar ahora</a>
                    <a class="btn" href="{{ route('leaderboard.index', 'multiplication') }}">Ver ranking</a>
                </div>
            </form>
        </section>

        @if(!empty($medals['tables']) || !empty($medals['masters']))
        <section class="achievements" style="margin-top:2rem">
            <h2>Medallas conseguidas</h2>
            @if(!empty($medals['masters']))
                <h3>Maestr@ por nivel</h3>
                <div class="grid">
                    @foreach($medals['masters'] as $m)
                        <div class="card">
                            <strong>Nivel {{ $m['level'] }}</strong>
                            <span>{{ $m['name'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
            @if(!empty($medals['tables']))
                <h3>Por tabla y nivel</h3>
                <div class="grid">
                    @foreach($medals['tables'] as $m)
                        <div class="card">
                            <strong>Nivel {{ $m['level'] }} · Tabla {{ $m['table'] }}</strong>
                            <span>{{ $m['name'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
        @endif
    </main>
</div>

@endsection

@section('styles')
    @vite('resources/css/dashboard.css')
@endsection

@section('scripts')
    @vite('resources/js/dashboard.js')
@endsection
