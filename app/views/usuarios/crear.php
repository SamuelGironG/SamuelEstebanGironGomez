<?php
// Variables que entrega UsuarioController::crear():
// $estados, $roles, $fichas (catálogos permitidos) y $documentosExistentes, $correosExistentes
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
$estados = $estados ?? [];
$roles = $roles ?? [];
$fichas = $fichas ?? [];
$documentosExistentes = $documentosExistentes ?? [];
$correosExistentes = $correosExistentes ?? [];
$title = 'Crear usuarios desde un archivo | Sistema de Préstamo de Equipos';
$active = 'usuarios';

require __DIR__ . '/../layouts/header.php';

// Datos para el JS. Los números van como texto y los correos en minúsculas,
// porque el JS los compara como texto.
$nombresEstados = [];
$estadosPorId = [];
foreach ($estados as $estado) {
    $nombresEstados[] = $estado['nombre_estado'];
    $estadosPorId[$estado['id_estado']] = $estado['nombre_estado'];
}
$nombresRoles = [];
foreach ($roles as $rol) {
    $nombresRoles[] = $rol['nombre_rol'];
}
$nombresFichas = [];
foreach ($fichas as $ficha) {
    $nombresFichas[$ficha['id_ficha']] = $ficha['id_ficha'] . ' · ' . $ficha['nom_forma'];
}
$documentos = [];
foreach ($documentosExistentes as $documento) {
    $documentos[] = (string) $documento;
}
$correos = [];
foreach ($correosExistentes as $correo) {
    $correos[] = strtolower($correo);
}

