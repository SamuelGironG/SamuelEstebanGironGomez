<?php
// Variable que entrega PrestamoController::entregas(): $pendientes (solicitudes con la entrega por confirmar)
$pendientes = isset($pendientes) ? $pendientes : [];
$title = 'Entregas pendientes | Sistema de Préstamo de Equipos';
$active = 'entregas';
require_once __DIR__ . '/../layouts/ayudas.php';

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><a href="index.php?action=prestamos">Préstamos</a> / <span>Entregas pendientes</span></p>
    <section class="page-head">
      <div>
        <h1>Entregas pendientes</h1>
        <p>Solicitudes que esperan que un administrador confirme la entrega del equipo. Al confirmar se registra la fecha de entrega.</p>
      </div>
    </section>

    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo e($flash['tipo']); ?>" role="status"><?php echo e($flash['texto']); ?></div>
    <?php endif; ?>

    <section class="panel">
      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>PRÉSTAMO</th>
              <th>EQUIPO</th>
              <th>SOLICITANTE</th>
              <th>SOLICITUD</th>
              <th>DEVOLUCIÓN</th>
              <th>TURNO</th>
              <th class="col-acciones"><span class="sr-only">Acción</span></th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pendientes)): ?>
              <tr>
                <td colspan="7" class="empty">No hay entregas pendientes.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($pendientes as $p): ?>
                <?php
                  $codigoP = codigoPrestamo($p['id_prestamo']);
                  $equipo = trim($p['nombre_tipo'] . ' ' . $p['nombre_marca'] . ' ' . $p['nombre_modelo']);
                  $solicitante = trim($p['nombre'] . ' ' . $p['apellido']);

                  // Solo se puede entregar si el equipo está disponible y la solicitud es la primera del turno.
                  $motivo = '';
                  if ($p['estado_equipo'] != 'Disponible') {
                      $motivo = 'El equipo está ' . strtolower($p['estado_equipo']);
                  } elseif ($p['posicion_turno'] != 1) {
                      $motivo = 'Espera su turno';
                  }
                ?>
                <tr>
                  <td class="name"><a class="enlace-fila" href="index.php?action=detalle_prestamo&amp;id=<?php echo (int) $p['id_prestamo']; ?>"><?php echo e($codigoP); ?></a></td>
                  <td>
                    <strong class="solicitante"><?php echo e($equipo != '' ? $equipo : 'Equipo'); ?></strong>
                    <span class="nota"><?php echo e($p['codigo']); ?></span>
                  </td>
                  <td>
                    <strong class="solicitante"><?php echo e($solicitante); ?></strong>
                    <span class="nota"><?php echo e($p['id_usuario_aprendiz']); ?></span>
                  </td>
                  <td><?php echo e(fecha($p['fecha_prestamo_solicitud'])); ?></td>
                  <td><?php echo e(fecha($p['fecha_devolucion_programada'])); ?></td>
                  <td>Posición <?php echo (int) $p['posicion_turno']; ?></td>
                  <td class="col-acciones">
                    <?php if ($motivo == ''): ?>
                      <form method="post" action="index.php?action=confirmar_entrega"
                            data-confirm="<?php echo e('¿Confirmar que se entregó ' . $p['codigo'] . ' a ' . $solicitante . '?'); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $p['id_prestamo']; ?>">
                        <button type="submit" class="btn-add btn-fila">Confirmar entrega</button>
                      </form>
                    <?php else: ?>
                      <span class="nota"><?php echo e($motivo); ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
<script src="js/confirmar.js?v=1"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
