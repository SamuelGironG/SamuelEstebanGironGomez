// Carga masiva de equipos. Usa las funciones de archivo.js.

// Datos que entrega el servidor en los atributos data-* de #bulk (ver app/views/equipos/crear.php).
var datos = $('bulk').dataset;
var ESTADOS = JSON.parse(datos.estados);       // { id: nombre }
var AMBIENTES = JSON.parse(datos.ambientes);   // { id: nombre }
var EXISTENTES = JSON.parse(datos.existentes); // códigos ya registrados, en mayúsculas

// Tipos y marcas permitidos, normalizados para comparar sin importar mayúsculas ni tildes.
var TIPOS = JSON.parse(datos.tipos);
var MARCAS = JSON.parse(datos.marcas);
for (var i = 0; i < TIPOS.length; i++) {
  TIPOS[i] = normalizar(TIPOS[i]);
}
for (var j = 0; j < MARCAS.length; j++) {
  MARCAS[j] = normalizar(MARCAS[j]);
}

// Para pasar de nombre a id: { nombre normalizado: id }
var ESTADO_ID = {};
for (var idEstado in ESTADOS) {
  ESTADO_ID[normalizar(ESTADOS[idEstado])] = idEstado;
}
var AMBIENTE_ID = {};
for (var idAmbiente in AMBIENTES) {
  AMBIENTE_ID[normalizar(AMBIENTES[idAmbiente])] = idAmbiente;
}

var COLUMNAS = ['codigo', 'tipo', 'marca', 'ambiente', 'estado'];
var filas = [];
var filtro = 'all'; // all, ok o err

// Devuelve el motivo del error de una fila, o '' si está bien. 'vistos' guarda los códigos ya leídos.
function validar(fila, vistos) {
  if (fila.codigo === '') return 'Código obligatorio';
  if (fila.codigo.length > 50) return 'Código supera 50 caracteres';
  if (/[\x00-\x1F]/.test(fila.codigo)) return 'Código con caracteres no válidos';
  if (fila.tipo === '') return 'Tipo obligatorio';
  if (fila.marca === '') return 'Marca obligatoria';

  var codigo = fila.codigo.toUpperCase();

  // Si el código ya salió en el archivo no es un error: se ignora esta fila y se queda la primera aparición.
  if (vistos[codigo]) {
    fila.duplicada = true;
    return '';
  }
  if (EXISTENTES.indexOf(codigo) !== -1) return 'Código ya existe';

  if (TIPOS.indexOf(normalizar(fila.tipo)) === -1) return 'Tipo no existe';
  if (MARCAS.indexOf(normalizar(fila.marca)) === -1) return 'Marca no existe';
  if (fila.ambiente !== '' && fila.id_ambien === '') return 'Ambiente no existe';
  if (fila.id_estado === '') return 'Estado no existe';

  // Solo los códigos que terminan válidos cuentan como "vistos" para las filas siguientes.
  vistos[codigo] = true;
  return '';
}

// Una fila repetida en el archivo se omite en silencio (no cuenta como error ni se envía).
function seIgnora(fila) {
  return fila.duplicada === true;
}

// Procesa el contenido del archivo.
function cargar(texto, nombre) {
  var tabla = leerTabla(texto, COLUMNAS);
  if (tabla.error !== '') {
    filas = [];
    reiniciarArchivo(tabla.error);
    return;
  }

  filas = tabla.filas;
  var vistos = {};
  for (var n = 0; n < filas.length; n++) {
    // El ambiente y el estado se escriben con su nombre; aquí se convierten a id.
    // El ambiente puede ir vacío y queda editable en la tabla de revisión.
    filas[n].id_ambien = AMBIENTE_ID[normalizar(filas[n].ambiente)] || '';
    filas[n].id_estado = ESTADO_ID[normalizar(filas[n].estado)] || '';

    // Primera letra en mayúscula y el resto en minúsculas.
    filas[n].codigo = capitalizar(filas[n].codigo);
    filas[n].tipo = capitalizar(filas[n].tipo);
    filas[n].marca = capitalizar(filas[n].marca);
    filas[n].error = validar(filas[n], vistos);
  }

  mostrarArchivo(nombre, filas.length + ' filas leídas · separador: ' + tabla.separador);
  mostrarTabla();
}

// Lista desplegable con los ambientes para una fila de la tabla.
function selectorAmbiente(fila) {
  var html = '<select class="amb-select" data-fila="' + fila.fila + '">';
  html += '<option value="">Sin ambiente</option>';
  for (var id in AMBIENTES) {
    var marcado = fila.id_ambien === id ? ' selected' : '';
    html += '<option value="' + id + '"' + marcado + '>' + escapar(AMBIENTES[id]) + '</option>';
  }
  return html + '</select>';
}

