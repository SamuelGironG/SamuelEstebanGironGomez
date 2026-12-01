// Formulario de solicitud de préstamo: muestra el equipo elegido en la tarjeta y en el resumen.

var listaEquipos = document.getElementById('codigo');
var tarjeta = document.getElementById('equipoTarjeta');

// Muestra el equipo elegido.
function mostrarEquipo() {
  var opcion = listaEquipos.options[listaEquipos.selectedIndex];
  if (!opcion || opcion.value === '') {
    tarjeta.hidden = true;
    document.getElementById('resumenEquipo').textContent = '—';
    return;
  }
  tarjeta.hidden = false;
  document.getElementById('equipoNombre').textContent = opcion.dataset.nombre;
  document.getElementById('equipoDetalle').textContent = opcion.dataset.detalle;
  document.getElementById('resumenEquipo').textContent = opcion.value;
}

// Al elegir otro equipo se actualiza la tarjeta y el resumen; al cargar se pinta el estado inicial.
listaEquipos.onchange = mostrarEquipo;
mostrarEquipo();
