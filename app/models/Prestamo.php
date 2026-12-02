<?php

class Prestamo
{
    private $db;

    // Recibe la conexión a la base de datos (PDO).
    public function __construct($db)
    {
        $this->db = $db;
    }

    // ---------- Consultas ----------

    // Todos los préstamos, los más recientes primero, con los nombres del equipo, el solicitante y el estado.
    public function listar()
    {
        $sql = "SELECT p.id_prestamo, p.fecha_prestamo_solicitud, p.fecha_entrega_equipo, p.fecha_devolucion_programada,
                       p.posicion_turno, p.fecha_cancelacion, p.codigo, p.id_usuario_aprendiz,
                       es.nombre_estado, u.nombre, u.apellido,
                       te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo,
                       (SELECT MAX(d.fecha_devolucion) FROM devolucion d WHERE d.id_prestamo = p.id_prestamo) AS fecha_devuelto
                FROM prestamo p
                JOIN estado es ON p.id_estado = es.id_estado
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                ORDER BY p.fecha_prestamo_solicitud DESC, p.id_prestamo DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un préstamo con todos sus datos, o false si no existe.
    public function obtener($id)
    {
        $sql = "SELECT p.id_prestamo, p.fecha_prestamo_solicitud, p.fecha_entrega_equipo, p.fecha_devolucion_programada,
                       p.posicion_turno, p.fecha_cancelacion, p.codigo, p.id_usuario_aprendiz,
                       es.nombre_estado, u.nombre, u.apellido, u.correo, u.telefono,
                       te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo, am.nombre_ambiente, ee.nombre_estado AS estado_equipo,
                       (SELECT MAX(d.fecha_devolucion) FROM devolucion d WHERE d.id_prestamo = p.id_prestamo) AS fecha_devuelto
                FROM prestamo p
                JOIN estado es ON p.id_estado = es.id_estado
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN ambien am ON e.id_ambien = am.id_ambien
                LEFT JOIN estado ee ON e.id_estado = ee.id_estado
                WHERE p.id_prestamo = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ---------- Entregas pendientes (notificaciones para los administradores) ----------

    // Cuántas solicitudes esperan que un administrador confirme la entrega del equipo.
    public function contarEntregasPendientes()
    {
        $sql = "SELECT COUNT(*) FROM prestamo p
                JOIN estado es ON p.id_estado = es.id_estado
                WHERE es.nombre_estado = 'En cola' AND p.fecha_entrega_equipo IS NULL";
        return (int) $this->db->query($sql)->fetchColumn();
    }

    // Las solicitudes con la entrega pendiente, de la más antigua a la más reciente.
    // Incluye el estado actual del equipo para saber si ya se puede entregar.
    public function listarEntregasPendientes()
    {
        $sql = "SELECT p.id_prestamo, p.fecha_prestamo_solicitud, p.fecha_devolucion_programada, p.posicion_turno,
                       p.codigo, p.id_usuario_aprendiz, u.nombre, u.apellido,
                       te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo, ee.nombre_estado AS estado_equipo
                FROM prestamo p
                JOIN estado es ON p.id_estado = es.id_estado
                JOIN usuario u ON p.id_usuario_aprendiz = u.documento
                JOIN equipo_electronico e ON p.codigo = e.serial
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN estado ee ON e.id_estado = ee.id_estado
                WHERE es.nombre_estado = 'En cola' AND p.fecha_entrega_equipo IS NULL
                ORDER BY p.fecha_prestamo_solicitud ASC, p.id_prestamo ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Los equipos que se pueden pedir: solo los que están 'Disponible'.
    public function listarEquiposDisponibles()
    {
        $sql = "SELECT e.serial, te.nombre_tipo, ma.nombre_marca, mo.nombre_modelo, am.nombre_ambiente
                FROM equipo_electronico e
                JOIN estado es ON e.id_estado = es.id_estado
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN ambien am ON e.id_ambien = am.id_ambien
                WHERE es.nombre_estado = 'Disponible' AND es.tipo_estado = 'EQUIPO'
                ORDER BY e.serial ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------- Cambios ----------

    // Registra una solicitud de préstamo en estado 'En cola'.
    // Devuelve ['error' => motivo o '', 'id' => número del préstamo, 'posicion' => lugar en el turno].
    public function crear($datos)
    {
        $resultado = ['error' => '', 'id' => 0, 'posicion' => 0];

        $documento = $this->texto($datos, 'documento');
        $codigo = $this->texto($datos, 'codigo');
        $devolucion = $this->texto($datos, 'fecha_devolucion');

        // El solicitante debe ser un usuario activo.
        $activo = "SELECT COUNT(*) FROM usuario u JOIN estado es ON u.id_estado = es.id_estado
                   WHERE u.documento = ? AND es.nombre_estado = 'Activo'";
        if ($documento == '' || !ctype_digit($documento) || strlen($documento) > 10 || !$this->existe($activo, $documento)) {
            $resultado['error'] = 'El documento no corresponde a un usuario activo.';
            return $resultado;
        }

        // Un usuario con una multa pendiente no puede solicitar otro préstamo.
        $multaPendiente = "SELECT COUNT(*) FROM multa m
                            JOIN estado es ON m.id_estado = es.id_estado
                            JOIN devolucion d ON m.id_devolucion = d.id_devolucion
                            JOIN prestamo p ON d.id_prestamo = p.id_prestamo
                            WHERE p.id_usuario_aprendiz = ? AND es.nombre_estado = 'Pendiente' AND es.tipo_estado = 'MULTA'";
        if ($this->existe($multaPendiente, $documento)) {
            $resultado['error'] = 'No puedes solicitar un préstamo porque tienes una multa pendiente de pago.';
            return $resultado;
        }

        // Hay que elegir un equipo (no se asigna ninguno por defecto).
        if ($codigo == '') {
            $resultado['error'] = 'Selecciona un equipo.';
            return $resultado;
        }

        // El equipo debe existir y estar disponible.
        $disponible = "SELECT COUNT(*) FROM equipo_electronico e JOIN estado es ON e.id_estado = es.id_estado
                       WHERE e.serial = ? AND es.nombre_estado = 'Disponible' AND es.tipo_estado = 'EQUIPO'";
        if ($codigo == '' || strlen($codigo) > 50 || !$this->existe($disponible, $codigo)) {
            $resultado['error'] = 'El equipo no está disponible.';
            return $resultado;
        }

        // La devolución es obligatoria, debe ser una fecha real y posterior a hoy.
        // La fecha de entrega no se pide: la llena el administrador cuando confirma la entrega.
        if (!$this->fechaValida($devolucion)) {
            $resultado['error'] = 'La fecha de devolución es obligatoria.';
            return $resultado;
        }
        if ($devolucion <= date('Y-m-d')) {
            $resultado['error'] = 'La devolución debe ser posterior a hoy.';
            return $resultado;
        }

        // Lugar en el turno: uno más que las solicitudes que ya esperan ese mismo equipo.
        $idEnCola = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'En cola' AND tipo_estado = 'PRESTAMO'", '');
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM prestamo WHERE codigo = ? AND id_estado = ?");
        $stmt->execute([$codigo, $idEnCola]);
        $posicion = (int) $stmt->fetchColumn() + 1;

        // fecha_entrega_equipo queda vacía (NULL) hasta que un administrador confirme la entrega.
        $stmt = $this->db->prepare(
            "INSERT INTO prestamo (fecha_prestamo_solicitud, fecha_entrega_equipo, fecha_devolucion_programada,
                                   posicion_turno, id_usuario_aprendiz, id_estado, codigo)
             VALUES (?, NULL, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([date('Y-m-d H:i:s'), $devolucion . ' 23:59:59', $posicion, $documento, $idEnCola, $codigo]);

        $resultado['id'] = (int) $this->db->lastInsertId();
        $resultado['posicion'] = $posicion;
        return $resultado;
    }

    // Cancela una solicitud que sigue 'En cola'. Devuelve '' si salió bien, o el motivo del error.
    public function cancelar($id)
    {
        $prestamo = $this->obtener($id);
        if (!$prestamo) {
            return 'El préstamo no existe.';
        }
        if ($prestamo['nombre_estado'] != 'En cola') {
            return 'Solo se pueden cancelar las solicitudes que están en cola.';
        }

        $idCancelado = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'Cancelado' AND tipo_estado = 'PRESTAMO'", '');
        $stmt = $this->db->prepare("UPDATE prestamo SET id_estado = ?, fecha_cancelacion = ?, posicion_turno = NULL WHERE id_prestamo = ?");
        $stmt->execute([$idCancelado, date('Y-m-d H:i:s'), $id]);

        $this->avanzarTurno($prestamo['codigo'], $prestamo['posicion_turno']);
        return '';
    }

    // Un administrador confirma que entregó el equipo. Aquí se llena la fecha de entrega.
    // La solicitud pasa a 'Vigente' y el equipo a 'Prestado'.
    // Devuelve '' si salió bien, o el motivo del error.
    public function confirmarEntrega($id)
    {
        $prestamo = $this->obtener($id);
        if (!$prestamo) {
            return 'El préstamo no existe.';
        }
        if ($prestamo['nombre_estado'] != 'En cola' || $prestamo['fecha_entrega_equipo'] != '') {
            return 'Esta solicitud no tiene una entrega pendiente.';
        }
        if ($prestamo['estado_equipo'] != 'Disponible') {
            return 'El equipo no está disponible: ' . $prestamo['estado_equipo'] . '.';
        }
        if ($prestamo['posicion_turno'] != 1) {
            return 'Esta solicitud todavía no es la primera en el turno.';
        }

        $idVigente = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'Vigente' AND tipo_estado = 'PRESTAMO'", '');
        $idPrestado = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'Prestado' AND tipo_estado = 'EQUIPO'", '');

        // Los dos cambios van juntos: o se hacen los dos o no se hace ninguno.
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE prestamo SET fecha_entrega_equipo = ?, id_estado = ?, posicion_turno = NULL WHERE id_prestamo = ?"
            );
            $stmt->execute([date('Y-m-d H:i:s'), $idVigente, $id]);

            $stmt = $this->db->prepare("UPDATE equipo_electronico SET id_estado = ? WHERE serial = ?");
            $stmt->execute([$idPrestado, $prestamo['codigo']]);

            $this->avanzarTurno($prestamo['codigo'], $prestamo['posicion_turno']);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return '';
    }


    // Cuando una solicitud sale de la cola (se cancela o se entrega), las que esperaban
    // detrás del mismo equipo avanzan un lugar en el turno.
    private function avanzarTurno($codigo, $posicion)
    {
        $idEnCola = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = 'En cola' AND tipo_estado = 'PRESTAMO'", '');
        $stmt = $this->db->prepare(
            "UPDATE prestamo SET posicion_turno = posicion_turno - 1
             WHERE codigo = ? AND id_estado = ? AND posicion_turno > ?"
        );
        $stmt->execute([$codigo, $idEnCola, $posicion]);
    }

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

    // Ejecuta una consulta con un valor y dice si encontró al menos un registro.
    private function existe($sql, $valor)
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$valor]);
        return $stmt->fetchColumn() > 0;
    }

    // Ejecuta una consulta y devuelve el id encontrado (0 si no hay). Si no usa valor, se pasa ''.
    private function buscarId($sql, $valor)
    {
        $stmt = $this->db->prepare($sql);
        if ($valor == '') {
            $stmt->execute();
        } else {
            $stmt->execute([$valor]);
        }
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : 0;
    }
}