// 10 registros de ejemplo para las plantillas .csv y .txt.
// Se evita repetir documentos y correos que ya existan en el sistema.
$personas = [
    ['Laura', 'Gómez Ruiz'],
    ['Juan', 'Pérez Díaz'],
    ['María', 'Rodríguez Silva'],
    ['Carlos', 'Martínez López'],
    ['Ana', 'Torres Ramírez'],
    ['Andrés', 'Ramírez Castro'],
    ['Sofía', 'Herrera Vargas'],
    ['Diego', 'Moreno Ríos'],
    ['Valentina', 'Jiménez Ortiz'],
    ['Santiago', 'Castro Peña'],
];
$estadoEjemplo = in_array('Activo', $nombresEstados, true) ? 'Activo' : (isset($nombresEstados[0]) ? $nombresEstados[0] : '');
$rolEjemplo = in_array('Administrador', $nombresRoles, true) ? 'Administrador' : (isset($nombresRoles[0]) ? $nombresRoles[0] : '');
$ejemplosUsuarios = [];
$documentoBase = 1001234501;
$telefonoBase = 3101234501;
foreach ($personas as $indice => $persona) {
    while (in_array((string) $documentoBase, $documentos, true)) {
        $documentoBase++;
    }
    $correoEjemplo = 'usuario' . ($indice + 1) . '@correo.edu';
    $intento = 1;
    while (in_array(strtolower($correoEjemplo), $correos, true)) {
        $intento++;
        $correoEjemplo = 'usuario' . ($indice + 1) . '.' . $intento . '@correo.edu';
    }
    $ejemplosUsuarios[] = [
        (string) $documentoBase,
        $persona[0],
        $persona[1],
        $correoEjemplo,
        (string) ($telefonoBase + $indice),
        'Clave123*',
        $estadoEjemplo,
        '',
        $rolEjemplo,
    ];
    $documentoBase++;
}
?>
    <div class="bulk" id="bulk"
         data-estados="<?php echo htmlspecialchars(json_encode((object) $estadosPorId)); ?>"
         data-roles="<?php echo htmlspecialchars(json_encode($nombresRoles)); ?>"
         data-fichas="<?php echo htmlspecialchars(json_encode((object) $nombresFichas)); ?>"
         data-documentos="<?php echo htmlspecialchars(json_encode($documentos)); ?>"
         data-correos="<?php echo htmlspecialchars(json_encode($correos)); ?>"
         data-ejemplos="<?php echo htmlspecialchars(json_encode($ejemplosUsuarios)); ?>">
      <a class="btn-outline btn-back" href="index.php?action=usuarios">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Volver a usuarios
      </a>
      <p class="bulk-crumb"><a href="index.php?action=usuarios">Usuarios</a> / <span>Carga masiva</span></p>
      <h1 class="bulk-title">Crear usuarios desde un archivo</h1>
      <p class="bulk-sub">Sube un archivo CSV o TXT, revisa los datos y crea todos los usuarios de una vez.</p>

      <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
      <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
        <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
      <?php endif; ?>

      <ol class="steps" aria-label="Progreso">
        <li class="step is-current" data-step="1"><span class="step-dot">1</span><span>Subir archivo</span></li>
        <li class="step-line"></li>
        <li class="step" data-step="2"><span class="step-dot">2</span><span>Revisar datos</span></li>
        <li class="step-line"></li>
        <li class="step" data-step="3"><span class="step-dot">3</span><span>Crear usuarios</span></li>
      </ol>

      <div class="bulk-grid">
        <section class="card">
          <h2>Archivo</h2>
          <p class="card-sub">Acepta .csv y .txt.</p>

          <div class="dropzone" id="dropzone">
            <div class="dz-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg>
            </div>
            <div class="dz-text">
              <strong>Arrastra tu archivo aquí</strong>
              <span>o selecciónalo desde tu equipo. Reemplaza el archivo actual.</span>
            </div>
            <button type="button" class="btn-outline" id="btnPick">Seleccionar archivo</button>
            <input type="file" id="fileInput" accept=".csv,.txt,text/csv,text/plain" hidden>
          </div>

          <div class="file-row" id="fileRow" hidden>
            <span class="file-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>
            </span>
            <div class="file-meta">
              <strong id="fileName">—</strong>
              <span id="fileInfo">—</span>
            </div>
            <button type="button" class="btn-outline" id="btnRemove">Quitar</button>
          </div>
          <p class="file-error" id="fileError" hidden></p>
        </section>

        <section class="card">
          <div class="card-head">
            <div>
              <h2>Formato del archivo</h2>
              <p class="card-sub">Una fila por usuario, con estas columnas.</p>
            </div>
            <div class="template-btns">
              <button type="button" class="btn-outline" id="btnTemplate">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v12M7 11l5 5 5-5M5 20h14"/></svg>
                Plantilla .csv
              </button>
              <button type="button" class="btn-outline" id="btnTemplateTxt">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v12M7 11l5 5 5-5M5 20h14"/></svg>
                Plantilla .txt
              </button>
            </div>
          </div>
          <pre class="code"><?php
            $lineasEjemplo = ['documento,nombre,apellido,correo,telefono,contrasena,estado,ficha,rol'];
            foreach ($ejemplosUsuarios as $filaEjemplo) {
                $lineasEjemplo[] = implode(',', $filaEjemplo);
            }
            echo htmlspecialchars(implode("\n", $lineasEjemplo));
          ?></pre>
          <ul class="checks">
            <li>La primera fila lleva los encabezados; el separador puede ser coma, punto y coma o tabulación.</li>
            <li>El documento identifica al usuario y no puede repetirse ni ya existir; el correo tampoco.</li>
            <li>estado se escribe con su nombre<?php if ($estados): ?> (<?php echo htmlspecialchars(implode(', ', $nombresEstados)); ?>)<?php endif; ?> y rol también<?php if ($roles): ?> (<?php echo htmlspecialchars(implode(', ', $nombresRoles)); ?>)<?php endif; ?>.</li>
            <li>ficha es opcional; si la llenas, escribe el número de una ficha que exista en el sistema. También puedes elegirla en la revisión, fila por fila.</li>
            <li>La contraseña lleva mínimo 8 caracteres, con mayúscula, minúscula, número y carácter especial. No se muestra en la revisión y se guarda cifrada.</li>
          </ul>
        </section>
      </div>

      <section class="card review" id="review" hidden>
        <div class="review-head">
          <div>
            <h2>Revisión de datos</h2>
            <p class="card-sub">Corrige el archivo y vuelve a subirlo para incluir las filas con errores.</p>
          </div>
          <div class="seg" role="group" aria-label="Filtro">
            <button type="button" class="seg-btn active" data-filter="all">Todas <span class="seg-count" id="cAll">0</span></button>
            <button type="button" class="seg-btn" data-filter="ok">Válidas <span class="seg-count" id="cOk">0</span></button>
            <button type="button" class="seg-btn" data-filter="err">Con errores <span class="seg-count" id="cErr">0</span></button>
          </div>
        </div>

        <div class="table-wrap">
          <table class="equip-table review-table">
            <thead>
              <tr>
                <th>FILA</th><th>DOCUMENTO</th><th>NOMBRE</th><th>CORREO</th><th>TELÉFONO</th>
                <th>ESTADO</th><th>FICHA</th><th>ROL</th><th>VALIDACIÓN</th>
              </tr>
            </thead>
            <tbody id="rows"></tbody>
          </table>
        </div>

        <div class="review-foot">
          <p id="summary"></p>
          <div class="review-actions">
            <button type="button" class="btn-add" id="btnCreate">Crear usuarios</button>
          </div>
        </div>
      </section>

      <form id="submitForm" action="index.php?action=crear_usuario" method="post" hidden>
        <input type="hidden" name="usuarios" id="payload">
      </form>
    </div>

<script src="js/archivo.js?v=2"></script>
<script src="js/usuarios-crear.js?v=8"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
