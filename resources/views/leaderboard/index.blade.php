@extends('layouts.app')

@section('content')
<div class="dashboard-wrap focus">
    <main class="main">
        <h1>Ranking mundial — {{ $game->name }}</h1>
        <div class="summary">
            <div class="grid">
                @forelse ($entries as $i => $row)
                    <div class="card" style="display:flex;align-items:center;justify-content:space-between;gap:1rem">
                        <div>
                            <strong>#{{ $i+1 }}</strong>
                        </div>
                        <div style="flex:1">
                            <div><strong>{{ $row->user->nickname ?? $row->user->phone ?? ('Usuario '.$row->user_id) }}</strong></div>
                            <div style="font-size:.9rem;color:#555">Score: {{ $row->score }} · Nota: {{ $row->grade_percent }}% · Tiempo: {{ number_format($row->duration_ms/1000,1) }}s</div>
                        </div>
                    </div>
                @empty
                    <p>Aún no hay entradas en el ranking. ¡Sé el primero en jugar!</p>
                @endforelse
            </div>
        </div>
        <div style="margin-top:1rem"><a class="btn" href="{{ route('dashboard.multiplication') }}">Jugar ahora</a></div>
    </main>
</div>
@endsection

@section('styles')
    @vite('resources/css/dashboard.css')
@endsection
