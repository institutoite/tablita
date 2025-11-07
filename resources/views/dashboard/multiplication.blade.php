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
                <li class="menu-section">Preferencias</li>
                <li style="display:flex;align-items:center;gap:.5rem">
                    <input type="checkbox" id="celebration-sound-toggle" />
                    <label for="celebration-sound-toggle" style="cursor:pointer">Sonido celebración</label>
                </li>
            </ul>
        </nav>
    </aside>
    <div id="drawer-backdrop" class="drawer-backdrop" hidden></div>

    <main class="main">
        <div class="levels-compact levels-topbar" aria-label="Niveles">
            @for($L=1;$L<=5;$L++)
                @php $locked = $L > $unlockedMax; @endphp
                <a href="{{ $locked ? '#' : route('dashboard.multiplication',['level'=>$L]) }}"
                   class="level-dot {{ $level===$L ? 'current' : '' }} {{ $locked ? 'locked' : '' }}"
                   title="{{ $locked ? 'Bloqueado' : 'Nivel '.$L }}">{{ $L }}</a>
            @endfor
        </div>
        <h1>Practicar tablas</h1>

        <div class="top-wrap">
            <div class="crown-grid" aria-label="Progreso por tabla">
                @for($t=1;$t<=11;$t++)
                    @php $p = $tablesProgress[$t] ?? ['mastered'=>0,'total'=>11,'percent'=>0]; @endphp
                    <div class="crown {{ ($p['mastered']>=11?'has-badge':'') }}" data-table="{{ $t }}" style="--p: {{ $p['percent'] }}%" title="Tabla {{ $t }}: {{ $p['mastered'] }}/11">
                        <div class="inner">{{ $t }}</div>
                        <span class="badge" aria-hidden="true">★</span>
                    </div>
                @endfor
            </div>
        </div>

        

        @php
            $ops = $opsPending ?? [];
        @endphp
    <div id="activity" data-tables='@json($tables)' data-ops='@json($ops)' data-op-counts='@json($opCounts ?? [])' data-level="{{ $level }}" data-threshold="{{ $threshold }}" data-submit-url="{{ route('dashboard.multiplication.submit') }}" data-target="{{ $target }}" data-timed="{{ $timed ? 1 : 0 }}" data-per-ms="{{ $perMs }}" data-unlocked-max="{{ $unlockedMax }}" data-complete="{{ !empty($isComplete) ? 1 : 0 }}" data-master-complete="{{ !empty($isMasterComplete) ? 1 : 0 }}" data-improve="{{ request()->boolean('improve') ? 1 : 0 }}">
            <div id="mode-standard" class="mode mode-standard" {!! $level===2 ? 'hidden' : '' !!}>
                <div id="question" class="question">Cargando...</div>
                <div id="timer" class="timer" hidden>10.0s</div>
                <div id="choices" class="choices"></div>
                <div id="status" class="status"></div>
            </div>
            <div id="mode-pairs" class="mode mode-pairs" {!! $level===2 ? '' : 'hidden' !!}>
                <h3 style="text-align:center;margin:.5rem 0 1rem">Empareja operación y resultado</h3>
                <div id="pairs-grid" class="pairs-grid"></div>
                <div id="pairs-status" class="status"></div>
            </div>
            <!-- Progreso común en una sola fila horizontal para ambos modos -->
            <div id="progress" class="progress"></div>
            <div class="controls">
                <a href="{{ route('dashboard') }}" class="btn">Volver</a>
                <button id="skip" class="btn primary" type="button">Siguiente</button>
                <button id="finish" class="btn" type="button">Terminar</button>
                <button id="reset" class="btn" type="button">Reiniciar</button>
            </div>
            <div id="summary" class="summary" hidden></div>
            <div id="overlay-completed" class="overlay" hidden>
                <div class="overlay-content">
                    <div class="confetti" id="confetti-complete-layer"></div>
                    <h2 id="overlay-title">Nivel completado</h2>
                    <p id="overlay-text">¡Has dominado todas las operaciones pendientes de este nivel!</p>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem">
                        @php $nextL = min(5,$level+1); @endphp
                        <a href="{{ route('dashboard.multiplication',['level'=>$nextL]) }}" class="btn primary" id="go-next">Siguiente nivel</a>
                        <a href="{{ route('dashboard.multiplication',['level'=>$level]) }}" class="btn" id="repeat-level">Repetir nivel</a>
                        @if(!empty($isMasterComplete))
                            <a href="{{ route('dashboard.multiplication',['level'=>$level,'improve'=>1]) }}" class="btn" id="improve-level">Mejorar puntaje</a>
                        @endif
                        <a href="{{ route('dashboard') }}" class="btn" id="add-tables">Agregar más tablas</a>
                        <a href="{{ route('dashboard') }}" class="btn">Menú</a>
                    </div>
                </div>
            </div>
            <div id="overlay-summary" class="overlay" hidden>
                <div class="overlay-content">
                    <div id="overlay-summary-content"></div>
                </div>
            </div>
            <!-- Modal seguir/finalizar al alcanzar objetivo -->
            <div id="continue-modal" class="overlay" hidden>
                <div class="overlay-content">
                    <h3>¿Seguimos un poco más?</h3>
                    <p style="margin:.25rem 0 .75rem">Vas bien. Puedes sumar 10 preguntas más o finalizar ahora.</p>
                    <div style="display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap">
                        <button type="button" class="btn" id="continue-finish">Finalizar</button>
                        <button type="button" class="btn primary" id="continue-more">Seguir (+10)</button>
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
