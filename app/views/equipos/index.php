<?php
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$equipos = $equipos ?? [];
$totales = $totales ?? ['total' => 0, 'disponible' => 0, 'prestado' => 0, 'mantenimiento' => 0];
$title = 'Equipos electrónicos | Sistema de Préstamo de Equipos';
$active = 'equipos';
require_once __DIR__ . '/../layouts/ayudas.php';

require __DIR__ . '/../layouts/header.php';
?>
    <section class="page-head">
      <div>
        <h1>Equipos electrónicos</h1>
        <p>Consulta, filtra y gestiona los equipos registrados.</p>
      </div>
      <div class="head-actions"><a class="btn-add" href="index.php?action=crear_equipo">+ Agregar equipo</a></div>
    </section>

    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo e($flash['tipo']); ?>" role="status"><?php echo e($flash['texto']); ?></div>
    <?php endif; ?>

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
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
          </svg>
          <input class="search" id="buscador" type="search" placeholder="Buscar por nombre o código" aria-label="Buscar">
        </div>
        <div class="chips" role="group" aria-label="Filtros">
          <button type="button" class="chip active" data-tipo="">Todos</button>
          <?php foreach (($tipos ?? []) as $t): ?>
            <button type="button" class="chip" data-tipo="<?php echo e(mb_strtolower($t['nombre_tipo'])); ?>"><?php echo e($t['nombre_tipo']); ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>EQUIPO</th>
              <th>CÓDIGO</th>
              <th>CATEGORÍA</th>
              <th>AMBIENTE</th>
              <th>ESTADO</th>
              <th class="col-acciones"><span class="sr-only">Acciones</span></th>
            </tr>
          </thead>
          <tbody id="equiposBody">
            <tr id="sinResultados" hidden>
              <td colspan="6" class="empty">Ningún equipo coincide con el filtro.</td>
            </tr>
            <?php if (empty($equipos)): ?>
              <tr>
                <td colspan="6" class="empty">No hay equipos registrados.</td>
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
                  $inactivo = $ek === 'inactivo';
                  $prestado = $ek === 'prestado';
                  $serial = (string) ($eq['serial'] ?? '');
                ?>
                <tr class="<?php echo $inactivo ? "fila-inactiva" : ""; ?>" data-tipo="<?php echo e(mb_strtolower((string) ($eq["nombre_tipo"] ?? ""))); ?>"
                    data-texto="<?php echo e(mb_strtolower($nombre . ' ' . ($eq['serial'] ?? ''))); ?>">
                  <td class="name"><?php echo e($nombre !== '' ? $nombre : 'Equipo'); ?></td>
                  <td><?php echo e($eq['serial'] ?? ''); ?></td>
                  <td><?php echo e($eq['nombre_tipo'] ?? ''); ?></td>
                  <td><?php echo e($eq['nombre_ambiente'] ?? '—'); ?></td>
                  <td><span class="<?php echo e($cls); ?>"><?php echo e($estado); ?></span></td>
                  <td class="col-acciones">
                    <button type="button" class="kebab" aria-haspopup="true" aria-expanded="false"
                            aria-label="Acciones del equipo <?php echo e($serial); ?>">
                      <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
                        <circle cx="12" cy="5" r="1.8"></circle><circle cx="12" cy="12" r="1.8"></circle><circle cx="12" cy="19" r="1.8"></circle>
                      </svg>
                    </button>
                    <div class="row-menu" role="menu" hidden>
                      <a role="menuitem" href="index.php?action=editar_equipo&amp;serial=<?php echo e(rawurlencode($serial)); ?>">Editar</a>
                      <form method="post" action="index.php?action=<?php echo $inactivo ? 'activar_equipo' : 'inactivar_equipo'; ?>"
                            data-confirm="<?php echo e(($inactivo ? '¿Activar' : '¿Inactivar') . ' el equipo ' . $serial . '?'); ?>">
                        <input type="hidden" name="serial" value="<?php echo e($serial); ?>">
                        <?php if ($inactivo): ?>
                          <button type="submit" role="menuitem">Activar</button>
                        <?php elseif ($prestado): ?>
                          <button type="button" role="menuitem" class="danger" disabled title="Un equipo prestado no se puede inactivar">Inactivar</button>
                        <?php else: ?>
                          <button type="submit" role="menuitem" class="danger">Inactivar</button>
                        <?php endif; ?>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="panel-foot">
        <span>Mostrando <span id="contador"><?php echo count($equipos); ?></span> de <span id="total"><?php echo count($equipos); ?></span> equipos</span>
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
