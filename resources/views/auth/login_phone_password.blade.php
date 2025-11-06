<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ingresar con teléfono + contraseña</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons/css/flag-icons.min.css">
  @vite(['resources/css/auth.css','resources/js/auth.js'])
</head>
<body class="auth-page">
  <h1>Ingresar</h1>
  <form method="POST" action="{{ route('login.phone.password.submit') }}" style="display:flex;flex-direction:column;gap:1rem;">
    @csrf
    <div>
      <div class="label" style="margin-bottom:.4rem;">Teléfono</div>
      <div class="phone-row">
        <div class="flagbox" aria-hidden="true"><span data-flag-icon class="fi fi-{{ strtolower(old('country', $default ?? 'BO')) }}" style="font-size:22px;"></span></div>
        <select data-flag-select id="country-login" name="country" class="input" style="max-width:180px;">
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

    <label>
      Contraseña
      <div class="input-wrap">
        <input id="login-pass" type="password" name="password" required class="input">
        <button type="button" class="toggle-eye" data-target="login-pass" aria-label="Mostrar contraseña" title="Mostrar"></button>
      </div>
    </label>

    <button type="submit" class="btn-primary">Entrar</button>
  </form>

  <p style="margin-top:1rem;">
    ¿No tenés cuenta? <a href="{{ route('register.phone.show') }}">Registrate</a>
  </p>

  <p style="margin-top:.25rem;">
    ¿Olvidaste tu contraseña? <a href="{{ route('password.phone.request') }}">Recupérala por WhatsApp</a>
  </p>

</body>
</html>
