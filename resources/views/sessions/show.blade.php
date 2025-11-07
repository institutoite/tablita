@extends('layouts.app')

@section('content')
<div class="session-detail-wrap">
    <main class="main" style="max-width:980px;margin:0 auto;padding:1.25rem">
        <div class="session-header">
            <div class="header-left">
                <a href="{{ route('dashboard', ['level'=>$session->level_number]) }}" class="btn back-btn">← Nivel {{ $session->level_number }}</a>
                <h1 class="session-title texto-azul">Sesión #{{ $session->id }}</h1>
            </div>
            <div class="header-chips">
                <span class="chip-level">Nivel {{ $session->level_number }}</span>
                <span class="chip-mode {{ $session->improve_mode ? 'improve' : 'standard' }}">{{ $session->improve_mode ? 'Mejorar' : 'Estándar' }}</span>
                <span class="chip-date">{{ ($session->ended_at ?? $session->created_at)->format('d/m/Y H:i') }}</span>
            </div>
        </div>
        <div class="session-summary-grid">
            <div class="card perf">
                <h3>Nota</h3>
                <div class="grade-ring" style="--percent:{{ $session->grade_percent }}">
                    <div class="ring"><div class="value">{{ $session->grade_percent }}%</div></div>
                </div>
            </div>
            <div class="card"><h3>Score</h3><p style="font-size:1.1rem;font-weight:600">{{ $score }}</p></div>
            <div class="card"><h3>Tiempo total</h3><p>{{ number_format($session->duration_ms/1000,1) }}s</p></div>
            <div class="card"><h3>Promedio</h3><p>{{ $session->average_ms_per_question }} ms</p></div>
            <div class="card"><h3>Correctas</h3><p>{{ $session->correct_count }}</p></div>
            <div class="card"><h3>Incorrectas</h3><p>{{ $session->wrong_count }}</p></div>
            <div class="card"><h3>Saltadas</h3><p>{{ $session->skipped_count }}</p></div>
            <div class="card"><h3>Modo</h3><p>{{ $session->improve_mode ? 'Mejorar' : 'Estándar' }}</p></div>
            <div class="card"><h3>Fecha</h3><p>{{ ($session->ended_at ?? $session->created_at)->format('d/m/Y H:i') }}</p></div>
        </div>

    <h2 class="section-heading texto-azul">Intentos por tabla</h2>
        @foreach($groupedAttempts as $table => $attempts)
            <details class="table-group" open>
                <summary>Tabla {{ $table }} ({{ count($attempts) }} intentos)</summary>
                <table class="attempts-table">
                    <thead>
                        <tr>
                            <th>Operación</th>
                            <th>Resp.</th>
                            <th>Elegida</th>
                            <th>OK</th>
                            <th>ms</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($attempts as $a)
                            <tr class="{{ $a->correct ? 'row-ok' : (is_null($a->chosen) ? 'row-skip' : 'row-bad') }}">
                                <td>{{ $a->table_of }} × {{ $a->n }}</td>
                                <td>{{ $a->answer }}</td>
                                <td>{{ $a->chosen ?? '—' }}</td>
                                <td>{{ $a->correct ? '✔' : (is_null($a->chosen) ? '•' : '✗') }}</td>
                                <td>{{ $a->elapsed_ms }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endforeach
    </main>
</div>
@endsection

@section('styles')
    @vite('resources/css/dashboard.css')
    <style>
                :root { --teal: rgb(38,186,165); --blue: rgb(55,95,122); }
                .session-header{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.75rem;margin-bottom:1.2rem}
                .header-left{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}
                .session-title{margin:0;font-size:1.55rem;color:#e9f9ff;text-shadow:0 1px 2px rgba(0,0,0,.4)}
                .back-btn{background:var(--teal);color:#ffffff;border:1px solid rgba(0,0,0,.2);font-weight:700}
                .back-btn:hover{background:#2f526b}
                .header-chips{display:flex;gap:.5rem;flex-wrap:wrap}
                .header-chips span{font-size:.7rem;letter-spacing:.4px;font-weight:800;padding:.3rem .6rem;border-radius:.55rem;display:inline-flex;align-items:center}
            .chip-level{background:var(--blue);color:#ffffff;border:0}
            .chip-mode.improve{background:var(--teal);color:#173542;border:0}
            .chip-mode.standard{background:var(--blue);color:#ffffff;border:0}
                .chip-date{background:#203446;color:#eaf7ff;border:1px solid rgba(207,233,255,.2)}
                .section-heading{margin:2rem 0 .9rem;font-size:1.15rem;color:#eaf7ff;position:relative}
                .section-heading:after{content:'';display:block;width:70px;height:3px;background:linear-gradient(90deg,var(--teal),var(--blue));border-radius:2px;margin-top:.35rem}
                .session-summary-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:.9rem;margin-bottom:1.2rem}
                .session-summary-grid .card{background:#14242f;padding:.7rem .75rem;border-radius:.7rem;box-shadow:0 2px 6px rgba(0,0,0,.4);display:flex;flex-direction:column;gap:.5rem;position:relative;overflow:hidden;border:1px solid rgba(55,95,122,.4)}
                .session-summary-grid .card.perf{background:#11313a;border:1px solid rgba(38,186,165,.45)}
                .session-summary-grid h3{margin:0;font-size:.7rem;text-transform:uppercase;letter-spacing:.6px;color:#cfe9ff;font-weight:800}
                .session-summary-grid p{margin:0;font-size:.95rem;font-weight:700;color:#ffffff}
                .grade-ring{width:78px;height:78px;margin:0 auto}
                .grade-ring .value{color:#ffffff;text-shadow:0 1px 1px rgba(0,0,0,.45)}
                .attempts-table{width:100%;border-collapse:collapse;font-size:.75rem;margin-bottom:1.2rem;background:#152632;border:1px solid rgba(55,95,122,.4);border-radius:.6rem;overflow:hidden}
                .attempts-table thead th{background:#203a4b;color:#ffffff;font-weight:800;padding:.45rem .55rem;text-align:left;font-size:.7rem;letter-spacing:.4px}
                .attempts-table td{padding:.38rem .55rem;border-bottom:1px solid #1d313e;color:#ffffff}
                .attempts-table tbody tr:last-child td{border-bottom:none}
                .row-ok{background:rgba(38,186,165,.12)}
                .row-ok td:first-child{border-left:3px solid var(--teal)}
                .row-bad{background:rgba(170,60,68,.18)}
                .row-bad td:first-child{border-left:3px solid #b94048}
                .row-skip{background:rgba(55,95,122,.15)}
                .row-skip td:first-child{border-left:3px solid var(--blue)}
            .table-group{margin-bottom:1.4rem}
            .table-group > summary{cursor:pointer;padding:.45rem .65rem;background:#1c3444;border:1px solid rgba(55,95,122,.45);border-radius:.6rem;margin-bottom:.4rem;color:#ffffff;font-size:.78rem;font-weight:800;display:flex;align-items:center;gap:.5rem}
            .table-group[open] > summary{background:var(--teal);color:#ffffff}
                .table-group > summary::marker{display:none}
                details.table-group > summary::-webkit-details-marker{display:none}
                .table-group > summary:after{content:'▼';font-size:.6rem;opacity:.8;margin-left:auto;transition:transform .25s}
                .table-group[open] > summary:after{transform:rotate(180deg)}
                .texto-azul{
                    color:var(--blue)
                }
                @media (max-width:760px){
                    .session-summary-grid{grid-template-columns:repeat(auto-fill,minmax(120px,1fr))}
                    .session-title{font-size:1.25rem}
                    .attempts-table td,.attempts-table th{padding:.35rem .45rem}
                }
                @media (max-width:520px){
                    .header-left{flex-direction:column;align-items:flex-start}
                    .header-chips span{font-size:.62rem;padding:.25rem .5rem}
                    .session-summary-grid p{font-size:.85rem}
                }
    </style>
@endsection

@section('scripts')
    @vite('resources/js/dashboard.js')
@endsection
