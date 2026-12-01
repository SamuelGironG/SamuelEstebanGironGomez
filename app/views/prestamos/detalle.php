<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
$prestamo = isset($prestamo) ? $prestamo : [];
// Variable que entrega PrestamoController::detalle(): $prestamo
$title = 'Detalle del préstamo | Sistema de Préstamo de Equipos';
$active = 'prestamos';

$estado = $prestamo['nombre_estado'];
$clase = 'badge';
if ($estado == 'En cola') $clase .= ' badge-orange';
elseif ($estado == 'Vigente') $clase .= ' badge-blue';
elseif ($estado == 'Finalizado') $clase .= ' badge-green';

$equipo = trim($prestamo['nombre_tipo'] . ' ' . $prestamo['nombre_marca'] . ' ' . $prestamo['nombre_modelo']);
$codigoP = 'P-' . str_pad($prestamo['id_prestamo'], 4, '0', STR_PAD_LEFT);

// Fecha de entrega: queda vacía hasta que un administrador confirma la entrega.
$entrega = '—';
if ($prestamo['fecha_entrega_equipo'] != '') {
    $entrega = date('d/m/Y', strtotime($prestamo['fecha_entrega_equipo']));
} elseif ($estado == 'En cola') {
    $entrega = 'Pendiente de confirmar';
}

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><a href="index.php?action=prestamos">Préstamos</a> / <span><?php echo htmlspecialchars($codigoP); ?></span></p>
    <div class="page-head page-head-simple">
      <div>
        <h1>Préstamo <?php echo htmlspecialchars($codigoP); ?></h1>
        <p>Datos de la solicitud y fechas de devolución.</p>
      </div>
      <a class="btn-outline" href="index.php?action=prestamos">Volver a préstamos</a>
    </div>

    <div class="detalle-grid">
      <section class="card">
        <h2>Equipo</h2>
        <dl class="detalle">
          <div><dt>Código</dt><dd><?php echo htmlspecialchars($prestamo['codigo']); ?></dd></div>
          <div><dt>Equipo</dt><dd><?php echo htmlspecialchars($equipo); ?></dd></div>
          <div><dt>Ambiente</dt><dd><?php echo htmlspecialchars($prestamo['nombre_ambiente'] != '' ? $prestamo['nombre_ambiente'] : '—'); ?></dd></div>
        </dl>
      </section>

      <section class="card">
        <h2>Solicitante</h2>
        <dl class="detalle">
          <div><dt>Nombre</dt><dd><?php echo htmlspecialchars($prestamo['nombre'] . ' ' . $prestamo['apellido']); ?></dd></div>
          <div><dt>Documento</dt><dd><?php echo htmlspecialchars($prestamo['id_usuario_aprendiz']); ?></dd></div>
          <div><dt>Correo</dt><dd><?php echo htmlspecialchars($prestamo['correo']); ?></dd></div>
          <div><dt>Teléfono</dt><dd><?php echo htmlspecialchars($prestamo['telefono'] != '' ? $prestamo['telefono'] : '—'); ?></dd></div>
        </dl>
      </section>

      <section class="card">
        <h2>Fechas y estado</h2>
        <dl class="detalle">
          <div><dt>Estado</dt><dd><span class="<?php echo $clase; ?>"><?php echo htmlspecialchars($estado); ?></span></dd></div>
          <div><dt>Solicitud</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($prestamo['fecha_prestamo_solicitud']))); ?></dd></div>
          <div><dt>Entrega</dt><dd><?php echo htmlspecialchars($entrega); ?></dd></div>
          <div><dt>Devolución programada</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($prestamo['fecha_devolucion_programada']))); ?></dd></div>
          <?php if ($estado == 'En cola'): ?>
            <div><dt>Posición en el turno</dt><dd><?php echo htmlspecialchars($prestamo['posicion_turno']); ?></dd></div>
          <?php endif; ?>
          <?php if ($prestamo['fecha_devuelto'] != ''): ?>
            <div><dt>Devuelto el</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($prestamo['fecha_devuelto']))); ?></dd></div>
          <?php endif; ?>
          <?php if ($prestamo['fecha_cancelacion'] != ''): ?>
            <div><dt>Cancelado el</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($prestamo['fecha_cancelacion']))); ?></dd></div>
          <?php endif; ?>
        </dl>
      </section>
    </div>

    <?php if ($estado == 'En cola'): ?>
      <?php
        // La entrega solo se puede confirmar si el equipo está disponible y la solicitud es la primera del turno.
        $motivo = '';
        if ($prestamo['estado_equipo'] != 'Disponible') {
            $motivo = 'El equipo está ' . strtolower($prestamo['estado_equipo']) . '.';
        } elseif ($prestamo['posicion_turno'] != 1) {
            $motivo = 'Esta solicitud espera su turno.';
        }
      ?>
      <div class="form-actions">
        <?php if ($motivo != ''): ?>
          <span class="nota"><?php echo htmlspecialchars('Entrega pendiente. ' . $motivo); ?></span>
        <?php endif; ?>
        <form method="post" action="index.php?action=cancelar_prestamo"
              data-confirm="<?php echo htmlspecialchars('¿Cancelar la solicitud ' . $codigoP . '?'); ?>">
          <input type="hidden" name="id" value="<?php echo (int) $prestamo['id_prestamo']; ?>">
          <button type="submit" class="btn-secondary">Cancelar solicitud</button>
        </form>
        <?php if ($motivo == ''): ?>
          <form method="post" action="index.php?action=confirmar_entrega"
                data-confirm="<?php echo htmlspecialchars('¿Confirmar que se entregó ' . $prestamo['codigo'] . ' a ' . $prestamo['nombre'] . ' ' . $prestamo['apellido'] . '?'); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $prestamo['id_prestamo']; ?>">
            <button type="submit" class="btn-add">Confirmar entrega</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
<script src="js/confirmar.js?v=1"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
