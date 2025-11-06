<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nueva contraseña</title>
  @vite(['resources/css/auth.css','resources/js/auth.js'])
</head>
<body class="auth-page">
  <h1>Definir nueva contraseña</h1>

  <form method="POST" action="{{ route('password.phone.new.submit') }}" style="display:flex;flex-direction:column;gap:1rem;">
    @csrf

    <label>
      Nueva contraseña
      <div class="input-wrap">
        <input id="np-pass" type="password" name="password" required minlength="6" class="input">
        <button type="button" class="toggle-eye" data-target="np-pass" aria-label="Mostrar contraseña" title="Mostrar"></button>
      </div>
    </label>

    <label>
      Confirmar contraseña
      <div class="input-wrap">
        <input id="np-pass2" type="password" name="password_confirmation" required minlength="6" class="input">
        <button type="button" class="toggle-eye" data-target="np-pass2" aria-label="Mostrar contraseña" title="Mostrar"></button>
      </div>
    </label>

    @error('password')<div style="color:#b00020;">{{ $message }}</div>@enderror

    <button type="submit" class="btn-primary">Guardar y entrar</button>
  </form>
</body>
</html>
