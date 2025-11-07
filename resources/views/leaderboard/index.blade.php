@extends('layouts.app')

@section('content')
<div class="leaderboard-wrap">
    <main class="main" style="max-width:980px;margin:0 auto;padding:1.25rem">
        <h1 class="lb-title">Ranking mundial — {{ $game->name }}</h1>
        <div class="lb-filters">
            @php $p = $period ?? 'all'; @endphp
            <a class="flt {{ $p==='all'?'on':'' }}" href="{{ route('leaderboard.index', $game->slug) }}?period=all">Global</a>
            <a class="flt {{ $p==='month'?'on':'' }}" href="{{ route('leaderboard.index', $game->slug) }}?period=month">Mes</a>
            <a class="flt {{ $p==='week'?'on':'' }}" href="{{ route('leaderboard.index', $game->slug) }}?period=week">Semana</a>
            <a class="flt {{ $p==='today'?'on':'' }}" href="{{ route('leaderboard.index', $game->slug) }}?period=today">Hoy</a>
        </div>
        <div class="lb-legend">
            <span class="pill pill-score">Score</span>
            <span class="pill pill-grade">Nota</span>
            <span class="pill pill-time">Tiempo</span>
        </div>
        <div class="lb-sort" role="tablist" aria-label="Ordenar en pantalla">
            <button class="sort-tab on" data-key="score" aria-selected="true">Score</button>
            <button class="sort-tab" data-key="grade" aria-selected="false">Nota</button>
            <button class="sort-tab" data-key="time" aria-selected="false">Tiempo</button>
        </div>
        <ol class="lb-list">
            @forelse ($entries as $i => $row)
                @php $pos = $i+1; @endphp
                <li class="lb-item {{ $pos<=3 ? 'top' : '' }} pos-{{ $pos }}" data-score="{{ $row->score }}" data-grade="{{ $row->grade_percent }}" data-time="{{ $row->duration_ms }}">
                    <div class="pos"><span>#{{ $pos }}</span></div>
                    <div class="avatar">
                        @php $avatar = $row->user->avatar_url ?? null; $label = substr(($row->user->nickname ?? 'U'),0,1); @endphp
                        @if($avatar)
                            <img src="{{ $avatar }}" alt="avatar" />
                        @else
                            <span class="fallback">{{ strtoupper($label) }}</span>
                        @endif
                    </div>
                    <div class="user">
                        <div class="name">{{ $row->user->nickname ?? $row->user->phone ?? ('Usuario '.$row->user_id) }}</div>
                        <div class="meta">
                            <span class="score">{{ $row->score }}</span>
                            <span class="sep">·</span>
                            <span class="grade">{{ $row->grade_percent }}%</span>
                            <span class="sep">·</span>
                            <span class="time">{{ number_format($row->duration_ms/1000,1) }}s</span>
                            @if($row->practiceSession)
                                <span class="pill-level">N{{ $row->practiceSession->level_number }}</span>
                                <span class="pill-mode {{ $row->practiceSession->improve_mode ? 'improve' : 'standard' }}">{{ $row->practiceSession->improve_mode ? 'Mejorar' : 'Estándar' }}</span>
                            @endif
                            @if(isset($bestGrade) && $row->grade_percent == $bestGrade)
                                <span class="badge best-grade" title="Mejor nota">Mejor nota</span>
                            @endif
                            @if(isset($bestTime) && $row->duration_ms == $bestTime)
                                <span class="badge best-time" title="Mejor tiempo">Mejor tiempo</span>
                            @endif
                        </div>
                    </div>
                </li>
            @empty
                <p class="lb-empty">Aún no hay entradas en el ranking. ¡Sé el primero en jugar!</p>
            @endforelse
        </ol>
        <div class="lb-pagination">
            @php $pCur = $page ?? 1; $tp = $totalPages ?? 1; $curPeriod = $period ?? 'all'; $prev = $pCur>1 ? $pCur-1 : null; $next = ($pCur < $tp) ? $pCur+1 : null; @endphp
            <a class="btn {{ $prev? '':'disabled' }}" href="{{ $prev ? route('leaderboard.index',$game->slug).'?period='.$curPeriod.'&page='.$prev : '#' }}">Anterior</a>
            <span class="pag-info">Página {{ $pCur }} / {{ $tp }}</span>
            <a class="btn {{ $next? 'primary':'' }} {{ $next? '':'disabled' }}" href="{{ $next ? route('leaderboard.index',$game->slug).'?period='.$curPeriod.'&page='.$next : '#' }}">Siguiente</a>
        </div>
        <div class="lb-actions"><a class="btn primary" href="{{ route('dashboard.multiplication') }}">Jugar ahora</a></div>
    </main>
