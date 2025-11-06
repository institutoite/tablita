<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verificar registro</title>
  @vite(['resources/css/auth.css','resources/js/auth.js'])
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flag-icons/css/flag-icons.min.css">
</head>
<body class="auth-page">
  <h1>Verifica tu registro</h1>

  <form method="POST" action="{{ route('register.verify.submit') }}" style="display:flex;flex-direction:column;gap:1rem;">
    @csrf
    <label>
      Código de validación
      <input name="code" inputmode="numeric" minlength="4" maxlength="16" required class="input">
    </label>
    @error('code')<div style="color:#b00020;">{{ $message }}</div>@enderror

    <button type="submit" class="btn-primary">Validar y entrar</button>
  </form>

  <div style="margin-top:1rem;color:var(--secondary);">
    Si no te llegó un código a tu WhatsApp, haz clic aquí:
    <form method="POST" action="{{ route('register.verify.resend') }}" target="_blank" style="display:inline;margin-left:.5rem;">
      @csrf
      <button type="submit" class="btn-secondary">Reenviar</button>
    </form>
  </div>
</body>
</html>
