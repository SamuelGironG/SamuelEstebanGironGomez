<?php

class Multa
{
    private $db;

    // Recibe la conexión a la base de datos (PDO).
    public function __construct($db)
    {
        $this->db = $db;
    }

    // ---------- Consultas ----------

    // Dice si el usuario tiene alguna multa pendiente de pago.
    public function tienePendiente($documento)
    {
        $sql = "SELECT COUNT(*) FROM multa m
                JOIN estado es ON m.id_estado = es.id_estado
                JOIN devolucion d ON m.id_devolucion = d.id_devolucion
                JOIN prestamo p ON d.id_prestamo = p.id_prestamo
                WHERE p.id_usuario_aprendiz = ? AND es.nombre_estado = 'Pendiente' AND es.tipo_estado = 'MULTA'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$documento]);
        return $stmt->fetchColumn() > 0;
    }

    // Todas las multas con los datos de la devolución, el préstamo, el solicitante y el equipo.
    public function listar()
    {
        $sql = "SELECT m.id_multa, m.horas_retraso, m.horas_retraso_fin, m.valor_total,
                       em.nombre_estado AS estado_multa,
                       d.id_devolucion, d.fecha_devolucion,
                       p.id_prestamo, p.codigo, p.fecha_devolucion_programada, p.id_usuario_aprendiz,
                       u.nombre, u.apellido, u.correo,
                       te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo,
                       t.tarifa_base, t.tarifa_fin
                FROM multa m
                JOIN estado em ON m.id_estado = em.id_estado
                JOIN devolucion d ON m.id_devolucion = d.id_devolucion
                JOIN prestamo p ON d.id_prestamo = p.id_prestamo
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN tarifa t ON m.id_tarifa = t.id_tarifa
                ORDER BY m.id_multa DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Totales para las tarjetas del encabezado: cuántas hay, cuántas faltan por pagar y cuánto suman.
    public function totales()
    {
        // Cada comparación vale 1 o 0, así SUM() cuenta o suma solo las filas que cumplen.
        $sql = "SELECT COUNT(*) AS total,
                       IFNULL(SUM(es.nombre_estado = 'Pendiente'), 0) AS pendientes,
                       IFNULL(SUM(es.nombre_estado = 'Pagada'), 0) AS pagadas,
                       IFNULL(SUM(m.valor_total * (es.nombre_estado = 'Pendiente')), 0) AS por_cobrar,
                       IFNULL(SUM(m.valor_total * (es.nombre_estado = 'Pagada')), 0) AS recaudado
                FROM multa m
                JOIN estado es ON m.id_estado = es.id_estado";
        $fila = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
        return $fila ? $fila : ['total' => 0, 'pendientes' => 0, 'pagadas' => 0, 'por_cobrar' => 0, 'recaudado' => 0];
    }

    // Tarifa vigente tomada de la tabla tarifa (la primera registrada).
    public function tarifa()
    {
        $fila = $this->db->query("SELECT id_tarifa, tarifa_base, tarifa_fin FROM tarifa ORDER BY id_tarifa LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        return $fila ? $fila : null;
    }

    // Crea las multas que falten para devoluciones con retraso (por si se registraron antes de esta vista).
    public function sincronizar()
    {
        $sql = "SELECT d.id_devolucion, p.fecha_devolucion_programada, d.fecha_devolucion
                FROM devolucion d
                JOIN prestamo p ON d.id_prestamo = p.id_prestamo
                LEFT JOIN multa m ON m.id_devolucion = d.id_devolucion
                WHERE m.id_multa IS NULL
                  AND d.fecha_devolucion > p.fecha_devolucion_programada";
        $filas = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($filas as $fila) {
            $this->generar($fila['id_devolucion'], $fila['fecha_devolucion_programada'], $fila['fecha_devolucion']);
        }
    }

    // Genera la multa de una devolución si terminó con retraso. Devuelve el id creado o 0.
    // $inicio es la fecha programada y $fin la fecha real de devolución (ambas con hora).
    public function generar($idDevolucion, $inicio, $fin)
    {
        // Una devolución solo puede tener una multa.
        $stmt = $this->db->prepare("SELECT id_multa FROM multa WHERE id_devolucion = ?");
        $stmt->execute([$idDevolucion]);
        if ($stmt->fetchColumn()) {
            return 0;
        }

        $horas = self::calcularHoras($inicio, $fin);
        $totalHoras = $horas['semana'] + $horas['fin'];
        if ($totalHoras <= 0) {
            return 0;
        }

        $tarifa = $this->tarifa();
        if (!$tarifa) {
            return 0;
        }

        $valor = round($horas['semana'] * $tarifa['tarifa_base'] + $horas['fin'] * $tarifa['tarifa_fin'], 2);

        $idPendiente = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'Pendiente' AND tipo_estado = 'MULTA'");
        if ($idPendiente == 0) {
            return 0;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO multa (horas_retraso, horas_retraso_fin, valor_total, id_tarifa, id_estado, id_devolucion)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$horas['semana'], $horas['fin'], $valor, $tarifa['id_tarifa'], $idPendiente, $idDevolucion]);
        return (int) $this->db->lastInsertId();
    }

    // Marca una multa como pagada. Devuelve '' si salió bien o el motivo del error.
    public function pagar($id)
    {
        $stmt = $this->db->prepare(
            "SELECT m.id_multa, es.nombre_estado
             FROM multa m JOIN estado es ON m.id_estado = es.id_estado
             WHERE m.id_multa = ?"
        );
        $stmt->execute([$id]);
        $multa = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$multa) {
            return 'La multa no existe.';
        }
        if ($multa['nombre_estado'] == 'Pagada') {
            return 'La multa ya está pagada.';
        }

        $idPagada = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'Pagada' AND tipo_estado = 'MULTA'");
        if ($idPagada == 0) {
            return 'El estado Pagada no está configurado.';
        }

        $stmt = $this->db->prepare("UPDATE multa SET id_estado = ? WHERE id_multa = ?");
        $stmt->execute([$idPagada, $id]);
        return '';
    }

    // Valor total de una multa (para avisar en el flash al registrar la devolución).
    public function valor($id)
    {
        $stmt = $this->db->prepare("SELECT valor_total FROM multa WHERE id_multa = ?");
        $stmt->execute([$id]);
        return (float) $stmt->fetchColumn();
    }

    // ---------- Cálculo ----------

    // Reparte el tiempo de retraso entre horas de semana y de fin de semana.
    // Se corta a medianoche para que cada tramo pertenezca a un solo día.
    public static function calcularHoras($inicio, $fin)
    {
        $resultado = ['semana' => 0.0, 'fin' => 0.0];

        $desde = new DateTime($inicio);
        $hasta = new DateTime($fin);
        if ($hasta <= $desde) {
            return $resultado;
        }

        $cursor = clone $desde;
        while ($cursor < $hasta) {
            // Siguiente medianoche; si el retraso termina antes, se corta en la fecha real.
            $siguiente = (clone $cursor)->setTime(0, 0, 0)->modify('+1 day');
            if ($siguiente > $hasta) {
                $siguiente = clone $hasta;
            }

            $horas = ($siguiente->getTimestamp() - $cursor->getTimestamp()) / 3600;
            $dia = (int) $cursor->format('N'); // 1 = lunes ... 7 = domingo
            if ($dia >= 6) {
                $resultado['fin'] += $horas;
            } else {
                $resultado['semana'] += $horas;
            }

            $cursor = $siguiente;
        }

        $resultado['semana'] = round($resultado['semana'], 2);
        $resultado['fin'] = round($resultado['fin'], 2);
        return $resultado;
    }

    // Ejecuta una consulta con un valor y devuelve el id encontrado (0 si no hay).
    private function buscarId($sql, $valor = null)
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($valor === null ? [] : [$valor]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : 0;
    }
}