// Dibuja la tabla de revisión, los contadores y el resumen.
function mostrarTabla() {
  var validas = 0;
  var ignoradas = 0;
  for (var i = 0; i < filas.length; i++) {
    if (seIgnora(filas[i])) {
      ignoradas++;
    } else if (filas[i].error === '') {
      validas++;
    }
  }
  var conErrores = filas.length - validas - ignoradas;

  $('cAll').textContent = filas.length;
  $('cOk').textContent = validas;
  $('cErr').textContent = conErrores;

  // Marca el botón del filtro activo (Todas, Válidas o Con errores).
  var botones = document.querySelectorAll('.seg-btn');
  for (var b = 0; b < botones.length; b++) {
    botones[b].classList.toggle('active', botones[b].dataset.filter === filtro);
  }

  var html = '';
  for (var n = 0; n < filas.length; n++) {
    var fila = filas[n];
    var tieneError = fila.error !== '';
    var ignorada = seIgnora(fila);
    // Según el filtro elegido se saltan las filas que no corresponden (las repetidas solo salen en "Todas").
    if ((filtro === 'ok' && (tieneError || ignorada)) || (filtro === 'err' && !tieneError)) {
      continue;
    }

    // Etiqueta de validación: verde si es válida, gris si está repetida y roja con el motivo si tiene error.
    var etiqueta = '<span class="vbadge vok">&#10003; Válido</span>';
    if (tieneError) {
      etiqueta = '<span class="vbadge vbad">! ' + escapar(fila.error) + '</span>';
    } else if (ignorada) {
      etiqueta = '<span class="vbadge vskip">Repetido · se omite</span>';
    }
    var estado = fila.id_estado !== '' ? escapar(ESTADOS[fila.id_estado]) : '—';

    html += '<tr class="' + (tieneError ? 'row-err' : '') + '">' +
      '<td>' + fila.fila + '</td>' +
      '<td>' + escapar(fila.codigo) + '</td>' +
      '<td>' + escapar(fila.tipo) + '</td>' +
      '<td>' + escapar(fila.marca) + '</td>' +
      '<td>' + selectorAmbiente(fila) + '</td>' +
      '<td>' + estado + '</td>' +
      '<td>' + etiqueta + '</td></tr>';
  }
  if (html === '') {
    html = '<tr><td colspan="7" class="empty">No hay filas para mostrar.</td></tr>';
  }
  $('rows').innerHTML = html;

  // Resumen del pie y texto del botón: cuántos equipos se crearán.
  var omitidas = conErrores + ignoradas;
  var resumen = '<strong>' + validas + ' equipos</strong> listos para registrar';
  if (omitidas > 0) {
    resumen += ' · ' + omitidas + ' filas se omitirán';
  }
  $('summary').innerHTML = resumen;
  $('btnCreate').textContent = 'Crear ' + validas + ' equipos';
  $('btnCreate').disabled = validas === 0;
}

// Subir, quitar o arrastrar el archivo.
activarSubida(cargar, function (mensaje) {
  filas = [];
  filtro = 'all';
  reiniciarArchivo(mensaje);
});

// Botones Todas / Válidas / Con errores.
var botonesFiltro = document.querySelectorAll('.seg-btn');
for (var f = 0; f < botonesFiltro.length; f++) {
  botonesFiltro[f].onclick = function () {
    filtro = this.dataset.filter;
    mostrarTabla();
  };
}

// Cambiar el ambiente de una sola fila.
$('rows').onchange = function (evento) {
  var lista = evento.target;
  if (!lista.classList.contains('amb-select')) return;
  for (var i = 0; i < filas.length; i++) {
    if (String(filas[i].fila) === lista.dataset.fila) {
      filas[i].id_ambien = lista.value;
    }
  }
};

// Plantillas de ejemplo (CSV con comas y TXT con tabulaciones).
// Los 10 registros vienen del servidor en data-ejemplos.
var EJEMPLOS = JSON.parse(datos.ejemplos);
function contenidoPlantilla(separador) {
  var lineas = [COLUMNAS.join(separador)];
  for (var e = 0; e < EJEMPLOS.length; e++) {
    lineas.push(EJEMPLOS[e].join(separador));
  }
  return lineas.join('\n') + '\n';
}
$('btnTemplate').onclick = function () {
  descargar('plantilla_equipos.csv', contenidoPlantilla(','), 'text/csv');
};
$('btnTemplateTxt').onclick = function () {
  descargar('plantilla_equipos.txt', contenidoPlantilla('\t'), 'text/plain');
};

// Enviar al servidor solo las filas válidas.
$('btnCreate').onclick = function () {
  var validas = [];
  for (var i = 0; i < filas.length; i++) {
    if (filas[i].error === '' && !seIgnora(filas[i])) {
      validas.push({
        codigo: filas[i].codigo,
        tipo: filas[i].tipo,
        marca: filas[i].marca,
        id_ambien: filas[i].id_ambien,
        id_estado: filas[i].id_estado
      });
    }
  }
  if (validas.length === 0) return;

  $('payload').value = JSON.stringify(validas);
  cambiarPaso(3);
  $('submitForm').submit();
};
