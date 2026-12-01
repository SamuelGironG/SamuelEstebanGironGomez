<?php

class Equipo
{
    private $db;

    // Recibe la conexión a la base de datos (PDO).
    public function __construct($db)
    {
        $this->db = $db;
    }

    // ---------- Consultas ----------

    // Todos los equipos con el nombre de su tipo, marca, ambiente y estado.
    public function listar()
    {
        $sql = "SELECT e.serial, am.nombre_ambiente, ma.nombre_marca, mo.nombre_modelo,
                       te.nombre_tipo, es.nombre_estado
                FROM equipo_electronico e
                LEFT JOIN ambien am ON e.id_ambien = am.id_ambien
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN estado es ON e.id_estado = es.id_estado
                ORDER BY e.serial ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Totales para las tarjetas del listado.
    public function contarPorEstado()
    {
        $totales = ['total' => 0, 'disponible' => 0, 'prestado' => 0, 'mantenimiento' => 0];

        $sql = "SELECT es.nombre_estado
                FROM equipo_electronico e
                LEFT JOIN estado es ON e.id_estado = es.id_estado";
        $equipos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($equipos as $equipo) {
            $totales['total']++;
            $estado = strtolower(trim($equipo['nombre_estado']));
            if (isset($totales[$estado])) {
                $totales[$estado]++;
            }
        }
        return $totales;
    }

    // Los códigos de los equipos son sus seriales.
    public function codigosExistentes()
    {
        return $this->db->query("SELECT serial FROM equipo_electronico")->fetchAll(PDO::FETCH_COLUMN);
    }

    // Tipos de equipo, para los botones de filtro, los formularios y la validación del archivo.
    public function listarTipos()
    {
        return $this->db->query("SELECT id_tipo, nombre_tipo FROM tipo_equipo ORDER BY nombre_tipo")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Marcas, para los formularios y la validación del archivo.
    public function listarMarcas()
    {
        return $this->db->query("SELECT id_marca, nombre_marca FROM marca ORDER BY nombre_marca")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ambientes, para los formularios y la validación del archivo.
    public function listarAmbientes()
    {
        return $this->db->query("SELECT id_ambien, nombre_ambiente FROM ambien ORDER BY nombre_ambiente")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Solo los estados de tipo EQUIPO.
    public function listarEstados()
    {
        return $this->db->query("SELECT id_estado, nombre_estado FROM estado WHERE tipo_estado = 'EQUIPO' ORDER BY id_estado")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Datos de un equipo o false si no existe.
    public function obtener($serial)
    {
        $stmt = $this->db->prepare(
            "SELECT e.serial, e.id_tipo, e.id_marca, e.id_ambien, e.id_estado, es.nombre_estado
             FROM equipo_electronico e
             LEFT JOIN estado es ON e.id_estado = es.id_estado
             WHERE e.serial = ?"
        );
        $stmt->execute([$serial]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ---------- Carga masiva ----------

    // Registra las filas del archivo. Las filas con errores se omiten y se devuelven con su motivo.
    // Todo va en una transacción: si algo falla de forma inesperada, no se guarda nada.
    public function crearMasivo($filas)
    {
        $creados = 0;
        $omitidos = [];

        $this->db->beginTransaction();
        try {
            foreach ($filas as $fila) {
                // Cada fila se valida; las que tienen error se omiten y se informan con su motivo.
                $d = $this->validarFila($fila);

                if ($d['error'] != '') {
                    $omitidos[] = ['codigo' => $d['codigo'], 'motivo' => $d['error']];
                    continue;
                }

                $stmt = $this->db->prepare(
                    "INSERT INTO equipo_electronico (serial, id_marca, id_tipo, id_estado, id_ambien) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$d['codigo'], $d['id_marca'], $d['id_tipo'], $d['id_estado'], $d['id_ambien']]);
                $creados++;
            }
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['creados' => $creados, 'omitidos' => $omitidos];
    }

    // Revisa una fila del archivo contra la base de datos.
    // Devuelve los datos listos para insertar; si algo está mal, 'error' trae el motivo.
    private function validarFila($fila)
    {
        $d = ['codigo' => '', 'id_tipo' => 0, 'id_marca' => 0, 'id_estado' => 0, 'id_ambien' => null, 'error' => ''];

        if (!is_array($fila)) {
            $d['error'] = 'Fila con formato inválido';
            return $d;
        }

        // El código se guarda con la primera letra en mayúscula y el resto en minúsculas.
        $d['codigo'] = $this->capitalizar($this->texto($fila, 'codigo'));
        $tipo = $this->texto($fila, 'tipo');
        $marca = $this->texto($fila, 'marca');

        // Datos obligatorios, de máximo 50 caracteres (el código se guarda en serial VARCHAR(50)).
        if ($d['codigo'] == '' || $tipo == '' || $marca == '') {
            $d['error'] = 'Faltan datos obligatorios';
        } elseif (strlen($d['codigo']) > 50 || strlen($tipo) > 50 || strlen($marca) > 50) {
            $d['error'] = 'Algún dato supera el largo permitido';
        } elseif (preg_match('/[\x00-\x1F]/', $d['codigo'] . $tipo . $marca)) {
            $d['error'] = 'Caracteres no válidos';
        } elseif ($this->existe("SELECT COUNT(*) FROM equipo_electronico WHERE serial = ?", $d['codigo'])) {
            $d['error'] = 'Código ya existe';
        }

        // El tipo y la marca deben existir (se buscan por nombre).
        if ($d['error'] == '') {
            $d['id_tipo'] = $this->buscarId("SELECT id_tipo FROM tipo_equipo WHERE nombre_tipo = ?", $tipo);
            $d['id_marca'] = $this->buscarId("SELECT id_marca FROM marca WHERE nombre_marca = ?", $marca);
            if ($d['id_tipo'] == 0) {
                $d['error'] = 'Tipo no existe';
            } elseif ($d['id_marca'] == 0) {
                $d['error'] = 'Marca no existe';
            }
        }

        // El estado debe ser de tipo EQUIPO; el ambiente es opcional pero, si viene, debe existir.
        if ($d['error'] == '') {
            $d['id_estado'] = $this->entero($this->texto($fila, 'id_estado'));
            $idAmbien = $this->texto($fila, 'id_ambien');

            if (!$this->existe("SELECT COUNT(*) FROM estado WHERE id_estado = ? AND tipo_estado = 'EQUIPO'", $d['id_estado'])) {
                $d['error'] = 'Estado no existe';
            } elseif ($idAmbien != '') {
                $d['id_ambien'] = $this->entero($idAmbien);
                if (!$this->existe("SELECT COUNT(*) FROM ambien WHERE id_ambien = ?", $d['id_ambien'])) {
                    $d['error'] = 'Ambiente no existe';
                }
            }
        }

        return $d;
    }

    // ---------- Edición ----------

    // Cambia tipo, marca, ambiente y estado (el serial no se cambia).
    // Devuelve '' si salió bien, o el motivo del error.
    public function actualizar($serial, $datos)
    {
        // Datos que llegan del formulario de edición (el ambiente es opcional).
        $idTipo = $this->entero($this->texto($datos, 'id_tipo'));
        $idMarca = $this->entero($this->texto($datos, 'id_marca'));
        $idEstado = $this->entero($this->texto($datos, 'id_estado'));
        $idAmbien = null;
        if ($this->texto($datos, 'id_ambien') != '') {
            $idAmbien = $this->entero($this->texto($datos, 'id_ambien'));
        }

        // Validaciones: el equipo debe existir y el tipo, la marca, el estado y el ambiente deben existir en la base de datos.
        if (!$this->obtener($serial)) {
            return 'El equipo no existe.';
        }
        if (!$this->existe("SELECT COUNT(*) FROM tipo_equipo WHERE id_tipo = ?", $idTipo)) {
            return 'Selecciona un tipo válido.';
        }
        if (!$this->existe("SELECT COUNT(*) FROM marca WHERE id_marca = ?", $idMarca)) {
            return 'Selecciona una marca válida.';
        }
        if (!$this->existe("SELECT COUNT(*) FROM estado WHERE id_estado = ? AND tipo_estado = 'EQUIPO'", $idEstado)) {
            return 'Selecciona un estado válido.';
        }
        if ($idAmbien !== null && !$this->existe("SELECT COUNT(*) FROM ambien WHERE id_ambien = ?", $idAmbien)) {
            return 'Selecciona un ambiente válido.';
        }

        $stmt = $this->db->prepare(
            "UPDATE equipo_electronico SET id_tipo = ?, id_marca = ?, id_estado = ?, id_ambien = ? WHERE serial = ?"
        );
        $stmt->execute([$idTipo, $idMarca, $idEstado, $idAmbien, $serial]);
        return '';
    }

    // Pasa el equipo a 'Inactivo' o 'Disponible'. Un equipo prestado no se puede inactivar.
    // Devuelve '' si salió bien, o el motivo del error.
    public function cambiarEstado($serial, $nombreEstado)
    {
        $equipo = $this->obtener($serial);
        if (!$equipo) {
            return 'El equipo no existe.';
        }

        $idEstado = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = ? AND tipo_estado = 'EQUIPO'", $nombreEstado);
        if ($idEstado == 0) {
            return 'No existe el estado ' . $nombreEstado . '.';
        }

        if ($nombreEstado == 'Inactivo' && strtolower($equipo['nombre_estado']) == 'prestado') {
            return 'No se puede inactivar un equipo que está prestado.';
        }

        $stmt = $this->db->prepare("UPDATE equipo_electronico SET id_estado = ? WHERE serial = ?");
        $stmt->execute([$idEstado, $serial]);
        return '';
    }

    // ---------- Ayudas ----------

    // Primera letra en mayúscula y las demás en minúsculas. Ejemplo: "eQ-0011" => "Eq-0011"
    private function capitalizar($texto)
    {
        return mb_strtoupper(mb_substr($texto, 0, 1)) . mb_strtolower(mb_substr($texto, 1));
    }

    // Lee un campo de un arreglo como texto sin espacios sobrantes ('' si no existe o no es texto).
    private function texto($arreglo, $campo)
    {
        if (!isset($arreglo[$campo]) || is_array($arreglo[$campo])) {
            return '';
        }
        return trim((string) $arreglo[$campo]);
    }

    // Convierte a número entero positivo; devuelve 0 si no son solo dígitos.
    private function entero($texto)
    {
        if ($texto == '' || !ctype_digit($texto) || strlen($texto) > 9) {
            return 0;
        }
        return (int) $texto;
    }

    // Ejecuta una consulta con un valor y dice si encontró al menos un registro.
    private function existe($sql, $valor)
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$valor]);
        return $stmt->fetchColumn() > 0;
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
