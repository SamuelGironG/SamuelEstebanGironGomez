<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
// Variable que entrega DevolucionController::index(): $devoluciones
$devoluciones = isset($devoluciones) ? $devoluciones : [];
$title = 'Devoluciones | Sistema de Préstamo de Equipos';
$active = 'devoluciones';

// Una devolución es "con retraso" si se hizo después de la fecha programada.
$totalConRetraso = 0;
foreach ($devoluciones as $d) {
    if ($d['dias_retraso'] > 0) {
        $totalConRetraso++;
    }
}
$totalATiempo = count($devoluciones) - $totalConRetraso;

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><span>Devoluciones</span></p>
    <section class="page-head">
      <div>
        <h1>Devoluciones</h1>
        <p>Revisa los equipos devueltos y en qué estado se recibieron.</p>
      </div>
      <div class="head-actions">
        <a class="btn-add" href="index.php?action=crear_devolucion">+ Registrar devolución</a>
      </div>
    </section>

    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <section class="panel">
      <div class="panel-bar">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
          </svg>
          <input class="search" id="buscador" type="search" placeholder="Buscar por préstamo, equipo o documento" aria-label="Buscar">
        </div>
        <div class="chips" role="group" aria-label="Filtros">
          <button type="button" class="chip active" data-tipo="">Todas <span class="seg-count"><?php echo count($devoluciones); ?></span></button>
          <button type="button" class="chip" data-tipo="atiempo">A tiempo <span class="seg-count"><?php echo $totalATiempo; ?></span></button>
          <button type="button" class="chip" data-tipo="conretraso">Con retraso <span class="seg-count"><?php echo $totalConRetraso; ?></span></button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>PRÉSTAMO</th>
              <th>EQUIPO</th>
              <th>SOLICITANTE</th>
              <th>PROGRAMADA</th>
              <th>DEVUELTO</th>
              <th>ESTADO DEL EQUIPO</th>
              <th>OBSERVACIONES</th>
              <th class="col-acciones"><span class="sr-only">Acción</span></th>
            </tr>
          </thead>
          <tbody id="equiposBody">
            <tr id="sinResultados" hidden>
              <td colspan="8" class="empty">Ninguna devolución coincide con el filtro.</td>
            </tr>
            <?php if (empty($devoluciones)): ?>
              <tr>
                <td colspan="8" class="empty">No hay devoluciones registradas.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($devoluciones as $d): ?>
                <?php
                  $codigoP = 'P-' . str_pad($d['id_prestamo'], 4, '0', STR_PAD_LEFT);
                  $equipo = trim($d['nombre_tipo'] . ' ' . $d['nombre_marca'] . ' ' . $d['nombre_modelo']);
                  $solicitante = trim($d['nombre'] . ' ' . $d['apellido']);

                  // Retraso: días entre la fecha programada y la fecha en que se devolvió.
                  $dias = $d['dias_retraso'];
                  $grupo = $dias > 0 ? 'conretraso' : 'atiempo';
                  $nota = 'A tiempo';
                  $claseNota = 'nota';
                  if ($dias > 0) {
                      $nota = $dias . ($dias == 1 ? ' día de retraso' : ' días de retraso');
                      $claseNota .= ' nota-roja';
                  }

                  // Color de la etiqueta según cómo llegó el equipo.
                  $clase = 'badge';
                  if ($d['condicion'] == 'Buen estado') $clase .= ' badge-green';
                  elseif ($d['condicion'] == 'Con desgaste') $clase .= ' badge-orange';
                  elseif ($d['condicion'] == 'Dañado') $clase .= ' badge-red';
                ?>
                <tr data-tipo="<?php echo $grupo; ?>"
                    data-texto="<?php echo htmlspecialchars(mb_strtolower($codigoP . ' ' . $d['codigo'] . ' ' . $equipo . ' ' . $solicitante . ' ' . $d['id_usuario_aprendiz'])); ?>">
                  <td class="name"><a class="enlace-fila" href="index.php?action=detalle_devolucion&amp;id=<?php echo (int) $d['id_devolucion']; ?>"><?php echo htmlspecialchars($codigoP); ?></a></td>
                  <td>
                    <div class="equipo-celda">
                      <span class="equipo-icono" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
                      </span>
                      <div>
                        <strong><?php echo htmlspecialchars($equipo != '' ? $equipo : 'Equipo'); ?></strong>
                        <span class="nota"><?php echo htmlspecialchars($d['codigo']); ?></span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <strong class="solicitante"><?php echo htmlspecialchars($solicitante); ?></strong>
                    <span class="nota"><?php echo htmlspecialchars($d['id_usuario_aprendiz']); ?></span>
                  </td>
                  <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($d['fecha_devolucion_programada']))); ?></td>
                  <td>
                    <?php echo htmlspecialchars(date('d/m/Y', strtotime($d['fecha_devolucion']))); ?>
                    <span class="<?php echo $claseNota; ?>"><?php echo htmlspecialchars($nota); ?></span>
                  </td>
                  <td><span class="<?php echo $clase; ?>"><?php echo htmlspecialchars($d['condicion']); ?></span></td>
                  <td class="celda-observaciones"><?php echo htmlspecialchars($d['observaciones'] != '' ? $d['observaciones'] : '—'); ?></td>
                  <td class="col-acciones">
                    <a class="btn-outline btn-fila" href="index.php?action=detalle_devolucion&amp;id=<?php echo (int) $d['id_devolucion']; ?>">Ver detalle</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="panel-foot">
        <span>Mostrando <span id="contador"><?php echo count($devoluciones); ?></span> de <span id="total"><?php echo count($devoluciones); ?></span> devoluciones</span>
        <div class="pager" id="paginador" hidden>
          <button type="button" id="btnAnterior" disabled>Anterior</button>
          <span id="paginaInfo"></span>
          <button type="button" id="btnSiguiente" disabled>Siguiente</button>
        </div>
      </div>
    </section>
<script src="js/listado.js?v=6"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
