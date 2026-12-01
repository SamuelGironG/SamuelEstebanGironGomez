// Filtro del listado de equipos: búsqueda por texto + chips por tipo, todo en el navegador.
(function () {
  var buscador = document.getElementById('buscador');
  var chips = document.querySelectorAll('.chip');
  var filas = document.querySelectorAll('#equiposBody tr[data-texto]');
  var vacio = document.getElementById('sinResultados');
  var contador = document.getElementById('contador');
  var tipoActivo = '';

  // Minúsculas y sin tildes, para que "camara" encuentre "Cámara".
  function limpiar(s) {
    return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
  }

  function filtrar() {
    var q = limpiar(buscador.value);
    var visibles = 0;
    filas.forEach(function (tr) {
      var coincide = (!tipoActivo || tr.dataset.tipo === tipoActivo) &&
                     (!q || limpiar(tr.dataset.texto).indexOf(q) !== -1);
      tr.hidden = !coincide;
      if (coincide) visibles++;
    });
    contador.textContent = visibles;
    if (vacio) vacio.hidden = visibles !== 0 || filas.length === 0;
  }

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      chips.forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      tipoActivo = chip.dataset.tipo || '';
      filtrar();
    });
  });
  buscador.addEventListener('input', filtrar);
})();
