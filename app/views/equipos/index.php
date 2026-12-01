<?php
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$equipos = $equipos ?? [];
$totales = $totales ?? ['total' => 0, 'disponible' => 0, 'prestado' => 0, 'mantenimiento' => 0];
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Equipos electrónicos | Sistema de Préstamo de Equipos</title>
  <link rel="stylesheet" href="css/dashboard.css?v=4">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php?action=equipos">Préstamos</a>
      <nav class="nav" aria-label="Principal">
        <a class="nav-link active" href="index.php?action=equipos">Equipos</a>
        <a class="nav-link" href="#">Usuarios</a>
        <a class="nav-link" href="#">Préstamos</a>
        <a class="nav-link" href="#">Devoluciones</a>
        <a class="nav-link" href="#">Mantenimiento</a>
        <a class="nav-link" href="#">Multas</a>
        <a class="nav-link nav-link-logout" href="index.php?action=logout">Salir</a>
      </nav>
    </div>
  </header>

  <main class="page">
    <section class="page-head">
      <div>
        <h1>Equipos electrónicos</h1>
        <p>Consulta, filtra y gestiona los equipos registrados.</p>
      </div>
      <a class="btn-add" href="#">+ Agregar equipo</a>
    </section>

    <section class="stats" aria-label="Resumen">
      <div class="stat">
        <p class="stat-label">Total de equipos</p>
        <p class="stat-value"><?php echo (int) $totales['total']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label">Disponibles</p>
        <p class="stat-value"><?php echo (int) $totales['disponible']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label">En uso</p>
        <p class="stat-value"><?php echo (int) $totales['prestado']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label">En mantenimiento</p>
        <p class="stat-value"><?php echo (int) $totales['mantenimiento']; ?></p>
      </div>
    </section>

    <section class="panel">
      <div class="panel-bar">
        <input class="search" type="search" placeholder="Buscar por nombre o código" aria-label="Buscar">
        <div class="chips">
          <button type="button" class="chip active">Todos</button>
          <button type="button" class="chip">Computadores</button>
          <button type="button" class="chip">Audiovisual</button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>EQUIPO</th>
              <th>CÓDIGO</th>
              <th>CATEGORÍA</th>
              <th>UBICACIÓN</th>
              <th>ESTADO</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($equipos)): ?>
              <tr>
                <td colspan="5" class="empty">No hay equipos registrados.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($equipos as $eq): ?>
                <?php
                  $nombre = trim((string) (($eq['nombre_tipo'] ?? '') . ' ' . ($eq['nombre_marca'] ?? '') . ' ' . ($eq['nombre_modelo'] ?? '')));
                  $estado = (string) ($eq['nombre_estado'] ?? '');
                  $ek = strtolower($estado);
                  $cls = 'badge';
                  if (str_contains($ek, 'dispon')) $cls .= ' badge-green';
                  elseif (str_contains($ek, 'presta')) $cls .= ' badge-orange';
                  elseif (str_contains($ek, 'manten')) $cls .= ' badge-red';
                ?>
                <tr>
                  <td class="name"><?php echo e($nombre !== '' ? $nombre : 'Equipo'); ?></td>
                  <td><?php echo e($eq['serial'] ?? ''); ?></td>
                  <td><?php echo e($eq['nombre_tipo'] ?? ''); ?></td>
                  <td><?php echo e($eq['ubicacion'] ?? ''); ?></td>
                  <td><span class="<?php echo e($cls); ?>"><?php echo e($estado); ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="panel-foot">
        <span>Mostrando <?php echo count($equipos); ?> de <?php echo count($equipos); ?> equipos</span>
        <div class="pager">
          <button type="button" disabled>Anterior</button>
          <button type="button" disabled>Siguiente</button>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
