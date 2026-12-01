// Listados de equipos y de usuarios: filtro por texto y por tipo/rol, paginación de 10 en 10
// y menú de tres puntos de cada fila.

var POR_PAGINA = 10;

var buscador = document.getElementById('buscador');
var botones = document.querySelectorAll('.chip');
var filas = document.querySelectorAll('#equiposBody tr[data-texto]');
var sinResultados = document.getElementById('sinResultados');
var contador = document.getElementById('contador');
var total = document.getElementById('total');
var paginador = document.getElementById('paginador');
var paginaInfo = document.getElementById('paginaInfo');
var btnAnterior = document.getElementById('btnAnterior');
var btnSiguiente = document.getElementById('btnSiguiente');

var tipoActivo = '';    // '' = todos
var coinciden = [];     // filas que cumplen el filtro actual
var pagina = 1;         // página que se está viendo
var menuAbierto = null; // { boton, menu }

// Minúsculas y sin tildes: así "camara" encuentra "Cámara".
function limpiar(texto) {
  return texto.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

// Busca las filas que cumplen el texto buscado y el tipo elegido, y vuelve a la primera página.
function filtrar() {
  var busqueda = limpiar(buscador.value);
  coinciden = [];

  for (var i = 0; i < filas.length; i++) {
    var coincideTipo = tipoActivo === '' || filas[i].dataset.tipo === tipoActivo;
    var coincideTexto = busqueda === '' || limpiar(filas[i].dataset.texto).indexOf(busqueda) !== -1;
    if (coincideTipo && coincideTexto) {
      coinciden.push(filas[i]);
    }
  }

  pagina = 1;
  mostrarPagina();
}

// Muestra solo las filas de la página actual y actualiza el pie del listado.
function mostrarPagina() {
  var totalPaginas = Math.max(1, Math.ceil(coinciden.length / POR_PAGINA));
  var inicio = (pagina - 1) * POR_PAGINA;
  var fin = Math.min(inicio + POR_PAGINA, coinciden.length);

  for (var i = 0; i < filas.length; i++) {
    filas[i].hidden = true;
  }
  for (var j = inicio; j < fin; j++) {
    coinciden[j].hidden = false;
  }

  contador.textContent = coinciden.length === 0 ? '0' : (inicio + 1) + '–' + fin;
  total.textContent = coinciden.length;
  sinResultados.hidden = coinciden.length !== 0 || filas.length === 0;

  // Los botones de página solo aparecen cuando hay más de 10 filas.
  paginador.hidden = coinciden.length <= POR_PAGINA;
  paginaInfo.textContent = 'Página ' + pagina + ' de ' + totalPaginas;
  btnAnterior.disabled = pagina <= 1;
  btnSiguiente.disabled = pagina >= totalPaginas;
}

btnAnterior.onclick = function () {
  pagina--;
  mostrarPagina();
};
btnSiguiente.onclick = function () {
  pagina++;
  mostrarPagina();
};

// Marca el botón pulsado y filtra por su tipo.
function elegirTipo(boton) {
  for (var i = 0; i < botones.length; i++) {
    botones[i].classList.remove('active');
  }
  boton.classList.add('active');
  tipoActivo = boton.dataset.tipo;
  filtrar();
}

for (var i = 0; i < botones.length; i++) {
  botones[i].onclick = function () {
    elegirTipo(this);
  };
}
buscador.oninput = filtrar;

// Al abrir la página se muestra la primera página.
filtrar();

// ---------- Menú de tres puntos ----------

// Cierra el menú de tres puntos que esté abierto.
function cerrarMenu() {
  if (menuAbierto === null) {
    return;
  }
  menuAbierto.menu.hidden = true;
  menuAbierto.boton.setAttribute('aria-expanded', 'false');
  menuAbierto = null;
}

// Abre el menú junto al botón. Usa position:fixed para que la tabla no lo recorte.
function abrirMenu(boton) {
  var menu = boton.parentNode.querySelector('.row-menu');
  menu.hidden = false;

  var caja = boton.getBoundingClientRect();
  var arriba = caja.bottom + 6;
  // Si no cabe hacia abajo, se abre hacia arriba.
  if (arriba + menu.offsetHeight > window.innerHeight - 8) {
    arriba = Math.max(8, caja.top - menu.offsetHeight - 6);
  }
  menu.style.top = arriba + 'px';
  menu.style.left = Math.max(8, caja.right - menu.offsetWidth) + 'px';

  boton.setAttribute('aria-expanded', 'true');
  menuAbierto = { boton: boton, menu: menu };
}

// Un solo clic en la página decide qué hacer: abrir, cerrar o dejar el menú como está.
document.onclick = function (evento) {
  var boton = evento.target.closest('.kebab');

  if (boton) {
    var eraElMismo = menuAbierto !== null && menuAbierto.boton === boton;
    cerrarMenu();
    if (!eraElMismo) {
      abrirMenu(boton);
    }
  } else if (!evento.target.closest('.row-menu')) {
    cerrarMenu();
  }
};
document.onkeydown = function (evento) {
  if (evento.key === 'Escape') {
    cerrarMenu();
  }
};
// El menú es de posición fija, así que se cierra al cambiar el tamaño de la ventana o al hacer scroll.
window.onresize = cerrarMenu;
window.addEventListener('scroll', cerrarMenu, true);
