<?php
// Funciones pequeñas que usan todas las vistas.

// Escapa un texto para mostrarlo en HTML.
function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// De una lista de filas devuelve solo los valores de una columna.
// Ejemplo: columna($tipos, 'nombre_tipo') => ['Computador', 'Proyector']
function columna($filas, $campo)
{
    $valores = [];
    foreach ($filas as $fila) {
        $valores[] = $fila[$campo];
    }
    return $valores;
}

// De una lista de filas arma un arreglo id => nombre.
// Ejemplo: mapa($estados, 'id_estado', 'nombre_estado') => [2 => 'Disponible', ...]
function mapa($filas, $campoId, $campoNombre)
{
    $mapa = [];
    foreach ($filas as $fila) {
        $mapa[$fila[$campoId]] = $fila[$campoNombre];
    }
    return $mapa;
}

// Convierte un valor a JSON ya escapado para ponerlo dentro de un atributo HTML (data-...).
function atributo($valor)
{
    return e(json_encode($valor));
}

// Fecha en formato día/mes/año ('—' si no hay fecha). Ejemplo: 2026-11-30 => 30/11/2026
function fecha($texto)
{
    if ($texto == '') {
        return '—';
    }
    return date('d/m/Y', strtotime($texto));
}

// Código con el que se muestra un préstamo. Ejemplo: 78 => P-0078
function codigoPrestamo($id)
{
    return 'P-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

// Días que faltan desde hoy hasta una fecha (negativo si ya pasó).
function diasHasta($texto)
{
    $hoy = strtotime(date('Y-m-d'));
    $otra = strtotime(date('Y-m-d', strtotime($texto)));
    return (int) round(($otra - $hoy) / 86400);
}
