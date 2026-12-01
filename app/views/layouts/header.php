<?php
$active = $active ?? '';
function navClass(string $key, string $active): string {
    return $key === $active ? 'nav-link active' : 'nav-link';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($title ?? 'Sistema de Préstamo de Equipos', ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="stylesheet" href="css/dashboard.css?v=12">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php?action=equipos">Préstamos</a>
      <nav class="nav" aria-label="Principal">
        <a class="<?php echo navClass('equipos', $active); ?>" href="index.php?action=equipos">Equipos</a>
        <a class="<?php echo navClass('usuarios', $active); ?>" href="#">Usuarios</a>
        <a class="<?php echo navClass('prestamos', $active); ?>" href="#">Préstamos</a>
        <a class="<?php echo navClass('devoluciones', $active); ?>" href="#">Devoluciones</a>
        <a class="<?php echo navClass('mantenimiento', $active); ?>" href="#">Mantenimiento</a>
        <a class="<?php echo navClass('multas', $active); ?>" href="#">Multas</a>
        <a class="nav-link nav-link-logout" href="index.php?action=logout">Salir</a>
      </nav>
    </div>
  </header>
  <main class="page">
