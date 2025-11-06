<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrarse en Tably 2.0</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons/css/flag-icons.min.css">
  @vite(['resources/css/auth.css','resources/js/auth.js'])
</head>
<body class="auth-page">
  <h1 style="text-align:center;">Registrarse en Tably 2.0</h1>
  <img src="{{ asset('images/logo.svg') }}" alt="Tably" class="brand-logo" />
  <form method="POST" action="{{ route('register.phone.submit') }}" style="display:flex;flex-direction:column;gap:1rem;">
    @csrf
    <div>
      <div class="label" style="margin-bottom:.4rem;">Teléfono</div>
      <div class="phone-row">
        <div class="flagbox" aria-hidden="true"><span data-flag-icon class="fi fi-{{ strtolower(old('country', $default ?? 'BO')) }}" style="font-size:22px;"></span></div>
        <select data-flag-select id="country-register" name="country" class="input" required style="max-width:180px;">
          @foreach(($countries ?? []) as $c)
            <option value="{{ $c['code'] }}" data-code="{{ $c['code'] }}" {{ (old('country', $default ?? 'BO') === $c['code']) ? 'selected' : '' }}>
              {{ $c['name'] }} (+{{ $c['dial'] }})
            </option>
          @endforeach
        </select>
        <input name="phone" value="{{ old('phone') }}" placeholder="telefono" minlength="6" maxlength="20" class="input" style="flex:1;">
      </div>
    </div>
    @error('country')<div style="color:#b00020;">{{ $message }}</div>@enderror
    @error('phone')<div style="color:#b00020;">{{ $message }}</div>@enderror

    <label>
      Contraseña
      <div class="input-wrap">
        <input id="reg-pass" type="password" name="password" minlength="6" class="input">
        <button type="button" class="toggle-eye" data-target="reg-pass" aria-label="Mostrar contraseña" title="Mostrar"></button>
      </div>
    </label>
    @error('password')<div style="color:#b00020;">{{ $message }}</div>@enderror

    <label>
      Confirmar contraseña
      <div class="input-wrap">
        <input id="reg-pass2" type="password" name="password_confirmation" minlength="6" class="input">
        <button type="button" class="toggle-eye" data-target="reg-pass2" aria-label="Mostrar contraseña" title="Mostrar"></button>
      </div>
    </label>

    <button type="submit" class="btn-primary">Registrarme</button>
  </form>

  <p style="margin-top:1rem;">
    ¿Ya tenés cuenta? <a href="{{ route('login.phone.password.show') }}">Iniciar sesión con teléfono + contraseña</a>
  </p>
</body>
</html>
