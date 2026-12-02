<?php
// Cada vista define $active con su sección; el enlace de esa sección se marca en el menú.
$active = $active ?? '';
// Devuelve la clase del enlace del menú: 'active' si es la página actual.
function navClass($key, $active) {
    return $key === $active ? 'nav-link active' : 'nav-link';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($title ?? 'Sistema de Préstamo de Equipos', ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="stylesheet" href="css/dashboard.css?v=22">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php?action=equipos">Préstamos</a>
      <nav class="nav" aria-label="Principal">
        <a class="<?php echo navClass('equipos', $active); ?>" href="index.php?action=equipos">Equipos</a>
        <a class="<?php echo navClass('usuarios', $active); ?>" href="index.php?action=usuarios">Usuarios</a>
        <a class="<?php echo navClass('prestamos', $active); ?>" href="index.php?action=prestamos">Préstamos</a>
        <a class="<?php echo navClass('devoluciones', $active); ?>" href="index.php?action=devoluciones">Devoluciones</a>
        <a class="<?php echo navClass('mantenimiento', $active); ?>" href="#">Mantenimiento</a>
        <a class="<?php echo navClass('multas', $active); ?>" href="index.php?action=multas">Multas</a>
        <?php // Entregas pendientes que calculó index.php; se muestran en la campana. ?>
        <?php $cuantasEntregas = isset($GLOBALS['entregasPendientes']) ? (int) $GLOBALS['entregasPendientes'] : 0; ?>
        <a class="<?php echo navClass('entregas', $active); ?> nav-bell" href="index.php?action=entregas"
           title="Entregas pendientes" aria-label="Entregas pendientes: <?php echo $cuantasEntregas; ?>">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
          <?php if ($cuantasEntregas > 0): ?><span class="bell-count"><?php echo $cuantasEntregas; ?></span><?php endif; ?>
        </a>
        <a class="nav-link nav-link-logout" href="index.php?action=logout">Salir</a>
      </nav>
    </div>
  </header>
  <main class="page">
