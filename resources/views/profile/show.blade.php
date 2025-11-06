@extends('layouts.app')

@section('title','Perfil')

@section('styles')
    <style>
        .profile-card{max-width:720px;margin:1rem auto;background:#fff;border:1px solid #e5e5e5;border-radius:12px;padding:1rem}
        .profile-row{display:grid;grid-template-columns:140px 1fr;gap:1rem;align-items:center}
        .avatar{width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid var(--brand-2,#375f7a)}
        .field{margin:.6rem 0}
        label{display:block;font-weight:600;margin-bottom:.25rem;color:#375f7a}
        input[type="text"],input[type="file"]{display:block;width:100%;padding:.5rem;border:1px solid #cfd8dc;border-radius:8px}
        .actions{margin-top:1rem;display:flex;gap:.5rem}
        .btn{display:inline-block;padding:.5rem .9rem;border-radius:6px;border:1px solid #ccc;background:#fff;color:#333;text-decoration:none}
        .btn.primary{background:rgb(38,186,165);color:#fff;border-color:transparent}
        .hint{color:#607d8b;font-size:.9rem}
        .alert.success{background:#e6fff7;padding:.6rem;border-left:4px solid rgb(38,186,165);margin-bottom:1rem}
        @media(max-width:640px){.profile-row{grid-template-columns:1fr}}
    </style>
@endsection

@section('content')
    <div class="profile-card">
        <h2 style="margin:0 0 .8rem 0;color:#375f7a">Tu perfil</h2>

        @if (session('status'))
            <div class="alert success">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            <div class="profile-row">
                <div>
                    <img id="avatarPreview" class="avatar" src="{{ $user->avatar_url ?? asset('images/avatar.svg') }}" alt="Avatar">
                </div>
                <div>
                    <div class="field">
                        <label for="nickname">Apodo</label>
                        <input type="text" id="nickname" name="nickname" value="{{ old('nickname', $user->nickname) }}" maxlength="40" placeholder="Tu apodo">
                        @error('nickname')
                            <div class="hint" style="color:#c62828">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="field">
                        <label for="avatar">Foto de perfil</label>
                        <input type="file" id="avatar" name="avatar" accept="image/png,image/jpeg,image/webp">
                        <div class="hint">PNG/JPG/WEBP hasta 2MB. Se recortará como círculo.</div>
                        @error('avatar')
                            <div class="hint" style="color:#c62828">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="actions">
                        <button class="btn primary" type="submit">Guardar cambios</button>
                        <a class="btn" href="{{ route('dashboard') }}">Volver</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script>
        const fileInput = document.getElementById('avatar');
        const preview = document.getElementById('avatarPreview');
        if (fileInput) {
            fileInput.addEventListener('change', (e) => {
                const [file] = fileInput.files || [];
                if (file) {
                    preview.src = URL.createObjectURL(file);
                }
            });
        }
    </script>
@endsection
