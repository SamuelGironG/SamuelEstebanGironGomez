<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$usuario = isset($usuario) ? $usuario : (isset($_SESSION['usuario']) ? $_SESSION['usuario'] : []);
// Variables que entrega MultaController::index(): $multas, $totales y $tarifa
$multas = isset($multas) ? $multas : [];
$totales = isset($totales) ? $totales : ['total' => 0, 'pendientes' => 0, 'pagadas' => 0, 'por_cobrar' => 0, 'recaudado' => 0];
$tarifa = isset($tarifa) ? $tarifa : null;
$title = 'Multas | Sistema de Préstamo de Equipos';
$active = 'multas';

// Formatea un valor en pesos: 17000 -> "$ 17.000".
function multaPesos($valor)
{
    return '$ ' . number_format((float) $valor, 0, ',', '.');
}

// Formatea horas sin ceros de sobra: 10.00 -> "10", 10.50 -> "10,5".
function multaHoras($horas)
{
    $texto = number_format((float) $horas, 2, ',', '.');
    $texto = rtrim(rtrim($texto, '0'), ',');
    return $texto == '' ? '0' : $texto;
}

require __DIR__ . '/../layouts/header.php';
?>
    <section class="page-head">
      <div>
        <h1>Multas</h1>
        <p>Valores generados por devoluciones con retraso. Cada hora se cobra según el día en que ocurrió.</p>
      </div>
    </section>

    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <section class="stats">
      <div class="stat">
        <p class="stat-label">Multas registradas</p>
        <p class="stat-value"><?php echo (int) $totales['total']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label">Pendientes</p>
        <p class="stat-value stat-yellow"><?php echo (int) $totales['pendientes']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label">Por cobrar</p>
        <p class="stat-value stat-red stat-money"><?php echo htmlspecialchars(multaPesos($totales['por_cobrar'])); ?></p>
      </div>
      <div class="stat">
        <p class="stat-label">Recaudado</p>
        <p class="stat-value stat-green stat-money"><?php echo htmlspecialchars(multaPesos($totales['recaudado'])); ?></p>
      </div>
    </section>

    <p class="tarifa-nota">
      <?php if ($tarifa): ?>
        Tarifa vigente: <strong><?php echo htmlspecialchars(multaPesos($tarifa['tarifa_base'])); ?></strong> por hora de lunes a viernes y
        <strong><?php echo htmlspecialchars(multaPesos($tarifa['tarifa_fin'])); ?></strong> por hora el sábado y el domingo.
        Las fracciones de hora se cobran proporcionalmente.
      <?php else: ?>
        No hay una tarifa registrada en la base de datos. Registra una en la tabla <strong>tarifa</strong> para calcular las multas.
      <?php endif; ?>
    </p>

    <section class="panel">
      <div class="panel-bar">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
          </svg>
          <input class="search" id="buscador" type="search" placeholder="Buscar por multa, préstamo, equipo o documento" aria-label="Buscar">
        </div>
        <div class="chips" role="group" aria-label="Filtros">
          <button type="button" class="chip active" data-tipo="">Todas <span class="seg-count"><?php echo count($multas); ?></span></button>
          <button type="button" class="chip" data-tipo="pendiente">Pendientes <span class="seg-count"><?php echo (int) $totales['pendientes']; ?></span></button>
          <button type="button" class="chip" data-tipo="pagada">Pagadas <span class="seg-count"><?php echo (int) $totales['pagadas']; ?></span></button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>MULTA</th>
              <th>EQUIPO</th>
              <th>SOLICITANTE</th>
              <th>RETRASO</th>
              <th>VALOR</th>
              <th>ESTADO</th>
              <th class="col-acciones"><span class="sr-only">Acción</span></th>
            </tr>
          </thead>
          <tbody id="equiposBody">
            <tr id="sinResultados" hidden>
              <td colspan="7" class="empty">Ninguna multa coincide con el filtro.</td>
            </tr>
            <?php if (empty($multas)): ?>
              <tr>
                <td colspan="7" class="empty">No hay multas registradas.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($multas as $m): ?>
                <?php
                  $codigoM = 'M-' . str_pad($m['id_multa'], 4, '0', STR_PAD_LEFT);
                  $codigoP = 'P-' . str_pad($m['id_prestamo'], 4, '0', STR_PAD_LEFT);
                  $equipo = trim($m['nombre_tipo'] . ' ' . $m['nombre_marca'] . ' ' . $m['nombre_modelo']);
                  $solicitante = trim($m['nombre'] . ' ' . $m['apellido']);

                  // Horas de semana y de fin de semana que suman el retraso total.
                  $horasSemana = (float) $m['horas_retraso'];
                  $horasFin = (float) $m['horas_retraso_fin'];
                  $totalHoras = $horasSemana + $horasFin;
                  $detalleHoras = multaHoras($horasSemana) . ' h entre semana';
                  if ($horasFin > 0) {
                      $detalleHoras .= ' · ' . multaHoras($horasFin) . ' h fin de semana';
                  }

                  $pagada = $m['estado_multa'] == 'Pagada';
                  $grupo = $pagada ? 'pagada' : 'pendiente';
                  $clase = $pagada ? 'badge badge-green' : 'badge badge-orange';

                  // Texto que usa el buscador de listado.js.
                  $textoBusqueda = $codigoM . ' ' . $codigoP . ' ' . $m['codigo'] . ' ' . $equipo . ' ' . $solicitante . ' ' . $m['id_usuario_aprendiz'];
                ?>
                <tr data-tipo="<?php echo $grupo; ?>"
                    data-texto="<?php echo htmlspecialchars(mb_strtolower($textoBusqueda)); ?>">
                  <td class="name"><a class="enlace-fila" href="index.php?action=detalle_devolucion&amp;id=<?php echo (int) $m['id_devolucion']; ?>"><?php echo htmlspecialchars($codigoM); ?></a></td>
                  <td>
                    <div class="equipo-celda">
                      <span class="equipo-icono" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
                      </span>
                      <div>
                        <strong><?php echo htmlspecialchars($equipo != '' ? $equipo : 'Equipo'); ?></strong>
                        <span class="nota"><?php echo htmlspecialchars($m['codigo']); ?></span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <strong class="solicitante"><?php echo htmlspecialchars($solicitante); ?></strong>
                    <span class="nota"><?php echo htmlspecialchars($m['id_usuario_aprendiz']); ?></span>
                  </td>
                  <td>
                    <?php echo htmlspecialchars(multaHoras($totalHoras)); ?> h
                    <span class="nota"><?php echo htmlspecialchars($detalleHoras); ?></span>
                  </td>
                  <td class="name"><?php echo htmlspecialchars(multaPesos($m['valor_total'])); ?></td>
                  <td><span class="<?php echo $clase; ?>"><?php echo htmlspecialchars($m['estado_multa']); ?></span></td>
                  <td class="col-acciones">
                    <?php if ($pagada): ?>
                      <a class="btn-outline btn-fila" href="index.php?action=detalle_devolucion&amp;id=<?php echo (int) $m['id_devolucion']; ?>">Ver devolución</a>
                    <?php else: ?>
                      <form method="post" action="index.php?action=pagar_multa"
                            data-confirm="<?php echo htmlspecialchars('¿Marcar la multa ' . $codigoM . ' de ' . multaPesos($m['valor_total']) . ' como pagada?'); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $m['id_multa']; ?>">
                        <button type="submit" class="btn-outline btn-fila">Marcar pagada</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="panel-foot">
        <span>Mostrando <span id="contador"><?php echo count($multas); ?></span> de <span id="total"><?php echo count($multas); ?></span> multas</span>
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
