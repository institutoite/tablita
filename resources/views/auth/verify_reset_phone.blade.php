<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verificar código</title>
  @vite(['resources/css/auth.css','resources/js/auth.js'])
</head>
<body class="auth-page">
  <h1>Verificar código</h1>

  <form method="POST" action="{{ route('password.phone.verify.submit') }}" style="display:flex;flex-direction:column;gap:1rem;">
    @csrf
    <label>
      Código de 6 dígitos
      <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required class="input" style="letter-spacing:.2em;text-align:center;font-size:1.1rem;">
    </label>
    @error('code')<div style="color:#b00020;">{{ $message }}</div>@enderror
    <button type="submit" class="btn-primary">Continuar</button>
  </form>

  <div style="margin-top:1rem;color:var(--secondary);">
    Si no te llegó un código a tu WhatsApp, haz clic aquí:
    <form method="POST" action="{{ route('password.phone.verify.resend') }}" target="_blank" style="display:inline;margin-left:.5rem;">
      @csrf
      <button type="submit" class="btn-secondary">Reenviar</button>
    </form>
  </div>

  <form method="GET" action="{{ route('password.phone.request') }}" style="margin-top:1rem;">
    <button type="submit" class="btn-secondary">Volver</button>
  </form>
</body>
</html>
