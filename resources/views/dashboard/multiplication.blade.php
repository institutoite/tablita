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

        <div style="margin-bottom:1rem;display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
            <div class="level-indicator">
                <strong>Nivel {{ $level }}</strong> <span style="opacity:.7">(Umbral n={{ $threshold }})</span>
            </div>
            <div class="levels-bar" style="display:flex;gap:.4rem;align-items:center">
                @for($L=1;$L<=5;$L++)
                    @php $locked = $L > $unlockedMax; @endphp
                    <a href="{{ $locked ? '#' : route('dashboard.multiplication',['level'=>$L]) }}"
                       class="level-chip {{ $level===$L ? 'current' : '' }} {{ $locked ? 'locked' : '' }}"
                       title="{{ $locked ? 'Bloqueado' : 'Ir a nivel '.$L }}">L{{ $L }}</a>
                @endfor
            </div>
        </div>

        @if (!empty($tables))
            <div class="tables-progress" style="margin-bottom:1rem">
                <div class="progress-dots-wrapper">
                    @foreach ($tables as $t)
                        @php $p = $tablesProgress[$t] ?? ['mastered'=>0,'total'=>11,'percent'=>0]; @endphp
                        <div class="table-row" style="display:flex;align-items:center;gap:.5rem;margin:.35rem 0;flex-wrap:wrap">
                            <span style="min-width:70px;font-weight:600;color:#256">{{ $t }}×</span>
                            <div class="dots" data-table="{{ $t }}" style="display:flex;gap:4px;flex-wrap:wrap">
                                @for($n=1;$n<=11;$n++)
                                    @php $done = ($n <= $p['mastered']); @endphp
                                    <span class="dot {{ $done ? 'done' : '' }}" aria-hidden="true"></span>
                                @endfor
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @php
            $ops = $opsPending ?? [];
        @endphp
        <div id="activity" data-tables='@json($tables)' data-ops='@json($ops)' data-level="{{ $level }}" data-threshold="{{ $threshold }}" data-submit-url="{{ route('dashboard.multiplication.submit') }}" data-target="{{ $target }}" data-timed="{{ $timed ? 1 : 0 }}" data-per-ms="{{ $perMs }}" data-unlocked-max="{{ $unlockedMax }}">
            <div id="mode-standard" class="mode mode-standard" {!! $level===2 ? 'hidden' : '' !!}>
                <div id="question" class="question">Cargando...</div>
                <div id="timer" class="timer" hidden>10.0s</div>
                <div id="choices" class="choices"></div>
                <div id="status" class="status"></div>
                <div id="progress" class="progress"></div>
            </div>
            <div id="mode-pairs" class="mode mode-pairs" {!! $level===2 ? '' : 'hidden' !!}>
                <h3 style="text-align:center;margin:.5rem 0 1rem">Empareja operación y resultado</h3>
                <div id="pairs-grid" class="pairs-grid"></div>
                <div id="pairs-status" class="status"></div>
            </div>
            <div class="controls">
                <a href="{{ route('dashboard') }}" class="btn">Volver</a>
                <button id="skip" class="btn primary" type="button">Siguiente</button>
                <button id="finish" class="btn" type="button">Terminar</button>
                <button id="reset" class="btn" type="button">Reiniciar</button>
            </div>
            <div id="summary" class="summary" hidden></div>
            <div id="overlay-completed" class="overlay" hidden>
                <div class="overlay-content">
                    <h2>Nivel completado</h2>
                    <p>¡Has dominado todas las operaciones pendientes de este nivel!</p>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem">
                        @php $nextL = min(5,$level+1); @endphp
                        <a href="{{ route('dashboard.multiplication',['level'=>$nextL]) }}" class="btn primary" id="go-next">Siguiente nivel</a>
                        <a href="{{ route('dashboard.multiplication',['level'=>$level]) }}" class="btn" id="repeat-level">Repetir nivel</a>
                        <a href="{{ route('dashboard') }}" class="btn">Menú</a>
                    </div>
                </div>
            </div>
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
