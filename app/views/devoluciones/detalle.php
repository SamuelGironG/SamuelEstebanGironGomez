<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
$devolucion = isset($devolucion) ? $devolucion : [];
// Variable que entrega DevolucionController::detalle(): $devolucion
$title = 'Detalle de la devolución | Sistema de Préstamo de Equipos';
$active = 'devoluciones';

$codigoP = 'P-' . str_pad($devolucion['id_prestamo'], 4, '0', STR_PAD_LEFT);
$equipo = trim($devolucion['nombre_tipo'] . ' ' . $devolucion['nombre_marca'] . ' ' . $devolucion['nombre_modelo']);

$clase = 'badge';
if ($devolucion['condicion'] == 'Buen estado') $clase .= ' badge-green';
elseif ($devolucion['condicion'] == 'Con desgaste') $clase .= ' badge-orange';
elseif ($devolucion['condicion'] == 'Dañado') $clase .= ' badge-red';

$dias = $devolucion['dias_retraso'];
$puntualidad = 'A tiempo';
if ($dias > 0) {
    $puntualidad = $dias . ($dias == 1 ? ' día de retraso' : ' días de retraso');
}

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><a href="index.php?action=devoluciones">Devoluciones</a> / <span>Devolución de <?php echo htmlspecialchars($codigoP); ?></span></p>
    <div class="page-head page-head-simple">
      <div>
        <h1>Devolución de <?php echo htmlspecialchars($codigoP); ?></h1>
        <p>Estado en que se recibió el equipo y quién lo registró.</p>
      </div>
      <a class="btn-outline" href="index.php?action=devoluciones">Volver a devoluciones</a>
    </div>

    <div class="detalle-grid">
      <section class="card">
        <h2>Equipo</h2>
        <dl class="detalle">
          <div><dt>Código</dt><dd><?php echo htmlspecialchars($devolucion['codigo']); ?></dd></div>
          <div><dt>Equipo</dt><dd><?php echo htmlspecialchars($equipo); ?></dd></div>
          <div><dt>Ambiente</dt><dd><?php echo htmlspecialchars($devolucion['nombre_ambiente'] != '' ? $devolucion['nombre_ambiente'] : '—'); ?></dd></div>
          <div><dt>Préstamo</dt><dd><a class="enlace-fila" href="index.php?action=detalle_prestamo&amp;id=<?php echo (int) $devolucion['id_prestamo']; ?>"><?php echo htmlspecialchars($codigoP); ?></a></dd></div>
        </dl>
      </section>

      <section class="card">
        <h2>Solicitante</h2>
        <dl class="detalle">
          <div><dt>Nombre</dt><dd><?php echo htmlspecialchars($devolucion['nombre'] . ' ' . $devolucion['apellido']); ?></dd></div>
          <div><dt>Documento</dt><dd><?php echo htmlspecialchars($devolucion['id_usuario_aprendiz']); ?></dd></div>
          <div><dt>Correo</dt><dd><?php echo htmlspecialchars($devolucion['correo']); ?></dd></div>
          <div><dt>Teléfono</dt><dd><?php echo htmlspecialchars($devolucion['telefono'] != '' ? $devolucion['telefono'] : '—'); ?></dd></div>
        </dl>
      </section>

      <section class="card">
        <h2>Devolución</h2>
        <dl class="detalle">
          <div><dt>Estado del equipo</dt><dd><span class="<?php echo $clase; ?>"><?php echo htmlspecialchars($devolucion['condicion']); ?></span></dd></div>
          <div><dt>Entrega</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($devolucion['fecha_entrega_equipo']))); ?></dd></div>
          <div><dt>Devolución programada</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($devolucion['fecha_devolucion_programada']))); ?></dd></div>
          <div><dt>Devuelto el</dt><dd><?php echo htmlspecialchars(date('d/m/Y', strtotime($devolucion['fecha_devolucion']))); ?></dd></div>
          <div><dt>Puntualidad</dt><dd><?php echo htmlspecialchars($puntualidad); ?></dd></div>
          <div><dt>Registrado por</dt><dd><?php echo htmlspecialchars($devolucion['admin_nombre'] . ' ' . $devolucion['admin_apellido']); ?></dd></div>
        </dl>
      </section>
    </div>

    <section class="card">
      <h2>Observaciones</h2>
      <p class="observaciones-texto"><?php echo htmlspecialchars($devolucion['observaciones'] != '' ? $devolucion['observaciones'] : 'Sin observaciones.'); ?></p>
    </section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
