// Formulario de devolución: muestra el préstamo elegido, la fecha y el estado del equipo en el resumen.

var listaPrestamos = document.getElementById('id_prestamo');
var tarjeta = document.getElementById('equipoTarjeta');
var fechaDevolucion = document.getElementById('fechaDevolucion');
var opciones = document.querySelectorAll('.opcion-estado');

// Pasa una fecha AAAA-MM-DD a día/mes/año.
function formatoFecha(texto) {
  if (texto === '') {
    return '—';
  }
  var partes = texto.split('-');
  return partes[2] + '/' + partes[1] + '/' + partes[0];
}

// Muestra el préstamo elegido en la tarjeta y en el resumen.
function mostrarPrestamo() {
  var opcion = listaPrestamos.options[listaPrestamos.selectedIndex];
  if (!opcion || opcion.value === '') {
    tarjeta.hidden = true;
    document.getElementById('resumenPrestamo').textContent = '—';
    document.getElementById('resumenEquipo').textContent = '—';
    fechaDevolucion.min = '';
    return;
  }
  tarjeta.hidden = false;
  document.getElementById('equipoNombre').textContent = opcion.dataset.nombre;
  document.getElementById('equipoDetalle').textContent = opcion.dataset.tipo + ' · ' + opcion.dataset.ambiente;
  document.getElementById('resumenPrestamo').textContent = opcion.dataset.prestamo;
  document.getElementById('resumenEquipo').textContent = opcion.dataset.equipo;
  // La devolución no puede ser anterior a la entrega del equipo.
  fechaDevolucion.min = opcion.dataset.entrega;
}

// Muestra la fecha elegida en el resumen.
function mostrarFecha() {
  document.getElementById('resumenFecha').textContent = formatoFecha(fechaDevolucion.value);
}

// Marca la opción de estado elegida y la muestra en el resumen con su color.
function mostrarCondicion() {
  var etiqueta = document.getElementById('resumenCondicion');
  for (var i = 0; i < opciones.length; i++) {
    var radio = opciones[i].querySelector('input');
    opciones[i].classList.toggle('seleccionada', radio.checked);
    if (radio.checked) {
      etiqueta.textContent = radio.value;
      etiqueta.className = 'badge ' + (radio.value === 'Buen estado' ? 'badge-green' : radio.value === 'Con desgaste' ? 'badge-orange' : 'badge-red');
    }
  }
}

// Cada cambio actualiza el resumen; al cargar la página se pinta el estado inicial.
listaPrestamos.onchange = mostrarPrestamo;
fechaDevolucion.onchange = mostrarFecha;
for (var i = 0; i < opciones.length; i++) {
  opciones[i].querySelector('input').onchange = mostrarCondicion;
}

mostrarPrestamo();
mostrarFecha();
mostrarCondicion();
