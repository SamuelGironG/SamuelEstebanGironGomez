<?php
// Mensaje de error y correo escrito (para no borrarlo si el inicio de sesión falla).
$error = $error ?? '';
$correo = $correo ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar sesión | Sistema de Préstamo de Equipos</title>
  <link rel="stylesheet" href="css/login.css?v=3">
</head>
<body>
  <main class="login-shell">
    <section class="login-card" aria-labelledby="login-title">
      <header class="login-header">
        <h1 id="login-title">Iniciar sesión</h1>
        <p>Ingresa con tu correo y contraseña.</p>
      </header>

      <?php if ($error !== ''): ?>
        <div class="alert-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>

      <form class="login-form" action="index.php?action=login" method="post" novalidate>
        <div class="field">
          <label for="correo">Correo electrónico</label>
          <input
            type="email"
            id="correo"
            name="correo"
            placeholder="nombre@correo.com"
            autocomplete="email"
            required
            value="<?php echo htmlspecialchars($correo, ENT_QUOTES, 'UTF-8'); ?>"
          >
        </div>

        <div class="field">
          <label for="password">Contraseña</label>
          <input
            type="password"
            id="password"
            name="password"
            placeholder="Tu contraseña"
            autocomplete="current-password"
            required
          >
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-primary">Ingresar</button>
        </div>
      </form>

      <p class="login-footer">Acceso exclusivo para administradores.</p>
    </section>
  </main>
</body>
</html>
