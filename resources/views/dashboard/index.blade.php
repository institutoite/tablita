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
                    @for($i = 1; $i <= 12; $i++)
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
                </div>
            </form>
        </section>
    </main>
</div>

@endsection

@section('styles')
    @vite('resources/css/dashboard.css')
@endsection

@section('scripts')
    @vite('resources/js/dashboard.js')
@endsection
