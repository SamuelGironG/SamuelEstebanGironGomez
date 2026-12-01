(function () {
  // Datos que entrega el servidor mediante atributos data-* de #bulk (ver app/views/equipos/crear.php)
  var data = document.getElementById('bulk').dataset;
  var ESTADOS = JSON.parse(data.estados);
  var AMBIENTES = JSON.parse(data.ambientes);
  var EXISTENTES = JSON.parse(data.existentes);
  var ESTADO_ID = {};
  Object.keys(ESTADOS).forEach(function (id) { ESTADO_ID[norm(ESTADOS[id])] = id; });
  // Tipos y marcas permitidos (comparados sin mayúsculas ni tildes).
  var TIPOS = JSON.parse(data.tipos).map(norm);
  var MARCAS = JSON.parse(data.marcas).map(norm);
  var AMBIENTE_ID = {};
  Object.keys(AMBIENTES).forEach(function (id) { AMBIENTE_ID[norm(AMBIENTES[id])] = id; });
  var COLS = ['codigo', 'tipo', 'marca', 'ambiente', 'estado'];
  var rows = [], fileName = '', filter = 'all';

  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  function setStep(n) {
    document.querySelectorAll('.step').forEach(function (el) {
      var i = +el.dataset.step;
      el.classList.toggle('is-done', i < n);
      el.classList.toggle('is-current', i === n);
      el.querySelector('.step-dot').innerHTML = i < n ? '&#10003;' : i;
    });
  }

  function detectSep(line) {
    var best = ',', n = -1;
    [',', ';', '\t'].forEach(function (s) {
      var c = line.split(s).length;
      if (c > n) { n = c; best = s; }
    });
    return best;
  }
  var SEP_NAME = { ',': 'coma', ';': 'punto y coma', '\t': 'tabulación' };

  function parseLine(line, sep) {
    var out = [], cur = '', q = false;
    for (var i = 0; i < line.length; i++) {
      var ch = line[i];
      if (q) {
        if (ch === '"' && line[i + 1] === '"') { cur += '"'; i++; }
        else if (ch === '"') q = false;
        else cur += ch;
      } else if (ch === '"') q = true;
      else if (ch === sep) { out.push(cur.trim()); cur = ''; }
      else cur += ch;
    }
    out.push(cur.trim());
    return out;
  }

  function norm(h) {
    return h.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '_');
  }

  function load(text, name) {
    text = text.replace(/^﻿/, '');
    var lines = text.split(/\r?\n/).filter(function (l) { return l.trim() !== ''; });
    if (lines.length < 2) return fail('El archivo debe tener encabezados y al menos una fila.');
    var sep = detectSep(lines[0]);
    var head = parseLine(lines[0], sep).map(norm);
    var idx = COLS.map(function (c) { return head.indexOf(c); });
    var missing = COLS.filter(function (c, i) { return idx[i] === -1; });
    if (missing.length) return fail('Faltan columnas: ' + missing.join(', ') + '.');

    var seen = {};
    rows = lines.slice(1).map(function (l, n) {
      var cells = parseLine(l, sep), r = { fila: n + 1 };
      COLS.forEach(function (c, i) { r[c] = cells[idx[i]] || ''; });
      // El ambiente viene por nombre (puede ir vacío); se convierte a id y queda editable en la tabla.
      r.id_ambien = AMBIENTE_ID[norm(r.ambiente)] || '';
      r.id_estado = ESTADO_ID[norm(r.estado)] || '';
      r.error = validate(r, seen);
      return r;
    });
    fileName = name;
    $('fileError').hidden = true;
    $('fileName').textContent = name;
    $('fileInfo').textContent = rows.length + ' filas leídas · separador: ' + SEP_NAME[sep];
    $('fileRow').hidden = false;
    $('review').hidden = false;
    setStep(2);
    render();
  }

  // Límites iguales a los de la BD (ver Equipo::limpiarFila en el modelo).
  var LIMITES = { codigo: 50, tipo: 50, marca: 50 };
  var NOMBRES = { codigo: 'Código', tipo: 'Tipo', marca: 'Marca' };

  function validate(r, seen) {
    for (var c in LIMITES) {
      if (!r[c]) return NOMBRES[c] + ' obligatorio';
      if (/[\x00-\x1F\x7F]/.test(r[c])) return NOMBRES[c] + ' con caracteres no válidos';
      if (r[c].length > LIMITES[c]) return NOMBRES[c] + ' supera ' + LIMITES[c] + ' caracteres';
    }
    var cod = r.codigo.toUpperCase();
    if (seen[cod]) return 'Código repetido en el archivo';
    seen[cod] = true;
    if (EXISTENTES.indexOf(cod) !== -1) return 'Código ya existe';
    if (TIPOS.indexOf(norm(r.tipo)) === -1) return 'Tipo no existe';
    if (MARCAS.indexOf(norm(r.marca)) === -1) return 'Marca no existe';
    if (r.ambiente && !r.id_ambien) return 'Ambiente no existe';
    if (!r.id_estado) return 'Estado no existe';
    return '';
  }

  function fail(msg) {
    reset(true);
    var el = $('fileError');
    el.textContent = msg;
    el.hidden = false;
  }

  function reset(keepError) {
    rows = []; fileName = ''; filter = 'all';
    $('fileInput').value = '';
    $('fileRow').hidden = true;
    $('review').hidden = true;
    if (!keepError) $('fileError').hidden = true;
    setStep(1);
  }

  function ambSelect(r) {
    var opts = '<option value="">Sin ambiente</option>';
    Object.keys(AMBIENTES).forEach(function (id) {
      opts += '<option value="' + id + '"' + (r.id_ambien === id ? ' selected' : '') + '>' + esc(AMBIENTES[id]) + '</option>';
    });
    return '<select class="amb-select" data-fila="' + r.fila + '">' + opts + '</select>';
  }

  function render() {
    var ok = rows.filter(function (r) { return !r.error; }).length;
    var err = rows.length - ok;
    $('cAll').textContent = rows.length;
    $('cOk').textContent = ok;
    $('cErr').textContent = err;
    document.querySelectorAll('.seg-btn').forEach(function (b) {
      b.classList.toggle('active', b.dataset.filter === filter);
    });

    var list = rows.filter(function (r) {
      return filter === 'all' || (filter === 'ok' ? !r.error : !!r.error);
    });
    $('rows').innerHTML = list.length ? list.map(function (r) {
      var badge = r.error
        ? '<span class="vbadge vbad">! ' + esc(r.error) + '</span>'
        : '<span class="vbadge vok">&#10003; Válido</span>';
      var estado = ESTADOS[r.id_estado] ? esc(ESTADOS[r.id_estado]) : '—';
      return '<tr class="' + (r.error ? 'row-err' : '') + '"><td>' + r.fila + '</td><td>' + esc(r.codigo) +
        '</td><td>' + esc(r.tipo) + '</td><td>' + esc(r.marca) +
        '</td><td>' + ambSelect(r) +
        '</td><td>' + estado + '</td><td>' + badge + '</td></tr>';
    }).join('') : '<tr><td colspan="7" class="empty">No hay filas para mostrar.</td></tr>';

    $('summary').innerHTML = '<strong>' + ok + ' equipos</strong> listos para registrar' +
      (err ? ' · ' + err + ' filas se omitirán' : '');
    $('btnCreate').textContent = 'Crear ' + ok + ' equipos';
    $('btnCreate').disabled = ok === 0;
  }

  function download(name, content, mime) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + content], { type: (mime || 'text/csv') + ';charset=utf-8' }));
    a.download = name;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  function readFile(file) {
    if (!file) return;
    if (!/\.(csv|txt)$/i.test(file.name)) return fail('Solo se aceptan archivos .csv o .txt.');
    var fr = new FileReader();
    fr.onload = function () { load(String(fr.result), file.name); };
    fr.readAsText(file, 'UTF-8');
  }

  $('btnPick').onclick = function () { $('fileInput').click(); };
  $('fileInput').onchange = function (e) { readFile(e.target.files[0]); };
  $('btnRemove').onclick = function () { reset(); };
  var dz = $('dropzone');
  ['dragenter', 'dragover'].forEach(function (ev) {
    dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('over'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('over'); });
  });
  dz.addEventListener('drop', function (e) { readFile(e.dataTransfer.files[0]); });

  document.querySelectorAll('.seg-btn').forEach(function (b) {
    b.onclick = function () { filter = b.dataset.filter; render(); };
  });

  $('rows').addEventListener('change', function (e) {
    var el = e.target;
    if (!el.classList.contains('amb-select')) return;
    rows.forEach(function (r) { if (String(r.fila) === el.dataset.fila) r.id_ambien = el.value; });
  });
  $('ambAll').onchange = function () {
    var v = this.value;
    rows.forEach(function (r) { r.id_ambien = v; });
    render();
  };

  $('btnTemplate').onclick = function () {
    download('plantilla_equipos.csv', COLS.join(',') + '\nEQ-0011,Computador,Lenovo,Ambiente 4010,Disponible\n');
  };
  // Plantilla de texto plano: mismas columnas, separadas por tabulación.
  $('btnTemplateTxt').onclick = function () {
    download('plantilla_equipos.txt', COLS.join('\t') + '\nEQ-0011\tComputador\tLenovo\tAmbiente 4010\tDisponible\n', 'text/plain');
  };
  $('btnCreate').onclick = function () {
    var valid = rows.filter(function (r) { return !r.error; }).map(function (r) {
      var o = {}; COLS.forEach(function (c) { o[c] = r[c]; }); o.id_ambien = r.id_ambien || ''; o.id_estado = r.id_estado; return o;
    });
    if (!valid.length) return;
    $('payload').value = JSON.stringify(valid);
    setStep(3);
    $('submitForm').submit();
  };
})();
