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
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap">
                <h2 style="margin:0">Selecciona las tablas para practicar</h2>
                <div class="levels-compact levels-topbar" aria-label="Nivel de práctica">
                    @php $L = $level ?? 1; @endphp
                    @for($i=1;$i<=5;$i++)
                        @php $isMaster = !empty($masterLevels[$i]); $best = $bests[$i] ?? null; @endphp
                        <a href="{{ route('dashboard',[ 'level'=>$i ]) }}" class="level-dot {{ $L===$i ? 'current':'' }} {{ $isMaster ? 'has-record':'' }}" title="Nivel {{ $i }}{{ $best ? ' · Mejor: '.$best['score'].' pts · '.$best['grade_percent'].'% · '.number_format($best['duration_ms']/1000,1).'s' : '' }}">{{ $i }}</a>
                    @endfor
                </div>
            </div>
            <form method="POST" action="{{ route('dashboard.practice.save') }}" class="preferences-ui" style="margin:0;padding:0">
                @csrf
                <div class="tables-grid fancy-tables">
                    @for($i = 1; $i <= 11; $i++)
                        @php $checked = in_array($i, $selected); @endphp
                        <label class="table-choice fancy {{ $checked ? 'active' : '' }}">
                            <input type="checkbox" name="tables[]" value="{{ $i }}" {{ $checked ? 'checked' : '' }} data-table-val="{{ $i }}" />
                            <span class="num">{{ $i }}</span>
                            <span class="state" aria-hidden="true"></span>
                        </label>
                    @endfor
                </div>
                <div class="options-row">
                    @php $curSeconds = (isset($perMs) ? intdiv($perMs,1000) : 10); @endphp
                    <label class="toggle-time">
                        <input type="checkbox" name="timed" value="1" {{ !empty($timed) ? 'checked' : '' }} id="timed-toggle" />
                        <span class="label">Modo con tiempo</span>
                        <span class="pill" id="time-pill">{{ $curSeconds }}s</span>
                    </label>
                    <div class="time-select" id="time-select" {{ empty($timed)?'style=display:none':'' }}>
                        @foreach([5,10,15,20,30] as $sec)
                            <button type="button" class="time-btn {{ $curSeconds===$sec?'current':'' }}" data-seconds="{{ $sec }}">{{ $sec }}s</button>
                        @endforeach
                    </div>
                    <input type="hidden" name="time_per_question" id="time-per-question" value="{{ $curSeconds }}" />
                </div>
                <input type="hidden" name="level" value="{{ $level ?? 1 }}" />
                <div class="actions-row">
                    <button type="submit" class="btn primary" style="order:-1">Guardar preferencias</button>
                    <a class="btn" href="{{ route('dashboard.multiplication', ['level'=>$level ?? 1]) }}">Participar ahora</a>
                    @if(($level ?? 1) >= 2)
                        <button type="button" class="btn" id="reinforce-level1-btn">Nivel 1 (todas las tablas)</button>
                    @endif
                    @php $curBest = $bests[$level ?? 1] ?? null; $curMaster = !empty($masterLevels[$level ?? 1]); @endphp
                    @if($curMaster)
                        <a class="btn" href="{{ route('dashboard.multiplication', ['level'=>$level ?? 1, 'improve'=>1]) }}">Mejorar récord</a>
                    @endif
                    <a class="btn" href="{{ route('leaderboard.index', 'multiplication') }}">Ver ranking</a>
                </div>

                <!-- Modal confirmar refuerzo nivel 1 -->
                <div class="overlay" id="modal-reinforce" hidden>
                    <div class="overlay-content">
                        <h3>¿Mejorar tiempo o rendimiento en el Nivel 1?</h3>
                        <p>Si aceptas, se reiniciará tu progreso del Nivel 1 para que puedas rehacerlo desde cero y elegir qué tablas practicar. Si cancelas, no haremos cambios.</p>
                        <div style="display:flex;gap:.5rem;justify-content:center;margin-top:.75rem">
                            <button type="button" class="btn" id="reinforce-cancel">Cancelar</button>
                            <button type="button" class="btn primary" id="reinforce-accept">Aceptar</button>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        @if(!empty($history) && count($history) > 0)
        <section class="session-history" style="margin-top:2rem">
            <h2>Historial reciente (Nivel {{ $level }})</h2>
            <div class="history-grid">
                @foreach($history as $h)
                    <div class="history-card {{ $h['is_best'] ? 'best' : '' }}">
                        <div class="history-head">
                            <div class="left">
                                <strong>{{ $h['grade_percent'] }}%</strong>
                                <span class="chip {{ $h['improve'] ? 'improve' : 'standard' }}" title="Modo de juego">{{ $h['improve'] ? 'Mejorar' : 'Estándar' }}</span>
                            </div>
                            <div class="right">
                                <span>{{ number_format($h['duration_ms']/1000,1) }}s</span>
                                <span title="Promedio por pregunta">{{ $h['avg_ms'] }}ms</span>
                            </div>
                        </div>
                        <div class="history-meta">
                            <small>{{ $h['correct'] }}✔ {{ $h['wrong'] }}✗ {{ $h['skipped'] }}•</small>
                            <small>{{ $h['ended_at']->format('d/m H:i') }}</small>
                        </div>
                        <div class="history-score">Score: <strong>{{ $h['score'] }}</strong> {!! $h['is_best'] ? '<span class="badge best">Récord</span>' : '' !!}</div>
                        <div class="history-actions">
                            <a href="{{ route('sessions.show', $h['id']) }}" class="btn tiny primary">Ver</a>
                            <a href="{{ route('dashboard.multiplication', ['level'=>$level,'improve'=>1]) }}" class="btn tiny">Mejorar</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        @endif

        @if(!empty($medals['tables']) || !empty($medals['masters']))
        <section class="achievements enhanced" style="margin-top:2rem">
            <h2>Medallas conseguidas</h2>
            @if(!empty($bests))
                <h3>Récords por nivel</h3>
                <div class="record-grid">
                    @for($i=1;$i<=5;$i++)
                        @php $rec = $bests[$i] ?? null; @endphp
                        <div class="record-card {{ $rec ? 'has' : 'empty' }}">
                            <div class="record-head">Nivel {{ $i }}</div>
                            @if($rec)
                                <div class="record-body">
                                    <strong>{{ $rec['score'] }}</strong><span>Score</span>
                                    <strong>{{ $rec['grade_percent'] }}%</strong><span>Nota</span>
                                    <strong>{{ number_format($rec['duration_ms']/1000,1) }}s</strong><span>Tiempo</span>
                                </div>
                            @else
                                <div class="record-body empty">—</div>
                            @endif
                        </div>
                    @endfor
                </div>
            @endif
            @if(!empty($medals['masters']))
                <h3>Maestr@ por nivel</h3>
                <div class="medal-grid">
                    @foreach($medals['masters'] as $m)
                        <div class="medal-card master">
                            <div class="medal-ring"><span class="star">★</span></div>
                            <div class="medal-text">
                                <strong>Nivel {{ $m['level'] }}</strong>
                                <small>{{ $m['name'] }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            @if(!empty($medals['tables']))
                <h3>Por tabla y nivel</h3>
                <div class="medal-grid">
                    @foreach($medals['tables'] as $m)
                        <div class="medal-card table">
                            <div class="medal-ring"><span class="tbl">{{ $m['table'] }}</span></div>
                            <div class="medal-text">
                                <strong>N{{ $m['level'] }} · T{{ $m['table'] }}</strong>
                                <small>{{ $m['name'] }}</small>
                            </div>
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
    <style>
        .history-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:.75rem;margin-top:.5rem}
        .history-card{background:#193040;padding:.65rem .75rem;border-radius:.7rem;display:flex;flex-direction:column;gap:.5rem;box-shadow:0 2px 4px rgba(0,0,0,.35);font-size:.83rem;position:relative;overflow:hidden;color:#e5f1f9}
        .history-card.best{outline:1px solid rgba(38,186,165,.9); box-shadow:0 0 0 2px rgba(38,186,165,.35), 0 2px 8px rgba(0,0,0,.45)}
        .history-head{display:flex;gap:.75rem;align-items:center;justify-content:space-between;font-size:.85rem}
        .history-head .left{display:flex;gap:.45rem;align-items:center}
        .chip{display:inline-block;padding:.15rem .45rem;border-radius:999px;font-size:.62rem;line-height:1;font-weight:600;letter-spacing:.5px}
        .chip.improve{background:rgba(38,186,165,.18);color:rgb(38,186,165);border:1px solid rgba(38,186,165,.5)}
        .chip.standard{background:rgba(55,95,122,.25);color:rgb(55,95,122);border:1px solid rgba(55,95,122,.45)}
        .history-head strong{font-size:1.15rem;color:#fff;text-shadow:0 1px 2px rgba(0,0,0,.4)}
        .history-meta{display:flex;justify-content:space-between;color:#b3c8d9;font-size:.7rem}
        .history-score{font-weight:600;font-size:.76rem;color:#dff6ff;display:flex;align-items:center;gap:.45rem}
        .history-score strong{color:#fff}
        .badge.best{background:rgb(38,186,165);color:#083026;padding:.15rem .5rem;border-radius:.5rem;font-size:.6rem;font-weight:700;letter-spacing:.5px}
        .history-actions{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.25rem}
        .btn.tiny{padding:.3rem .55rem;font-size:.63rem;border-radius:.5rem}
        .btn.tiny.primary{background:rgb(38,186,165);color:#082a26;font-weight:600}
        .btn.tiny.primary:hover{filter:brightness(1.08)}
        .btn.tiny:hover{background:#264458}
        @media (max-width:680px){
            .history-grid{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}
            .history-head strong{font-size:1rem}
            .history-meta{flex-direction:column;gap:.2rem}
            .history-actions{justify-content:flex-start}
        }
        @media (max-width:600px){.history-grid{grid-template-columns:repeat(auto-fill,minmax(140px,1fr))}}
    </style>
@endsection

@section('scripts')
    @vite('resources/js/dashboard.js')
@endsection
