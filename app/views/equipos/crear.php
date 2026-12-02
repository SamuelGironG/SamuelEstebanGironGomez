<?php
$usuario = $usuario ?? ($_SESSION['usuario'] ?? []);
// $estados: [['id_estado' => 1, 'nombre_estado' => 'Disponible'], ...]
// $codigosExistentes: lista de códigos ya registrados en el inventario
$estados = $estados ?? [];
// $ambientes: [['id_ambien' => 1, 'nombre_ambiente' => 'Sala 1'], ...]
$ambientes = $ambientes ?? [];
// $tipos y $marcas: catálogos permitidos en el archivo (id_tipo/nombre_tipo, id_marca/nombre_marca)
$tipos = $tipos ?? [];
$marcas = $marcas ?? [];
$codigosExistentes = $codigosExistentes ?? [];
$title = 'Crear equipos desde un archivo | Sistema de Préstamo de Equipos';
$active = 'equipos';

require __DIR__ . '/../layouts/header.php';
?>
    <?php
      // Listas que necesita el JS para validar el archivo y que se muestran en las notas de formato.
      $nombresTipos = [];
      foreach ($tipos as $tipo) {
          $nombresTipos[] = $tipo['nombre_tipo'];
      }
      $nombresMarcas = [];
      foreach ($marcas as $marca) {
          $nombresMarcas[] = $marca['nombre_marca'];
      }
      // Estados y ambientes: id => nombre (el archivo los escribe por nombre y el JS los pasa a id).
      $nombresEstados = [];
      $estadosPorId = [];
      foreach ($estados as $estado) {
          $nombresEstados[] = $estado['nombre_estado'];
          $estadosPorId[$estado['id_estado']] = $estado['nombre_estado'];
      }
      $nombresAmbientes = [];
      $ambientesPorId = [];
      foreach ($ambientes as $ambiente) {
          $nombresAmbientes[] = $ambiente['nombre_ambiente'];
          $ambientesPorId[$ambiente['id_ambien']] = $ambiente['nombre_ambiente'];
      }
      // Los códigos existentes van en mayúsculas para compararlos sin distinguir mayúsculas.
      $existentes = [];
      foreach ($codigosExistentes as $codigo) {
          $existentes[] = strtoupper($codigo);
      }

      // 10 registros de ejemplo para las plantillas .csv y .txt.
      // Se usan los catálogos reales y se evitan códigos que ya existan.
      $totalTipos = count($nombresTipos);
      $totalMarcas = count($nombresMarcas);
      $totalAmbientes = count($nombresAmbientes);
      $estadoEquipoEjemplo = in_array('Disponible', $nombresEstados, true) ? 'Disponible' : (isset($nombresEstados[0]) ? $nombresEstados[0] : '');
      $ejemplosEquipos = [];
      $numeroCodigo = 1001;
      for ($indice = 0; $indice < 10; $indice++) {
          $codigoEjemplo = 'EQ-' . $numeroCodigo;
          while (in_array(strtoupper($codigoEjemplo), $existentes, true)) {
              $numeroCodigo++;
              $codigoEjemplo = 'EQ-' . $numeroCodigo;
          }
          $tipoEjemplo = $totalTipos > 0 ? $nombresTipos[$indice % $totalTipos] : '';
          $marcaEjemplo = $totalMarcas > 0 ? $nombresMarcas[$indice % $totalMarcas] : '';
          $ambienteEjemplo = $totalAmbientes > 0 ? $nombresAmbientes[$indice % $totalAmbientes] : '';
          $ejemplosEquipos[] = [$codigoEjemplo, $tipoEjemplo, $marcaEjemplo, $ambienteEjemplo, $estadoEquipoEjemplo];
          $numeroCodigo++;
      }
    ?>
    <div class="bulk" id="bulk"
         data-estados="<?php echo htmlspecialchars(json_encode((object) $estadosPorId)); ?>"
         data-ambientes="<?php echo htmlspecialchars(json_encode((object) $ambientesPorId)); ?>"
         data-tipos="<?php echo htmlspecialchars(json_encode($nombresTipos)); ?>"
         data-marcas="<?php echo htmlspecialchars(json_encode($nombresMarcas)); ?>"
         data-existentes="<?php echo htmlspecialchars(json_encode($existentes)); ?>"
         data-ejemplos="<?php echo htmlspecialchars(json_encode($ejemplosEquipos)); ?>">
      <a class="btn-outline btn-back" href="index.php?action=equipos">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Volver a equipos
      </a>
      <p class="bulk-crumb"><a href="index.php?action=equipos">Equipos</a> / <span>Carga masiva</span></p>
      <h1 class="bulk-title">Crear equipos desde un archivo</h1>
      <p class="bulk-sub">Sube un archivo CSV o TXT, revisa los datos y registra todos los equipos de una vez.</p>

      <?php // Aviso de una sola vez: lo guarda el controlador en la sesión; aquí se muestra y se borra. ?>
      <?php if (!empty($_SESSION['flash'])): $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
        <div class="flash flash-<?php echo htmlspecialchars($flash['tipo']); ?>" role="status"><?php echo htmlspecialchars($flash['texto']); ?></div>
      <?php endif; ?>

      <ol class="steps" aria-label="Progreso">
        <li class="step is-current" data-step="1"><span class="step-dot">1</span><span>Subir archivo</span></li>
        <li class="step-line"></li>
        <li class="step" data-step="2"><span class="step-dot">2</span><span>Revisar datos</span></li>
        <li class="step-line"></li>
        <li class="step" data-step="3"><span class="step-dot">3</span><span>Crear equipos</span></li>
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
              <p class="card-sub">Una fila por equipo, con estas columnas.</p>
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
            $lineasEjemplo = ['codigo,tipo,marca,ambiente,estado'];
            foreach ($ejemplosEquipos as $filaEjemplo) {
                $lineasEjemplo[] = implode(',', $filaEjemplo);
            }
            echo htmlspecialchars(implode("\n", $lineasEjemplo));
          ?></pre>
          <ul class="checks">
            <li>La primera fila lleva los encabezados; el separador puede ser coma, punto y coma o tabulación.</li>
            <li>El código identifica al equipo y no puede existir ya en el inventario. Si se repite dentro del archivo, solo se tiene en cuenta la primera aparición.</li>
            <li>tipo debe ser uno de<?php if ($tipos): ?>: <?php echo htmlspecialchars(implode(', ', $nombresTipos)); ?><?php endif; ?>.</li>
            <li>marca debe ser una de<?php if ($marcas): ?>: <?php echo htmlspecialchars(implode(', ', $nombresMarcas)); ?><?php endif; ?>.</li>
            <li>estado se escribe con su nombre y debe existir en el sistema<?php if ($estados): ?> (<?php echo htmlspecialchars(implode(', ', $nombresEstados)); ?>)<?php endif; ?>.</li>
            <li>ambiente se escribe con su nombre; puede ir vacío y, si lo llenas, debe existir en el sistema<?php if ($ambientes): ?> (<?php echo htmlspecialchars(implode(', ', $nombresAmbientes)); ?>)<?php endif; ?>. También puedes cambiarlo en la revisión, fila por fila.</li>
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
                <th>FILA</th><th>SERIAL</th><th>TIPO</th><th>MARCA</th>
                <th>AMBIENTE</th><th>ESTADO</th><th>VALIDACIÓN</th>
              </tr>
            </thead>
            <tbody id="rows"></tbody>
          </table>
        </div>

        <div class="review-foot">
          <p id="summary"></p>
          <div class="review-actions">
            <button type="button" class="btn-add" id="btnCreate">Crear equipos</button>
          </div>
        </div>
      </section>

      <form id="submitForm" action="index.php?action=crear_equipo" method="post" hidden>
        <input type="hidden" name="equipos" id="payload">
      </form>
    </div>

<script src="js/archivo.js?v=2"></script>
<script src="js/equipos-crear.js?v=13"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
