// Funciones compartidas por las pantallas de carga de archivos (equipos y usuarios).

function $(id) {
  return document.getElementById(id);
}

// Escapa un texto para ponerlo dentro de HTML.
function escapar(texto) {
  return String(texto)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

// Minúsculas, sin tildes y con guiones bajos en lugar de espacios.
// Sirve para comparar encabezados y nombres sin importar cómo se escriban.
function normalizar(texto) {
  return String(texto).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '_');
}

// Primera letra en mayúscula y las demás en minúsculas. Ejemplo: "lAURA gÓMEZ" => "Laura gómez"
function capitalizar(texto) {
  return texto.charAt(0).toUpperCase() + texto.slice(1).toLowerCase();
}

// Marca el paso actual (1, 2 o 3) en la barra de progreso.
function cambiarPaso(actual) {
  var pasos = document.querySelectorAll('.step');
  for (var i = 0; i < pasos.length; i++) {
    var numero = Number(pasos[i].dataset.step);
    pasos[i].classList.toggle('is-done', numero < actual);
    pasos[i].classList.toggle('is-current', numero === actual);
    pasos[i].querySelector('.step-dot').innerHTML = numero < actual ? '&#10003;' : numero;
  }
}

// Averigua si el archivo usa coma, punto y coma o tabulación mirando su primera línea.
function detectarSeparador(linea) {
  var opciones = [',', ';', '\t'];
  var mejor = ',';
  var maximo = 0;
  for (var i = 0; i < opciones.length; i++) {
    var cantidad = linea.split(opciones[i]).length;
    if (cantidad > maximo) {
      maximo = cantidad;
      mejor = opciones[i];
    }
  }
  return mejor;
}

// Separa una línea en celdas respetando las comillas.
function leerLinea(linea, separador) {
  var celdas = [];
  var actual = '';
  var entreComillas = false;
  for (var i = 0; i < linea.length; i++) {
    var letra = linea[i];
    // Dentro de comillas se respeta todo, incluido el separador; dos comillas seguidas son una sola comilla.
    if (entreComillas) {
      if (letra === '"' && linea[i + 1] === '"') {
        actual += '"';
        i++;
      } else if (letra === '"') {
        entreComillas = false;
      } else {
        actual += letra;
      }
    } else if (letra === '"') {
      entreComillas = true;
    } else if (letra === separador) {
      celdas.push(actual.trim());
      actual = '';
    } else {
      actual += letra;
    }
  }
  celdas.push(actual.trim());
  return celdas;
}

// Convierte el texto del archivo en filas. Cada fila es un objeto con una propiedad por columna.
// Devuelve { error, filas, separador }; si hay un problema, 'error' trae el mensaje.
function leerTabla(texto, columnas) {
  texto = texto.replace(/^﻿/, '');

  // Se ignoran las líneas vacías.
  var todas = texto.split(/\r?\n/);
  var lineas = [];
  for (var i = 0; i < todas.length; i++) {
    if (todas[i].trim() !== '') {
      lineas.push(todas[i]);
    }
  }
  if (lineas.length < 2) {
    return { error: 'El archivo debe tener encabezados y al menos una fila.' };
  }

  var separador = detectarSeparador(lineas[0]);
  var nombresSeparador = { ',': 'coma', ';': 'punto y coma', '\t': 'tabulación' };

  // Se busca en qué posición viene cada columna.
  var encabezados = leerLinea(lineas[0], separador);
  for (var h = 0; h < encabezados.length; h++) {
    encabezados[h] = normalizar(encabezados[h]);
  }
  var posiciones = {};
  var faltan = [];
  for (var c = 0; c < columnas.length; c++) {
    posiciones[columnas[c]] = encabezados.indexOf(columnas[c]);
    if (posiciones[columnas[c]] === -1) {
      faltan.push(columnas[c]);
    }
  }
  if (faltan.length > 0) {
    return { error: 'Faltan columnas: ' + faltan.join(', ') + '.' };
  }

  var filas = [];
  for (var n = 1; n < lineas.length; n++) {
    var celdas = leerLinea(lineas[n], separador);
    var fila = { fila: n };
    for (var k = 0; k < columnas.length; k++) {
      fila[columnas[k]] = celdas[posiciones[columnas[k]]] || '';
    }
    filas.push(fila);
  }
  return { error: '', filas: filas, separador: nombresSeparador[separador] };
}

// Descarga un archivo de texto (se usa para las plantillas).
function descargar(nombre, contenido, tipo) {
  var enlace = document.createElement('a');
  enlace.href = URL.createObjectURL(new Blob(['﻿' + contenido], { type: tipo + ';charset=utf-8' }));
  enlace.download = nombre;
  enlace.click();
  URL.revokeObjectURL(enlace.href);
}

// Muestra el archivo elegido y la tabla de revisión.
function mostrarArchivo(nombre, resumen) {
  $('fileError').hidden = true;
  $('fileName').textContent = nombre;
  $('fileInfo').textContent = resumen;
  $('fileRow').hidden = false;
  $('review').hidden = false;
  cambiarPaso(2);
}

// Oculta el archivo y la revisión; si se pasa un mensaje, lo muestra como error.
function reiniciarArchivo(mensaje) {
  $('fileInput').value = '';
  $('fileRow').hidden = true;
  $('review').hidden = true;
  $('fileError').hidden = !mensaje;
  $('fileError').textContent = mensaje || '';
  cambiarPaso(1);
}

// Conecta el botón, el selector y la zona de arrastre.
// alLeer(texto, nombre) se llama con el contenido del archivo; alQuitar() al pulsar "Quitar".
function activarSubida(alLeer, alQuitar) {
  var zona = $('dropzone');

  // Valida la extensión, lee el archivo como texto y se lo entrega a alLeer.
  function leerArchivo(archivo) {
    if (!archivo) {
      return;
    }
    if (!/\.(csv|txt)$/i.test(archivo.name)) {
      alQuitar('Solo se aceptan archivos .csv o .txt.');
      return;
    }
    var lector = new FileReader();
    lector.onload = function () {
      alLeer(String(lector.result), archivo.name);
    };
    lector.readAsText(archivo, 'UTF-8');
  }

  // El botón "Seleccionar archivo" abre el selector del navegador; "Quitar" limpia la pantalla.
  $('btnPick').onclick = function () {
    $('fileInput').click();
  };
  $('fileInput').onchange = function () {
    leerArchivo($('fileInput').files[0]);
  };
  $('btnRemove').onclick = function () {
    alQuitar('');
  };

  // Arrastrar y soltar: la zona se resalta mientras pasa un archivo y se lee al soltarlo.
  zona.ondragover = function (evento) {
    evento.preventDefault();
    zona.classList.add('over');
  };
  zona.ondragleave = function () {
    zona.classList.remove('over');
  };
  zona.ondrop = function (evento) {
    evento.preventDefault();
    zona.classList.remove('over');
    leerArchivo(evento.dataTransfer.files[0]);
  };
}
