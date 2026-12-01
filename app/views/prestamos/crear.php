<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
// Variables que entrega PrestamoController::crear(): $usuario (quien tiene la sesión iniciada),
// $equipos (los disponibles)
$equipos = isset($equipos) ? $equipos : [];
$manana = date('Y-m-d', strtotime('+1 day')); // la devolución no puede ser hoy ni antes
$title = 'Solicitud de préstamo | Sistema de Préstamo de Equipos';
$active = 'prestamos';

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><a href="index.php?action=prestamos">Préstamos</a> / <span>Solicitud</span></p>
    <div class="page-head page-head-simple">
      <div>
        <h1>Solicitud de préstamo de equipos</h1>
        <p>Completa los datos para reservar un equipo disponible.</p>
      </div>
    </div>

    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <form id="formSolicitud" class="solicitud-grid" action="index.php?action=crear_prestamo" method="post">
      <div class="solicitud-columna">

        <section class="card">
          <h2>Solicitante</h2>
          <p class="card-sub">Persona que recibirá el equipo: quien tiene la sesión iniciada.</p>
          <div class="form-grid campo">
            <div class="form-group">
              <label for="documento">Documento</label>
              <input type="text" id="documento" value="<?php echo htmlspecialchars($usuario['documento']); ?>" readonly>
            </div>
            <div class="form-group">
              <label for="solicitante">Nombre</label>
              <input type="text" id="solicitante" value="<?php echo htmlspecialchars(trim($usuario['nombre'] . ' ' . $usuario['apellido'])); ?>" readonly>
            </div>
          </div>
        </section>

        <section class="card">
          <h2>Equipo</h2>
          <p class="card-sub">Solo se listan los equipos disponibles.</p>
          <div class="form-group campo">
            <label for="codigo">Código del equipo</label>
            <select id="codigo" name="codigo" required>
              <?php if (empty($equipos)): ?>
                <option value="">No hay equipos disponibles</option>
              <?php else: ?>
                <option value="" selected>Seleccionar equipo…</option>
              <?php endif; ?>
              <?php // Una opción por equipo disponible; los data-... los usa prestamo-crear.js para mostrar la tarjeta. ?>
              <?php foreach ($equipos as $eq): ?>
                <?php
                  $nombre = trim($eq['nombre_tipo'] . ' ' . $eq['nombre_marca'] . ' ' . $eq['nombre_modelo']);
                  $detalle = trim($eq['nombre_tipo'] . ' · ' . ($eq['nombre_ambiente'] != '' ? $eq['nombre_ambiente'] : 'Sin ambiente'));
                ?>
                <option value="<?php echo htmlspecialchars($eq['serial']); ?>" data-nombre="<?php echo htmlspecialchars($nombre); ?>" data-detalle="<?php echo htmlspecialchars($detalle); ?>">
                  <?php echo htmlspecialchars($eq['serial'] . ' · ' . $nombre); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="equipo-tarjeta" id="equipoTarjeta" hidden>
            <span class="equipo-icono" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
            </span>
            <div class="equipo-texto">
              <strong id="equipoNombre">—</strong>
              <span id="equipoDetalle">—</span>
            </div>
            <span class="badge badge-green">Disponible</span>
          </div>
        </section>

        <section class="card">
          <h2>Fechas</h2>
          <p class="card-sub">Define cuándo debe volver el equipo. La fecha de entrega la registra un administrador al confirmar la entrega.</p>
          <div class="form-grid campo">
            <div class="form-group">
              <label for="fechaSolicitud">Fecha de solicitud</label>
              <input type="text" id="fechaSolicitud" value="<?php echo htmlspecialchars(date('d/m/Y')); ?>" readonly>
              <small>Se registra automáticamente.</small>
            </div>
            <div class="form-group">
              <label for="fechaDevolucion">Devolución programada</label>
              <input type="date" id="fechaDevolucion" name="fecha_devolucion" min="<?php echo htmlspecialchars($manana); ?>" required>
              <small>Debe ser posterior a hoy.</small>
            </div>
          </div>
        </section>

        <div class="form-actions">
          <a href="index.php?action=prestamos" class="btn-secondary">Cancelar</a>
          <button type="submit" class="btn-add" id="btnEnviar" <?php echo empty($equipos) ? 'disabled' : ''; ?>>Enviar solicitud</button>
        </div>
      </div>

      <aside class="card resumen">
        <h2>Resumen</h2>
        <p class="card-sub">Así quedará la solicitud.</p>
        <dl>
          <div><dt>Equipo</dt><dd id="resumenEquipo">—</dd></div>
          <div><dt>Estado</dt><dd><span class="badge badge-orange">En cola</span></dd></div>
          <div><dt>Posición en el turno</dt><dd>Al enviar</dd></div>
          <div><dt>Entrega</dt><dd>Pendiente de confirmar</dd></div>
        </dl>
        <p class="resumen-nota">La posición en el turno se asigna al enviar. Al enviarla, los administradores reciben una notificación de entrega pendiente y confirman la entrega.</p>
      </aside>
    </form>
<script src="js/prestamo-crear.js?v=2"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
