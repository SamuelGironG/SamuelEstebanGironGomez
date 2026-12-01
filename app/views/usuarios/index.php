<?php
// Variables que entrega UsuarioController::index(): $usuarios, $totales, $roles
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$usuarios = $usuarios ?? [];
$roles = $roles ?? [];
$totales = $totales ?? ['total' => 0, 'aprendiz' => 0, 'tecnico' => 0, 'administrador' => 0];
$title = 'Usuarios | Sistema de Préstamo de Equipos';
$active = 'usuarios';

require __DIR__ . '/../layouts/header.php';
?>
    <section class="page-head">
      <div>
        <h1>Usuarios</h1>
        <p>Consulta, filtra y gestiona los usuarios registrados.</p>
      </div>
      <div class="head-actions">
        <a class="btn-outline" href="index.php?action=crear_ficha">Crear ficha</a>
        <a class="btn-add" href="index.php?action=crear_usuario">+ Agregar usuario</a>
      </div>
    </section>

    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <section class="stats" aria-label="Resumen">
      <div class="stat">
        <p class="stat-label">Total de usuarios</p>
        <p class="stat-value"><?php echo (int) $totales['total']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label stat-yellow">Total de aprendices</p>
        <p class="stat-value"><?php echo (int) $totales['aprendiz']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label stat-red">Total de técnicos</p>
        <p class="stat-value"><?php echo (int) $totales['tecnico']; ?></p>
      </div>
      <div class="stat">
        <p class="stat-label stat-green">Total de administradores</p>
        <p class="stat-value"><?php echo (int) $totales['administrador']; ?></p>
      </div>
    </section>

    <section class="panel">
      <div class="panel-bar">
        <div class="search-wrap">
          <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="M20 20l-3.5-3.5"></path>
          </svg>
          <input class="search" id="buscador" type="search" placeholder="Buscar por nombre o por documento" aria-label="Buscar">
        </div>
        <div class="chips" role="group" aria-label="Filtros">
          <button type="button" class="chip active" data-tipo="">Todos</button>
          <?php // Un botón de filtro por cada rol (listado.js filtra la tabla). ?>
          <?php foreach ($roles as $r): ?>
            <button type="button" class="chip" data-tipo="<?php echo htmlspecialchars(mb_strtolower($r['nombre_rol'])); ?>"><?php echo htmlspecialchars($r['nombre_rol']); ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="table-wrap">
        <table class="equip-table">
          <thead>
            <tr>
              <th>USUARIO</th>
              <th>DOCUMENTO</th>
              <th>CORREO</th>
              <th>ROL</th>
              <th>ESTADO</th>
              <th class="col-acciones"><span class="sr-only">Acciones</span></th>
            </tr>
          </thead>
          <tbody id="equiposBody">
            <tr id="sinResultados" hidden>
              <td colspan="6" class="empty">Ningún usuario coincide con el filtro.</td>
            </tr>
            <?php // Sin usuarios se muestra un mensaje; con usuarios, una fila por usuario. ?>
            <?php if (empty($usuarios)): ?>
              <tr>
                <td colspan="6" class="empty">No hay usuarios registrados.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($usuarios as $u): ?>
                <?php
                  // Datos de cada fila: nombre completo, color de la etiqueta de estado y si la fila es el usuario con sesión.
                  $nombre = trim((string) ($u['nombre'] ?? '') . ' ' . (string) ($u['apellido'] ?? ''));
                  $estado = (string) ($u['nombre_estado'] ?? '');
                  $ek = mb_strtolower($estado);
                  $cls = 'badge';
                  if ($ek === 'activo') $cls .= ' badge-green';
                  $inactivo = $ek === 'inactivo';
                  $documento = (string) ($u['documento'] ?? '');
                  $esYo = $documento === (string) ($usuario['documento'] ?? '');
                ?>
                <tr class="<?php echo $inactivo ? 'fila-inactiva' : ''; ?>"
                    data-tipo="<?php echo htmlspecialchars(mb_strtolower((string) ($u['nombre_rol'] ?? ''))); ?>"
                    data-texto="<?php echo htmlspecialchars(mb_strtolower($nombre . ' ' . $documento)); ?>">
                  <td class="name"><?php echo htmlspecialchars($nombre); ?></td>
                  <td><?php echo htmlspecialchars($documento); ?></td>
                  <td><?php echo htmlspecialchars($u['correo'] ?? ''); ?></td>
                  <td><?php echo htmlspecialchars($u['nombre_rol'] ?? '—'); ?></td>
                  <td><span class="<?php echo htmlspecialchars($cls); ?>"><?php echo htmlspecialchars($estado); ?></span></td>
                  <td class="col-acciones">
                    <button type="button" class="kebab" aria-haspopup="true" aria-expanded="false"
                            aria-label="Acciones del usuario <?php echo htmlspecialchars($nombre); ?>">
                      <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
                        <circle cx="12" cy="5" r="1.8"></circle><circle cx="12" cy="12" r="1.8"></circle><circle cx="12" cy="19" r="1.8"></circle>
                      </svg>
                    </button>
                    <div class="row-menu" role="menu" hidden>
                      <a role="menuitem" href="index.php?action=editar_usuario&amp;documento=<?php echo htmlspecialchars(rawurlencode($documento)); ?>">Editar</a>
                      <form method="post" action="index.php?action=<?php echo $inactivo ? 'activar_usuario' : 'inactivar_usuario'; ?>"
                            data-confirm="<?php echo htmlspecialchars(($inactivo ? '¿Activar' : '¿Inactivar') . ' a ' . $nombre . '?'); ?>">
                        <input type="hidden" name="documento" value="<?php echo htmlspecialchars($documento); ?>">
                        <?php // Menú de la fila: Activar si está inactivo; no se puede inactivar la propia cuenta. ?>
                        <?php if ($inactivo): ?>
                          <button type="submit" role="menuitem">Activar</button>
                        <?php elseif ($esYo): ?>
                          <button type="button" role="menuitem" class="danger" disabled title="No puedes inactivar tu propia cuenta">Inactivar</button>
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
        <span>Mostrando <span id="contador"><?php echo count($usuarios); ?></span> de <span id="total"><?php echo count($usuarios); ?></span> usuarios</span>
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
