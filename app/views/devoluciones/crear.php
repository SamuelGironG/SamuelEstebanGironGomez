<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
$condiciones = isset($condiciones) ? $condiciones : [];
$hoy = isset($hoy) ? $hoy : '';
// Variables que entrega DevolucionController::crear(): $usuario (quien registra), $prestamos (los vigentes),
// $condiciones (Buen estado, Con desgaste, Dañado) y $hoy (AAAA-MM-DD)
$prestamos = isset($prestamos) ? $prestamos : [];
$title = 'Registrar devolución | Sistema de Préstamo de Equipos';
$active = 'devoluciones';

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><a href="index.php?action=devoluciones">Devoluciones</a> / <span>Registrar devolución</span></p>
    <div class="page-head page-head-simple">
      <div>
        <h1>Registro de devolución de equipos</h1>
        <p>Confirma la entrega del equipo y deja constancia de su estado.</p>
      </div>
    </div>

    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <form id="formDevolucion" class="solicitud-grid" action="index.php?action=crear_devolucion" method="post">
      <div class="solicitud-columna">

        <section class="card">
          <h2>Préstamo</h2>
          <p class="card-sub">Selecciona el préstamo que se está devolviendo.</p>
          <div class="form-group campo">
            <label for="id_prestamo">Préstamo activo</label>
            <select id="id_prestamo" name="id_prestamo" required>
              <?php if (empty($prestamos)): ?>
                <option value="">No hay préstamos activos</option>
              <?php else: ?>
                <option value="" selected>Seleccionar préstamo…</option>
              <?php endif; ?>
              <?php // Una opción por préstamo vigente; los data-... los usa devolucion-crear.js para el resumen. ?>
              <?php foreach ($prestamos as $p): ?>
                <?php $codigoP = 'P-' . str_pad($p['id_prestamo'], 4, '0', STR_PAD_LEFT); ?>
                <option value="<?php echo $p['id_prestamo']; ?>"
                        data-prestamo="<?php echo htmlspecialchars($codigoP); ?>"
                        data-equipo="<?php echo htmlspecialchars($p['codigo']); ?>"
                        data-nombre="<?php echo htmlspecialchars($p['nombre_equipo']); ?>"
                        data-tipo="<?php echo htmlspecialchars($p['nombre_tipo']); ?>"
                        data-ambiente="<?php echo htmlspecialchars($p['nombre_ambiente']); ?>"
                        data-entrega="<?php echo htmlspecialchars(substr($p['fecha_entrega_equipo'], 0, 10)); ?>">
                  <?php echo htmlspecialchars($codigoP . ' · ' . $p['codigo'] . ' · ' . $p['nombre_equipo'] . ' (' . $p['solicitante'] . ')'); ?>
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
            <span class="badge badge-blue">En uso</span>
          </div>
        </section>

        <section class="card">
          <h2>Devolución</h2>
          <p class="card-sub">Fecha y condición en que se recibe el equipo.</p>
          <div class="form-group campo">
            <label for="fechaDevolucion">Fecha de devolución</label>
            <input type="date" id="fechaDevolucion" name="fecha_devolucion" value="<?php echo htmlspecialchars($hoy); ?>" max="<?php echo htmlspecialchars($hoy); ?>" required>
          </div>

          <div class="campo">
            <span class="etiqueta-grupo">Estado del equipo</span>
            <div class="opciones-estado" id="opcionesEstado">
              <?php // Tres opciones de estado del equipo; la primera (Buen estado) viene marcada. ?>
              <?php foreach ($condiciones as $i => $condicion): ?>
                <label class="opcion-estado <?php echo $i == 0 ? 'seleccionada' : ''; ?>">
                  <input type="radio" name="condicion" value="<?php echo htmlspecialchars($condicion); ?>" <?php echo $i == 0 ? 'checked' : ''; ?>>
                  <span><?php echo htmlspecialchars($condicion); ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </section>

        <section class="card">
          <h2>Observaciones</h2>
          <p class="card-sub">Opcional.</p>
          <div class="form-group campo">
            <label for="observaciones">Detalles de la devolución</label>
            <textarea id="observaciones" name="observaciones" rows="5" maxlength="1000"
                      placeholder="Ej.: faltantes, accesorios entregados o daños visibles"></textarea>
            <small>Describe cualquier novedad que deba quedar registrada.</small>
          </div>
        </section>

        <div class="form-actions">
          <a href="index.php?action=devoluciones" class="btn-secondary">Cancelar</a>
          <button type="submit" class="btn-add" <?php echo empty($prestamos) ? 'disabled' : ''; ?>>Registrar devolución</button>
        </div>
      </div>

      <aside class="card resumen">
        <h2>Resumen</h2>
        <p class="card-sub">Así quedará el registro.</p>
        <dl>
          <div><dt>Préstamo</dt><dd id="resumenPrestamo">—</dd></div>
          <div><dt>Equipo</dt><dd id="resumenEquipo">—</dd></div>
          <div><dt>Fecha</dt><dd id="resumenFecha">—</dd></div>
          <div><dt>Estado del equipo</dt><dd><span class="badge badge-green" id="resumenCondicion">Buen estado</span></dd></div>
          <div><dt>Registrado por</dt><dd><?php echo htmlspecialchars(trim($usuario['nombre'] . ' ' . $usuario['apellido'])); ?></dd></div>
        </dl>
        <p class="resumen-nota">El usuario que registra la devolución se guarda automáticamente. Al registrarla, el préstamo queda finalizado y el equipo cambia de estado: un equipo dañado pasa a mantenimiento y los demás quedan disponibles.</p>
      </aside>
    </form>
<script src="js/devolucion-crear.js?v=2"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
