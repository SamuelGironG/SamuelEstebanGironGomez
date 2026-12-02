<?php

class Devolucion
{
    // Condiciones en las que se puede recibir un equipo, con el estado en que queda el equipo después.
    // Un equipo dañado pasa a mantenimiento; los demás quedan disponibles para el siguiente turno.
    const CONDICIONES = [
        'Buen estado' => 'Disponible',
        'Con desgaste' => 'Disponible',
        'Dañado' => 'Mantenimiento',
    ];

    private $db;

    // Recibe la conexión a la base de datos (PDO).
    public function __construct($db)
    {
        $this->db = $db;
    }

    // ---------- Consultas ----------

    // Todas las devoluciones, las más recientes primero.
    public function listar()
    {
        $sql = "SELECT d.id_devolucion, d.fecha_devolucion, d.observaciones, ed.nombre_estado AS condicion,
                       p.id_prestamo, p.fecha_devolucion_programada, p.codigo, p.id_usuario_aprendiz,
                       DATEDIFF(DATE(d.fecha_devolucion), DATE(p.fecha_devolucion_programada)) AS dias_retraso,
                       u.nombre, u.apellido, te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo
                FROM devolucion d
                JOIN estado ed ON d.id_estado = ed.id_estado
                JOIN prestamo p ON d.id_prestamo = p.id_prestamo
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                ORDER BY d.fecha_devolucion DESC, d.id_devolucion DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una devolución con todos sus datos, o false si no existe.
    public function obtener($id)
    {
        $sql = "SELECT d.id_devolucion, d.fecha_devolucion, d.observaciones, ed.nombre_estado AS condicion,
                       p.id_prestamo, p.fecha_entrega_equipo, p.fecha_devolucion_programada, p.codigo, p.id_usuario_aprendiz,
                       DATEDIFF(DATE(d.fecha_devolucion), DATE(p.fecha_devolucion_programada)) AS dias_retraso,
                       u.nombre, u.apellido, u.correo, u.telefono,
                       ad.nombre AS admin_nombre, ad.apellido AS admin_apellido, d.id_usuario_admin,
                       te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo, am.nombre_ambiente
                FROM devolucion d
                JOIN estado ed ON d.id_estado = ed.id_estado
                JOIN prestamo p ON d.id_prestamo = p.id_prestamo
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN usuario ad ON d.id_usuario_admin = ad.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN ambien am ON e.id_ambien = am.id_ambien
                WHERE d.id_devolucion = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Los préstamos que se pueden devolver: los que están 'Vigente'.
    public function listarPrestamosActivos()
    {
        $sql = "SELECT p.id_prestamo, p.fecha_entrega_equipo, p.fecha_devolucion_programada, p.codigo,
                       CONCAT(u.nombre, ' ', u.apellido) AS solicitante,
                       CONCAT_WS(' ', te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo) AS nombre_equipo,
                       te.nombre_tipo, IFNULL(am.nombre_ambiente, 'Sin ambiente') AS nombre_ambiente
                FROM prestamo p
                JOIN estado es ON p.id_estado = es.id_estado
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN ambien am ON e.id_ambien = am.id_ambien
                WHERE es.nombre_estado = 'Vigente' AND es.tipo_estado = 'PRESTAMO'
                ORDER BY p.fecha_devolucion_programada ASC, p.id_prestamo ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------- Cambios ----------

    // Registra la devolución de un préstamo vigente. Devuelve ['error' => motivo o '', 'id' => número].
    // Todo se hace junto: se guarda la devolución, el préstamo queda 'Finalizado' y el equipo cambia de estado.
    // $documentoAdmin es el administrador que tiene la sesión iniciada.
    public function crear($datos, $documentoAdmin)
    {
        $resultado = ['error' => '', 'id' => 0, 'multa' => 0];

        $idPrestamo = $this->texto($datos, 'id_prestamo');
        $fecha = $this->texto($datos, 'fecha_devolucion');
        $condicion = $this->texto($datos, 'condicion');
        $observaciones = $this->texto($datos, 'observaciones');

        // Hay que elegir un préstamo y debe estar vigente.
        if ($idPrestamo == '') {
            $resultado['error'] = 'Selecciona un préstamo.';
            return $resultado;
        }
        $prestamo = false;
        if (ctype_digit($idPrestamo) && strlen($idPrestamo) <= 9) {
            $stmt = $this->db->prepare(
                "SELECT p.id_prestamo, p.codigo, p.fecha_entrega_equipo, p.fecha_devolucion_programada
                 FROM prestamo p JOIN estado es ON p.id_estado = es.id_estado
                 WHERE p.id_prestamo = ? AND es.nombre_estado = 'Vigente' AND es.tipo_estado = 'PRESTAMO'"
            );
            $stmt->execute([$idPrestamo]);
            $prestamo = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        if (!$prestamo) {
            $resultado['error'] = 'El préstamo no está vigente.';
            return $resultado;
        }

        // La fecha debe ser real, no futura y no anterior a la entrega del equipo.
        if (!$this->fechaValida($fecha)) {
            $resultado['error'] = 'La fecha de devolución no es válida.';
            return $resultado;
        }
        if ($fecha > date('Y-m-d')) {
            $resultado['error'] = 'La fecha de devolución no puede ser futura.';
            return $resultado;
        }
        if ($fecha < substr($prestamo['fecha_entrega_equipo'], 0, 10)) {
            $resultado['error'] = 'La devolución no puede ser anterior a la entrega.';
            return $resultado;
        }

        // La condición del equipo debe ser una de las tres.
        if (!isset(self::CONDICIONES[$condicion])) {
            $resultado['error'] = 'Selecciona el estado del equipo.';
            return $resultado;
        }
        if (strlen($observaciones) > 1000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $observaciones)) {
            $resultado['error'] = 'Las observaciones son demasiado largas o tienen caracteres no válidos.';
            return $resultado;
        }

        $idCondicion = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = ? AND tipo_estado = 'DEVOLUCION'", $condicion);
        $idFinalizado = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = ? AND tipo_estado = 'PRESTAMO'", 'Finalizado');
        $idEquipo = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = ? AND tipo_estado = 'EQUIPO'", self::CONDICIONES[$condicion]);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO devolucion (fecha_devolucion, observaciones, id_estado, id_prestamo, id_usuario_admin)
                 VALUES (?, ?, ?, ?, ?)"
            );
            // Se guarda la fecha elegida con la hora actual.
            $fechaHora = $fecha . ' ' . date('H:i:s');
            $stmt->execute([$fechaHora, $observaciones == '' ? null : $observaciones,
                            $idCondicion, $prestamo['id_prestamo'], $documentoAdmin]);
            $resultado['id'] = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare("UPDATE prestamo SET id_estado = ? WHERE id_prestamo = ?");
            $stmt->execute([$idFinalizado, $prestamo['id_prestamo']]);

            $stmt = $this->db->prepare("UPDATE equipo_electronico SET id_estado = ? WHERE serial = ?");
            $stmt->execute([$idEquipo, $prestamo['codigo']]);

            // Si la devolución fue con retraso, la multa se genera en la misma transacción.
            $multa = new Multa($this->db);
            $idMulta = $multa->generar($resultado['id'], $prestamo['fecha_devolucion_programada'], $fechaHora);
            if ($idMulta > 0) {
                $resultado['multa'] = $multa->valor($idMulta);
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $resultado;
    }

    // ---------- Ayudas ----------

    // Lee un campo de un arreglo como texto sin espacios sobrantes ('' si no existe o no es texto).
    private function texto($arreglo, $campo)
    {
        if (!isset($arreglo[$campo]) || is_array($arreglo[$campo])) {
            return '';
        }
        return trim((string) $arreglo[$campo]);
    }

    // Dice si un texto es una fecha real con el formato AAAA-MM-DD.
    private function fechaValida($texto)
    {
        $fecha = DateTime::createFromFormat('Y-m-d', $texto);
        return $fecha && $fecha->format('Y-m-d') == $texto;
    }

    // Ejecuta una consulta con un valor y devuelve el id encontrado (0 si no hay).
    private function buscarId($sql, $valor)
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$valor]);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : 0;
    }
}
