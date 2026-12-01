<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$editado = isset($editado) ? $editado : [];
$estados = isset($estados) ? $estados : [];
$roles = isset($roles) ? $roles : [];
$fichas = isset($fichas) ? $fichas : [];
// Variables que entrega UsuarioController::editar(): $editado (datos actuales), $estados, $roles, $fichas
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$title = 'Editar usuario | Sistema de Préstamo de Equipos';
$active = 'usuarios';

require __DIR__ . '/../layouts/header.php';
?>
    <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
    <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <div class="page-head page-head-simple">
      <div>
        <p class="eyebrow">USUARIOS</p>
        <h1>Editar usuario</h1>
        <p>Cambia los datos del usuario. El documento no se puede modificar.</p>
      </div>
    </div>

    <form class="form-layout" action="index.php?action=editar_usuario" method="post">
      <input type="hidden" name="documento" value="<?php echo htmlspecialchars($editado['documento']); ?>">

      <section class="form-card">
        <div class="form-card-head">
          <span class="card-dot"></span>
          <h2>Información del usuario</h2>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="documento">Documento</label>
            <input type="text" id="documento" value="<?php echo htmlspecialchars($editado['documento']); ?>" readonly>
          </div>
          <div class="form-group">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" maxlength="255" required value="<?php echo htmlspecialchars($editado['correo']); ?>">
          </div>
          <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="60" required value="<?php echo htmlspecialchars($editado['nombre']); ?>">
          </div>
          <div class="form-group">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" maxlength="60" required value="<?php echo htmlspecialchars($editado['apellido']); ?>">
          </div>
          <div class="form-group">
            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" name="telefono" inputmode="numeric" maxlength="10" pattern="[0-9]*" value="<?php echo htmlspecialchars($editado['telefono'] ?? ''); ?>">
          </div>
          <div class="form-group">
            <label for="contrasena">Nueva contraseña</label>
            <input type="password" id="contrasena" name="contrasena" maxlength="72" autocomplete="new-password"
                   pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9 ]).{8,72}"
                   title="Mínimo 8 caracteres, con mayúscula, minúscula, número y carácter especial"
                   placeholder="Déjala vacía para no cambiarla">
            <small>Si la cambias: mínimo 8 caracteres, con mayúscula, minúscula, número y carácter especial.</small>
          </div>
        </div>
      </section>

      <section class="form-card">
        <div class="form-card-head">
          <span class="card-dot"></span>
          <h2>Rol, ficha y estado</h2>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="id_rol">Rol</label>
            <select id="id_rol" name="id_rol" required>
              <?php // Cada lista deja seleccionada la opción actual del usuario (rol, estado y ficha). ?>
              <?php foreach ($roles as $r): ?>
                <option value="<?php echo (int) $r['id_rol']; ?>" <?php echo (int) $r['id_rol'] === (int) $editado['id_rol'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['nombre_rol']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_estado">Estado</label>
            <select id="id_estado" name="id_estado" required>
              <?php foreach ($estados as $s): ?>
                <option value="<?php echo (int) $s['id_estado']; ?>" <?php echo (int) $s['id_estado'] === (int) $editado['id_estado'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nombre_estado']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_ficha">Ficha</label>
            <select id="id_ficha" name="id_ficha">
              <option value="">Sin ficha</option>
              <?php foreach ($fichas as $f): ?>
                <option value="<?php echo (int) $f['id_ficha']; ?>" <?php echo (int) $f['id_ficha'] === (int) $editado['id_ficha'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['id_ficha'] . ' · ' . $f['nom_forma']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </section>

      <div class="form-actions">
        <a href="index.php?action=usuarios" class="btn-secondary">Cancelar</a>
        <button type="submit" class="btn-add">Guardar cambios</button>
      </div>
    </form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
