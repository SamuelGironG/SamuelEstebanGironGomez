<?php

class Equipo
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function listar(): array
    {
        $sql = "SELECT e.serial, am.nombre_ambiente,
                       ma.nombre_marca, mo.nombre_modelo,
                       te.nombre_tipo, es.nombre_estado
                FROM equipo_electronico e
                LEFT JOIN ambien am ON e.id_ambien = am.id_ambien
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN estado es ON e.id_estado = es.id_estado
                ORDER BY e.serial ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function codigosExistentes(): array
    {
        return $this->db->query("SELECT serial FROM equipo_electronico")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function listarTipos(): array
    {
        return $this->db->query("SELECT id_tipo, nombre_tipo FROM tipo_equipo ORDER BY nombre_tipo")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarMarcas(): array
    {
        return $this->db->query("SELECT id_marca, nombre_marca FROM marca ORDER BY nombre_marca")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Inserta las filas válidas del archivo en una sola transacción.
     * Las filas que no pasan la validación se omiten y se devuelven con su motivo.
     *
     * @return array{creados:int, omitidos:array<int, array{codigo:string, motivo:string}>}
     */
    public function crearMasivo(array $filas): array
    {
        $estadosValidos = array_map('intval', array_column($this->listarEstados(), 'id_estado'));
        $ambientesValidos = array_map('intval', array_column($this->listarAmbientes(), 'id_ambien'));
        $codigos = array_map([$this, 'clave'], $this->codigosExistentes());

        $creados = 0;
        $omitidos = [];
        // Catálogos: nombre (sin mayúsculas) => id. El archivo solo puede usar tipos y marcas ya registrados.
        $tipos = array_column($this->listarTipos(), "id_tipo", "nombre_tipo");
        $marcas = array_column($this->listarMarcas(), "id_marca", "nombre_marca");
        $tipos = array_combine(array_map([$this, "clave"], array_keys($tipos)), $tipos);
        $marcas = array_combine(array_map([$this, "clave"], array_keys($marcas)), $marcas);

        $insert = $this->db->prepare(
            "INSERT INTO equipo_electronico (serial, id_marca, id_tipo, id_estado, id_ambien)
             VALUES (?, ?, ?, ?, ?)"
        );

        $this->db->beginTransaction();
        try {
            foreach ($filas as $f) {
                // 1) Formato y largo de cada dato, según las columnas de la BD.
                $d = $this->limpiarFila($f);
                $motivo = $d['error'];

                // 2) Reglas que dependen de lo que ya existe en la BD (o en el mismo archivo).
                if ($motivo === '') {
                    if (in_array($this->clave($d['codigo']), $codigos, true)) {
                        $motivo = 'Código ya existe';
                    } elseif (!isset($tipos[$this->clave($d['tipo'])])) {
                        $motivo = 'Tipo no existe';
                    } elseif (!isset($marcas[$this->clave($d['marca'])])) {
                        $motivo = 'Marca no existe';
                    } elseif (!in_array($d['id_estado'], $estadosValidos, true)) {
                        $motivo = 'Estado no existe';
                    } elseif ($d['id_ambien'] !== null && !in_array($d['id_ambien'], $ambientesValidos, true)) {
                        $motivo = 'Ambiente no existe';
                    }
                }

                if ($motivo !== '') {
                    $omitidos[] = ['codigo' => $d['codigo'], 'motivo' => $motivo];
                    continue;
                }

                $idMarca = $marcas[$this->clave($d['marca'])];
                $idTipo = $tipos[$this->clave($d['tipo'])];

                try {
                    $insert->execute([$d['codigo'], $idMarca, $idTipo, $d['id_estado'], $d['id_ambien']]);
                } catch (PDOException $e) {
                    // 23000 = violación de clave única (la BD compara sin tildes ni mayúsculas).
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $omitidos[] = ['codigo' => $d['codigo'], 'motivo' => 'Código ya existe'];
                    continue;
                }

                $codigos[] = $this->clave($d['codigo']);
                $creados++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['creados' => $creados, 'omitidos' => $omitidos];
    }

    /** Clave para comparar textos: sin espacios sobrantes y sin distinguir mayúsculas. */
    private function clave(string $texto): string
    {
        return mb_strtolower(trim($texto), 'UTF-8');
    }

    /**
     * Valida una fila contra el esquema de la BD y la devuelve limpia.
     * El código del archivo se guarda en la columna serial. Límites: codigo (serial) VARCHAR(50);
     * tipo y marca se limitan a 50. id_estado e id_ambien deben ser enteros positivos.
     *
     * @return array{codigo:string, tipo:string, marca:string,id_estado:int, id_ambien:?int, error:string}
     */
    private function limpiarFila($f): array
    {
        $d = ['codigo' => '', 'tipo' => '', 'marca' => '',
              'id_estado' => 0, 'id_ambien' => null, 'error' => ''];

        if (!is_array($f)) {
            $d['error'] = 'Fila con formato inválido';
            return $d;
        }

        // Cada campo debe ser texto o número simple (nunca arreglos u objetos).
        foreach (['codigo', 'tipo', 'marca', 'id_estado', 'id_ambien'] as $campo) {
            if (isset($f[$campo]) && !is_scalar($f[$campo])) {
                $d['error'] = 'Fila con formato inválido';
                return $d;
            }
        }

        $limites = ['codigo' => 50, 'tipo' => 50, 'marca' => 50];
        foreach ($limites as $campo => $max) {
            $d[$campo] = trim((string) ($f[$campo] ?? ''));
            if ($d[$campo] === '') {
                $d['error'] = 'Faltan datos obligatorios';
                return $d;
            }
            // Sin caracteres de control y sin UTF-8 inválido (la BD es utf8mb4).
            if (!mb_check_encoding($d[$campo], 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $d[$campo])) {
                $d['error'] = 'Caracteres no válidos';
                return $d;
            }
            if (mb_strlen($d[$campo], 'UTF-8') > $max) {
                $d['error'] = 'Algún dato supera el largo permitido';
                return $d;
            }
        }

        $estado = trim((string) ($f['id_estado'] ?? ''));
        if ($estado === '' || !ctype_digit($estado) || strlen($estado) > 9) {
            $d['error'] = 'Estado no existe';
            return $d;
        }
        $d['id_estado'] = (int) $estado;

        $ambien = trim((string) ($f['id_ambien'] ?? ''));
        if ($ambien !== '') {
            if (!ctype_digit($ambien) || strlen($ambien) > 9) {
                $d['error'] = 'Ambiente no existe';
                return $d;
            }
            $d['id_ambien'] = (int) $ambien;
        }

        return $d;
    }

    public function listarAmbientes(): array
    {
        return $this->db->query("SELECT id_ambien, nombre_ambiente FROM ambien ORDER BY nombre_ambiente")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarEstados(): array
    {
        return $this->db->query("SELECT id_estado, nombre_estado FROM estado WHERE tipo_estado = 'EQUIPO' ORDER BY id_estado")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarPorEstado(): array
    {
        $totales = [
            'total' => 0,
            'disponible' => 0,
            'prestado' => 0,
            'mantenimiento' => 0,
        ];

        $sql = "SELECT es.nombre_estado
                FROM equipo_electronico e
                LEFT JOIN estado es ON e.id_estado = es.id_estado";
        $stmt = $this->db->query($sql);
        $equipos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($equipos as $equipo) {
            $totales['total']++;
            $estado = strtolower(trim((string) ($equipo['nombre_estado'] ?? '')));

            if ($estado === 'disponible') {
                $totales['disponible']++;
            } elseif ($estado === 'prestado') {
                $totales['prestado']++;
            } elseif ($estado === 'mantenimiento') {
                $totales['mantenimiento']++;
            }
        }

        return $totales;
    }
}
