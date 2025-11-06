<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recuperar contraseña</title>
  @vite(['resources/css/auth.css','resources/js/auth.js'])
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons/css/flag-icons.min.css">
</head>
<body class="auth-page">
  <h1>Recuperar contraseña</h1>
  <form method="POST" action="{{ route('password.phone.send') }}" style="display:flex;flex-direction:column;gap:1rem;">
    @csrf
    <div>
      <div class="label" style="margin-bottom:.4rem;">Teléfono</div>
      <div class="phone-row">
        <div class="flagbox" aria-hidden="true"><span data-flag-icon class="fi fi-{{ strtolower(old('country', $default ?? 'BO')) }}" style="font-size:22px;"></span></div>
        <select data-flag-select name="country" class="input" style="max-width:180px;">
          @foreach(($countries ?? []) as $c)
            <option value="{{ $c['code'] }}" data-code="{{ $c['code'] }}" {{ (old('country', $default ?? 'BO') === $c['code']) ? 'selected' : '' }}>
              {{ $c['name'] }} (+{{ $c['dial'] }})
            </option>
          @endforeach
        </select>
        <input name="phone" value="{{ old('phone') }}" placeholder="71234567" required minlength="6" maxlength="20" class="input" style="flex:1;">
      </div>
    </div>
    @error('phone')<div style="color:#b00020;">{{ $message }}</div>@enderror
    @error('country')<div style="color:#b00020;">{{ $message }}</div>@enderror

    <button type="submit" class="btn-primary">Enviar código</button>
  </form>

  <form method="GET" action="{{ route('login.phone.password.show') }}" style="margin-top:1rem;">
    <button type="submit" class="btn-secondary">Volver</button>
  </form>
</body>
</html>
