<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$equipo = isset($equipo) ? $equipo : [];
$tipos = isset($tipos) ? $tipos : [];
$marcas = isset($marcas) ? $marcas : [];
$ambientes = isset($ambientes) ? $ambientes : [];
$estados = isset($estados) ? $estados : [];
// Variables que entrega EquipoController::editar():
// $equipo (serial + ids actuales), $tipos, $marcas, $ambientes, $estados
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$title = 'Editar equipo | Sistema de Préstamo de Equipos';
$active = 'equipos';

require __DIR__ . '/../layouts/header.php';
?>
    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <div class="page-head page-head-simple">
      <div>
        <p class="eyebrow">EQUIPOS</p>
        <h1>Editar equipo</h1>
        <p>Cambia los datos del equipo. El código no se puede modificar.</p>
      </div>
    </div>

    <form class="form-layout" action="index.php?action=editar_equipo" method="post">
      <input type="hidden" name="serial" value="<?php echo htmlspecialchars($equipo['serial']); ?>">

      <section class="form-card">
        <div class="form-card-head">
          <span class="card-dot"></span>
          <h2>Información del equipo</h2>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="codigo">Código</label>
            <input type="text" id="codigo" value="<?php echo htmlspecialchars($equipo['serial']); ?>" readonly>
          </div>
          <div class="form-group">
            <label for="id_tipo">Tipo</label>
            <select id="id_tipo" name="id_tipo" required>
              <?php // Cada lista deja seleccionada la opción actual del equipo (tipo, marca, ambiente y estado). ?>
              <?php foreach ($tipos as $t): ?>
                <option value="<?php echo (int) $t['id_tipo']; ?>" <?php echo (int) $t['id_tipo'] === (int) $equipo['id_tipo'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['nombre_tipo']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_marca">Marca</label>
            <select id="id_marca" name="id_marca" required>
              <?php foreach ($marcas as $m): ?>
                <option value="<?php echo (int) $m['id_marca']; ?>" <?php echo (int) $m['id_marca'] === (int) $equipo['id_marca'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($m['nombre_marca']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_ambien">Ambiente</label>
            <select id="id_ambien" name="id_ambien">
              <option value="">Sin ambiente</option>
              <?php foreach ($ambientes as $a): ?>
                <option value="<?php echo (int) $a['id_ambien']; ?>" <?php echo (int) $a['id_ambien'] === (int) $equipo['id_ambien'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['nombre_ambiente']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_estado">Estado</label>
            <select id="id_estado" name="id_estado" required>
              <?php foreach ($estados as $s): ?>
                <option value="<?php echo (int) $s['id_estado']; ?>" <?php echo (int) $s['id_estado'] === (int) $equipo['id_estado'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nombre_estado']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </section>

      <div class="form-actions">
        <a href="index.php?action=equipos" class="btn-secondary">Cancelar</a>
        <button type="submit" class="btn-add">Guardar cambios</button>
      </div>
    </form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
