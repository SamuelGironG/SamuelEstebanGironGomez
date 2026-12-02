// Carga masiva de usuarios. Usa las funciones de archivo.js.

// Datos que entrega el servidor en los atributos data-* de #bulk (ver app/views/usuarios/crear.php).
var datos = $('bulk').dataset;
var ESTADOS = JSON.parse(datos.estados);         // { id: nombre }
var FICHAS = JSON.parse(datos.fichas);           // { número de ficha: texto para mostrar }
var DOCUMENTOS = JSON.parse(datos.documentos);   // documentos ya registrados (como texto)
var CORREOS = JSON.parse(datos.correos);         // correos ya registrados, en minúsculas

// Roles permitidos, normalizados para comparar sin importar mayúsculas ni tildes.
var ROLES = JSON.parse(datos.roles);
for (var i = 0; i < ROLES.length; i++) {
  ROLES[i] = normalizar(ROLES[i]);
}

// Para pasar de nombre de estado a id: { nombre normalizado: id }
var ESTADO_ID = {};
for (var idEstado in ESTADOS) {
  ESTADO_ID[normalizar(ESTADOS[idEstado])] = idEstado;
}

var COLUMNAS = ['documento', 'nombre', 'apellido', 'correo', 'telefono', 'contrasena', 'estado', 'ficha', 'rol'];
var filas = [];
var filtro = 'all'; // all, ok o err

// Una contraseña segura tiene de 8 a 72 caracteres e incluye una mayúscula, una minúscula,
// un número y un carácter especial (cualquiera que no sea letra, número ni espacio).
function contrasenaSegura(clave) {
  return clave.length >= 8 && clave.length <= 72 &&
    /[A-Z]/.test(clave) && /[a-z]/.test(clave) && /[0-9]/.test(clave) && /[^A-Za-z0-9 ]/.test(clave);
}

// Devuelve el motivo del error de una fila, o '' si está bien.
// 'vistos' guarda los documentos y correos ya leídos en el archivo.
function validar(fila, vistos) {
  // Documento: número entero positivo que cabe en la base de datos.
  if (!/^[0-9]{1,10}$/.test(fila.documento) || Number(fila.documento) < 1 || Number(fila.documento) > 2147483647) {
    return 'Documento no válido';
  }
  var documento = String(Number(fila.documento));
  if (vistos['doc' + documento]) return 'Documento repetido en el archivo';
  vistos['doc' + documento] = true;
  if (DOCUMENTOS.indexOf(documento) !== -1) return 'Documento ya existe';

  if (fila.nombre === '') return 'Nombre obligatorio';
  if (fila.nombre.length > 60) return 'Nombre supera 60 caracteres';
  if (fila.apellido === '') return 'Apellido obligatorio';
  if (fila.apellido.length > 60) return 'Apellido supera 60 caracteres';
  if (/[\x00-\x1F]/.test(fila.nombre + fila.apellido + fila.correo)) return 'Hay caracteres no válidos';

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fila.correo) || fila.correo.length > 255) return 'Correo no válido';
  var correo = fila.correo.toLowerCase();
  if (vistos['correo' + correo]) return 'Correo repetido en el archivo';
  vistos['correo' + correo] = true;
  if (CORREOS.indexOf(correo) !== -1) return 'Correo ya existe';

  if (fila.telefono !== '' && (!/^[0-9]{1,10}$/.test(fila.telefono) || Number(fila.telefono) > 4294967295)) {
    return 'Teléfono no válido';
  }
  if (!contrasenaSegura(fila.contrasena)) return 'Contraseña insegura: mínimo 8 con mayúscula, minúscula, número y especial';
  if (fila.id_estado === '') return 'Estado no existe';
  if (ROLES.indexOf(normalizar(fila.rol)) === -1) return 'Rol no existe';
  return '';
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
    // El estado se escribe con su nombre; aquí se convierte a id.
    filas[n].id_estado = ESTADO_ID[normalizar(filas[n].estado)] || '';

    // Nombre, apellido y rol: primera letra en mayúscula y el resto en minúsculas. El correo va en minúsculas.
    filas[n].nombre = capitalizar(filas[n].nombre);
    filas[n].apellido = capitalizar(filas[n].apellido);
    filas[n].rol = capitalizar(filas[n].rol);
    filas[n].correo = filas[n].correo.toLowerCase();
    filas[n].error = validar(filas[n], vistos);

    // La ficha viene del archivo (puede ir vacía) y después se puede cambiar en la tabla de revisión.
    // Si el archivo trae una ficha que no existe, la fila queda con error hasta que se elija otra.
    filas[n].id_ficha = '';
    filas[n].fichaInvalida = false;
    if (filas[n].ficha !== '') {
      if (FICHAS[filas[n].ficha] !== undefined) {
        filas[n].id_ficha = filas[n].ficha;
      } else {
        filas[n].fichaInvalida = true;
      }
    }
  }

  mostrarArchivo(nombre, filas.length + ' filas leídas · separador: ' + tabla.separador);
  mostrarTabla();
}

