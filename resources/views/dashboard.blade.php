<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>
  @vite(['resources/css/auth.css'])
</head>
<body class="auth-page">
  <h1>Dashboard</h1>
  <p>Bienvenido. Tu teléfono ha sido verificado correctamente.</p>
  <form method="POST" action="{{ route('logout') }}" style="margin-top:1rem;">
    @csrf
    <button type="submit" class="btn-secondary">Cerrar sesión</button>
  </form>
</body>
</html>
