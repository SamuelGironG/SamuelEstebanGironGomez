<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
// Variable que entrega PrestamoController::index(): $prestamos
$prestamos = isset($prestamos) ? $prestamos : [];
$title = 'Préstamos | Sistema de Préstamo de Equipos';
$active = 'prestamos';

// Cuenta los préstamos activos (en cola o vigentes) y los finalizados (finalizados o cancelados).
$totalActivos = 0;
$totalFinalizados = 0;
foreach ($prestamos as $p) {
    if ($p['nombre_estado'] == 'En cola' || $p['nombre_estado'] == 'Vigente') {
        $totalActivos++;
    } else {
        $totalFinalizados++;
    }
}

require __DIR__ . '/../layouts/header.php';
?>
    <p class="bulk-crumb"><span>Préstamos</span></p>
    <section class="page-head">
      <div>
        <h1>Préstamos</h1>
        <p>Consulta el estado de las solicitudes y las fechas de devolución.</p>
      </div>
      <div class="head-actions">
        <a class="btn-add" href="index.php?action=crear_prestamo">+ Solicitar préstamo</a>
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
          <button type="button" class="chip active" data-tipo="">Todos <span class="seg-count"><?php echo count($prestamos); ?></span></button>
          <button type="button" class="chip" data-tipo="activos">Activos <span class="seg-count"><?php echo $totalActivos; ?></span></button>
          <button type="button" class="chip" data-tipo="finalizados">Finalizados <span class="seg-count"><?php echo $totalFinalizados; ?></span></button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>PRÉSTAMO</th>
              <th>EQUIPO</th>
              <th>SOLICITANTE</th>
              <th>SOLICITUD</th>
              <th>ENTREGA</th>
              <th>DEVOLUCIÓN</th>
              <th>ESTADO</th>
              <th class="col-acciones"><span class="sr-only">Acción</span></th>
            </tr>
          </thead>
          <tbody id="equiposBody">
            <tr id="sinResultados" hidden>
              <td colspan="8" class="empty">Ningún préstamo coincide con el filtro.</td>
            </tr>
            <?php if (empty($prestamos)): ?>
              <tr>
                <td colspan="8" class="empty">No hay préstamos registrados.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($prestamos as $p): ?>
                <?php
                  $estado = $p['nombre_estado'];
                  $grupo = ($estado == 'En cola' || $estado == 'Vigente') ? 'activos' : 'finalizados';
                  $codigoP = 'P-' . str_pad($p['id_prestamo'], 4, '0', STR_PAD_LEFT);
                  $equipo = trim($p['nombre_tipo'] . ' ' . $p['nombre_marca'] . ' ' . $p['nombre_modelo']);
                  $solicitante = trim($p['nombre'] . ' ' . $p['apellido']);

                  // Fecha de entrega: queda vacía hasta que un administrador confirma la entrega.
                  $entrega = '—';
                  if ($p['fecha_entrega_equipo'] != '') {
                      $entrega = date('d/m/Y', strtotime($p['fecha_entrega_equipo']));
                  }

                  // Color de la etiqueta de estado.
                  $clase = 'badge';
                  if ($estado == 'En cola') $clase .= ' badge-orange';
                  elseif ($estado == 'Vigente') $clase .= ' badge-blue';
                  elseif ($estado == 'Finalizado') $clase .= ' badge-green';

                  // Texto pequeño bajo la fecha de devolución.
                  $nota = '';
                  $claseNota = 'nota';
                  if ($estado == 'En cola') {
                      $nota = 'Posición ' . $p['posicion_turno'] . ' en el turno';
                  } elseif ($estado == 'Vigente') {
                      $dias = (int) round((strtotime(date('Y-m-d', strtotime($p['fecha_devolucion_programada']))) - strtotime(date('Y-m-d'))) / 86400);
                      if ($dias > 1) {
                          $nota = 'Faltan ' . $dias . ' días';
                          $claseNota .= ' nota-amarilla';
                      } elseif ($dias == 1) {
                          $nota = 'Falta 1 día';
                          $claseNota .= ' nota-amarilla';
                      } elseif ($dias == 0) {
                          $nota = 'Vence hoy';
                          $claseNota .= ' nota-amarilla';
                      } else {
                          $nota = 'Vencido hace ' . abs($dias) . ($dias == -1 ? ' día' : ' días');
                          $claseNota .= ' nota-roja';
                      }
                  } elseif ($estado == 'Finalizado') {
                      if ($p['fecha_devuelto'] == '') {
                          $nota = 'Finalizado';
                      } elseif ($p['fecha_devuelto'] > $p['fecha_devolucion_programada']) {
                          $nota = 'Entregado el ' . date('d/m', strtotime($p['fecha_devuelto'])) . ' · con retraso';
                          $claseNota .= ' nota-roja';
                      } else {
                          $nota = 'Entregado a tiempo';
                      }
                  } elseif ($estado == 'Cancelado') {
                      $nota = 'Cancelado';
                      if ($p['fecha_cancelacion'] != '') {
                          $nota .= ' el ' . date('d/m/Y', strtotime($p['fecha_cancelacion']));
                      }
                  }
                ?>
                <tr data-tipo="<?php echo $grupo; ?>"
                    data-texto="<?php echo htmlspecialchars(mb_strtolower($codigoP . ' ' . $p['codigo'] . ' ' . $equipo . ' ' . $solicitante . ' ' . $p['id_usuario_aprendiz'])); ?>">
                  <td class="name"><a class="enlace-fila" href="index.php?action=detalle_prestamo&amp;id=<?php echo (int) $p['id_prestamo']; ?>"><?php echo htmlspecialchars($codigoP); ?></a></td>
                  <td>
                    <div class="equipo-celda">
                      <span class="equipo-icono" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
                      </span>
                      <div>
                        <strong><?php echo htmlspecialchars($equipo != '' ? $equipo : 'Equipo'); ?></strong>
                        <span class="nota"><?php echo htmlspecialchars($p['codigo']); ?></span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <strong class="solicitante"><?php echo htmlspecialchars($solicitante); ?></strong>
                    <span class="nota"><?php echo htmlspecialchars($p['id_usuario_aprendiz']); ?></span>
                  </td>
                  <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($p['fecha_prestamo_solicitud']))); ?></td>
                  <td><?php if ($p['fecha_entrega_equipo'] == '' && $estado == 'En cola'): ?><span class="nota-amarilla">Pendiente</span><?php else: echo htmlspecialchars($entrega); endif; ?></td>
                  <td>
                    <?php echo htmlspecialchars(date('d/m/Y', strtotime($p['fecha_devolucion_programada']))); ?>
                    <span class="<?php echo $claseNota; ?>"><?php echo htmlspecialchars($nota); ?></span>
                  </td>
                  <td><span class="<?php echo $clase; ?>"><?php echo htmlspecialchars($estado); ?></span></td>
                  <td class="col-acciones">
                    <?php if ($estado == 'En cola'): ?>
                      <form method="post" action="index.php?action=cancelar_prestamo"
                            data-confirm="<?php echo htmlspecialchars('¿Cancelar la solicitud ' . $codigoP . '?'); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $p['id_prestamo']; ?>">
                        <button type="submit" class="btn-outline btn-fila">Cancelar</button>
                      </form>
                    <?php else: ?>
                      <a class="btn-outline btn-fila" href="index.php?action=detalle_prestamo&amp;id=<?php echo (int) $p['id_prestamo']; ?>">Ver detalle</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="panel-foot">
        <span>Mostrando <span id="contador"><?php echo count($prestamos); ?></span> de <span id="total"><?php echo count($prestamos); ?></span> préstamos</span>
        <div class="pager" id="paginador" hidden>
          <button type="button" id="btnAnterior" disabled>Anterior</button>
          <span id="paginaInfo"></span>
          <button type="button" id="btnSiguiente" disabled>Siguiente</button>
        </div>
      </div>
    </section>
<script src="js/confirmar.js?v=1"></script>
<script src="js/listado.js?v=6"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