// Motivo por el que una fila no se puede crear, o '' si está bien.
function errorDe(fila) {
  if (fila.error !== '') return fila.error;
  if (fila.fichaInvalida) return 'Ficha no existe';
  return '';
}

// Lista desplegable con las fichas para una fila de la tabla.
function selectorFicha(fila) {
  var html = '<select class="amb-select" data-fila="' + fila.fila + '">';
  html += '<option value="">Sin ficha</option>';
  for (var id in FICHAS) {
    var marcada = fila.id_ficha === id ? ' selected' : '';
    html += '<option value="' + id + '"' + marcada + '>' + escapar(FICHAS[id]) + '</option>';
  }
  return html + '</select>';
}

// Dibuja la tabla de revisión, los contadores y el resumen. La contraseña nunca se muestra.
function mostrarTabla() {
  var validas = 0;
  for (var i = 0; i < filas.length; i++) {
    if (errorDe(filas[i]) === '') validas++;
  }
  var conErrores = filas.length - validas;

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
    var error = errorDe(fila);
    var tieneError = error !== '';
    // Según el filtro elegido se saltan las filas que no corresponden.
    if ((filtro === 'ok' && tieneError) || (filtro === 'err' && !tieneError)) {
      continue;
    }

    // Etiqueta de validación: verde si la fila es válida, roja con el motivo si no.
    var etiqueta = '<span class="vbadge vok">&#10003; Válido</span>';
    if (tieneError) {
      etiqueta = '<span class="vbadge vbad">! ' + escapar(error) + '</span>';
    }
    var estado = fila.id_estado !== '' ? escapar(ESTADOS[fila.id_estado]) : '—';

    html += '<tr class="' + (tieneError ? 'row-err' : '') + '">' +
      '<td>' + fila.fila + '</td>' +
      '<td>' + escapar(fila.documento) + '</td>' +
      '<td>' + escapar(fila.nombre + ' ' + fila.apellido) + '</td>' +
      '<td>' + escapar(fila.correo) + '</td>' +
      '<td>' + escapar(fila.telefono || '—') + '</td>' +
      '<td>' + estado + '</td>' +
      '<td>' + selectorFicha(fila) + '</td>' +
      '<td>' + escapar(fila.rol) + '</td>' +
      '<td>' + etiqueta + '</td></tr>';
  }
  if (html === '') {
    html = '<tr><td colspan="9" class="empty">No hay filas para mostrar.</td></tr>';
  }
  $('rows').innerHTML = html;

  // Resumen del pie y texto del botón: cuántos usuarios se crearán.
  var resumen = '<strong>' + validas + ' usuarios</strong> listos para crear';
  if (conErrores > 0) {
    resumen += ' · ' + conErrores + ' filas se omitirán';
  }
  $('summary').innerHTML = resumen;
  $('btnCreate').textContent = 'Crear ' + validas + ' usuarios';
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

// Cambiar la ficha de una sola fila. Al elegir (o quitar) una ficha, se deja de usar la del archivo.
$('rows').onchange = function (evento) {
  var lista = evento.target;
  if (!lista.classList.contains('amb-select')) return;
  for (var i = 0; i < filas.length; i++) {
    if (String(filas[i].fila) === lista.dataset.fila) {
      filas[i].id_ficha = lista.value;
      filas[i].fichaInvalida = false;
    }
  }
  mostrarTabla();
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
  descargar('plantilla_usuarios.csv', contenidoPlantilla(','), 'text/csv');
};
$('btnTemplateTxt').onclick = function () {
  descargar('plantilla_usuarios.txt', contenidoPlantilla('\t'), 'text/plain');
};

// Enviar al servidor solo las filas válidas.
$('btnCreate').onclick = function () {
  var validas = [];
  for (var i = 0; i < filas.length; i++) {
    if (errorDe(filas[i]) === '') {
      validas.push({
        documento: filas[i].documento,
        nombre: filas[i].nombre,
        apellido: filas[i].apellido,
        correo: filas[i].correo,
        telefono: filas[i].telefono,
        contrasena: filas[i].contrasena,
        id_estado: filas[i].id_estado,
        id_ficha: filas[i].id_ficha,
        rol: filas[i].rol
      });
    }
  }
  if (validas.length === 0) return;

  $('payload').value = JSON.stringify(validas);
  cambiarPaso(3);
  $('submitForm').submit();
};
