<?php
// Datos que entrega el controlador (si faltan, quedan vacíos).
$jornadas = isset($jornadas) ? $jornadas : [];
$ambientes = isset($ambientes) ? $ambientes : [];
$niveles = isset($niveles) ? $niveles : [];
// Variables que entrega FichaController::crear(): $jornadas, $ambientes, $niveles
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$title = 'Crear ficha | Sistema de Préstamo de Equipos';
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
        <h1>Crear ficha</h1>
        <p>Registra una ficha para poder asignarla a los usuarios.</p>
      </div>
    </div>

    <form class="form-layout" action="index.php?action=crear_ficha" method="post">
      <section class="form-card">
        <div class="form-card-head">
          <span class="card-dot"></span>
          <h2>Información de la ficha</h2>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="id_ficha">Número de ficha</label>
            <input type="text" id="id_ficha" name="id_ficha" inputmode="numeric" pattern="[0-9]+" maxlength="10" required placeholder="Ej: 2758345">
          </div>
          <div class="form-group">
            <label for="nom_forma">Nombre de la formación</label>
            <input type="text" id="nom_forma" name="nom_forma" maxlength="100" required placeholder="Ej: ADSO">
          </div>
          <div class="form-group">
            <label for="id_jornada">Jornada</label>
            <select id="id_jornada" name="id_jornada" required>
              <option value="">Seleccionar jornada</option>
              <?php // Opciones de jornada, tomadas de la base de datos. ?>
              <?php foreach ($jornadas as $j): ?>
                <option value="<?php echo (int) $j['id_jornada']; ?>"><?php echo htmlspecialchars($j['nombre_jornada']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="nivel_forma">Nivel</label>
            <select id="nivel_forma" name="nivel_forma" required>
              <option value="">Seleccionar nivel</option>
              <?php // Niveles: el número es el valor que se guarda en la ficha. ?>
              <?php foreach ($niveles as $valor => $nombre): ?>
                <option value="<?php echo (int) $valor; ?>"><?php echo htmlspecialchars($nombre); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="id_ambien">Ambiente</label>
            <select id="id_ambien" name="id_ambien">
              <option value="">Sin ambiente</option>
              <?php foreach ($ambientes as $a): ?>
                <option value="<?php echo (int) $a['id_ambien']; ?>"><?php echo htmlspecialchars($a['nombre_ambiente']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </section>

      <div class="form-actions">
        <a href="index.php?action=usuarios" class="btn-secondary">Cancelar</a>
        <button type="submit" class="btn-add">Guardar ficha</button>
      </div>
    </form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