</div>
@endsection

@section('styles')
    @vite('resources/css/dashboard.css')
    <style>
        /* Paleta base */
        :root{ --teal: rgb(38,186,165); --blue: rgb(55,95,122); }
        .leaderboard-wrap{background:linear-gradient(180deg,#10202c 0%, #0f1a23 100%);min-height:100vh}
        .lb-title{margin:.25rem 0 1rem;color:#e7f6ff;text-shadow:0 1px 2px rgba(0,0,0,.5)}
    .lb-filters{display:flex;gap:.35rem;align-items:center;margin:.1rem 0 .6rem;flex-wrap:wrap}
    .flt{padding:.25rem .6rem;border-radius:999px;border:1px solid rgba(55,95,122,.5);color:#cfe9ff;background:rgba(55,95,122,.15);font-size:.75rem;font-weight:600}
    .flt.on{background:var(--teal);color:#062d26;border-color:transparent}
    .lb-legend{display:flex;gap:.5rem;align-items:center;margin:.25rem 0 1rem}
        .pill{padding:.2rem .5rem;border-radius:999px;font-size:.72rem;letter-spacing:.35px;font-weight:600}
        .pill-score{background:rgba(38,186,165,.15);color:var(--teal);border:1px solid rgba(38,186,165,.45)}
        .pill-grade{background:rgba(55,95,122,.2);color:var(--blue);border:1px solid rgba(55,95,122,.5)}
        .pill-time{background:#203446;color:#cfe9ff;border:1px solid rgba(207,233,255,.15)}

    .lb-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.55rem}
    .lb-sort{display:flex;gap:.5rem;margin:.3rem 0 1rem;flex-wrap:wrap}
    .sort-tab{background:rgba(55,95,122,.18);color:#cfe9ff;border:1px solid rgba(55,95,122,.4);padding:.25rem .65rem;border-radius:.5rem;font-weight:700;font-size:.78rem;cursor:pointer}
    .sort-tab.on,.sort-tab:focus{outline:none;background:var(--teal);color:#062d26;border-color:transparent}
        .lb-item{display:flex;gap:.75rem;align-items:center;background:#172836;border:1px solid rgba(55,95,122,.25);border-radius:.7rem;padding:.6rem .75rem;color:#e6f4ff;box-shadow:0 2px 6px rgba(0,0,0,.35)}
        .lb-item .pos{width:54px;height:54px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex:0 0 auto;background:rgba(55,95,122,.22);color:#d9eef7;font-weight:800;font-size:1.05rem}
        .lb-item .avatar{width:44px;height:44px;border-radius:50%;overflow:hidden;flex:0 0 auto;border:2px solid rgba(38,186,165,.4);display:flex;align-items:center;justify-content:center;background:#0e1f29}
        .lb-item .avatar img{width:100%;height:100%;object-fit:cover}
        .lb-item .avatar .fallback{color:#a7dfe0;font-weight:800}
        .lb-item.top .pos{background:linear-gradient(180deg, rgba(38,186,165,.9), rgba(38,186,165,.55));color:#042b25;box-shadow:0 0 0 2px rgba(38,186,165,.35)}
        .lb-item.pos-1 .pos{background:linear-gradient(180deg, rgba(38,186,165,1), rgba(38,186,165,.65));}
        .lb-item.pos-2 .pos{background:linear-gradient(180deg, rgba(55,95,122,.95), rgba(55,95,122,.6));}
        .lb-item.pos-3 .pos{background:linear-gradient(180deg, rgba(38,186,165,.7), rgba(55,95,122,.6));}
        .lb-item .user{display:flex;flex-direction:column;gap:.15rem;min-width:0}
        .lb-item .name{font-size:1.02rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .lb-item .meta{font-size:.85rem;color:#cbe3f4;display:flex;gap:.35rem;align-items:center;flex-wrap:wrap}
        .lb-item .meta .score{color:#eafff8;font-weight:700}
        .lb-item .meta .grade{color:var(--blue);background:rgba(55,95,122,.18);padding:.05rem .35rem;border-radius:.35rem}
        .lb-item .meta .time{color:var(--teal);background:rgba(38,186,165,.15);padding:.05rem .35rem;border-radius:.35rem}
        .lb-item .sep{opacity:.5}
    .pill-level{background:#22384a;color:#d7ecff;border:1px solid rgba(215,236,255,.12);padding:.05rem .35rem;border-radius:.35rem;font-size:.72rem}
    .pill-mode{padding:.05rem .35rem;border-radius:.35rem;font-size:.72rem;font-weight:700}
    .pill-mode.improve{background:rgba(38,186,165,.18);color:var(--teal);border:1px solid rgba(38,186,165,.45)}
    .pill-mode.standard{background:rgba(55,95,122,.25);color:var(--blue);border:1px solid rgba(55,95,122,.45)}
        .badge{padding:.1rem .4rem;border-radius:.4rem;font-size:.65rem;font-weight:700}
        .best-grade{background:rgba(55,95,122,.25);color:#d7ecff;border:1px solid rgba(55,95,122,.5)}
        .best-time{background:rgba(38,186,165,.2);color:#d8fff7;border:1px solid rgba(38,186,165,.5)}
        .lb-empty{color:#c3d7e8}
        .lb-actions{margin-top:1rem}
        .btn.primary{background:var(--teal);color:#052d26;font-weight:700}
        .btn.primary:hover{filter:brightness(1.05)}
        .lb-pagination{display:flex;gap:.75rem;align-items:center;justify-content:center;margin-top:1rem}
        .lb-pagination .btn.disabled{opacity:.4;pointer-events:none}
        .pag-info{color:#cfe9ff}
        @media (max-width:700px){
            .lb-item{padding:.55rem .65rem}
            .lb-item .pos{width:46px;height:46px;border-radius:10px}
            .lb-item .avatar{width:38px;height:38px}
            .lb-item .name{font-size:.95rem}
            .lb-item .meta{font-size:.78rem}
        }
    </style>
@endsection

@section('scripts')
    @vite('resources/js/dashboard.js')
    <script>
    (function(){
        const list = document.querySelector('.lb-list');
        const tabs = document.querySelectorAll('.sort-tab');
        if(!list || !tabs.length) return;
        function sortBy(key){
            const items = Array.from(list.children);
            items.sort((a,b)=>{
                const av = Number(a.dataset[key]||0);
                const bv = Number(b.dataset[key]||0);
                if(key==='time') return av - bv; // menor tiempo primero
                return bv - av; // score y grade descendente
            });
            items.forEach((it,idx)=>{
                const span = it.querySelector('.pos span');
                if(span) span.textContent = '#'+(idx+1);
                list.appendChild(it);
            });
        }
        tabs.forEach(btn=>{
            btn.addEventListener('click', ()=>{
                tabs.forEach(t=>{t.classList.remove('on'); t.setAttribute('aria-selected','false');});
                btn.classList.add('on');
                btn.setAttribute('aria-selected','true');
                sortBy(btn.dataset.key);
            });
        });
    })();
    </script>
@endsection
