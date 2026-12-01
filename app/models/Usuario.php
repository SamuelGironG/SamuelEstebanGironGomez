<?php

class Usuario
{
    private $db;

    // Recibe la conexión a la base de datos (PDO).
    public function __construct($db)
    {
        $this->db = $db;
    }

    // ---------- Inicio de sesión ----------

    // Busca un usuario por su correo (con el nombre de su rol) o devuelve null.
    public function buscarPorCorreo($correo)
    {
        $sql = "SELECT u.documento, u.nombre, u.apellido, u.correo, u.contrasena, u.id_rol, u.id_estado, r.nombre_rol
                FROM usuario u
                LEFT JOIN rol r ON u.id_rol = r.id_rol
                WHERE u.correo = :correo
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':correo' => $correo]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        return $usuario ? $usuario : null;
    }

    // ---------- Consultas ----------

    // Todos los usuarios con el nombre de su rol y de su estado.
    public function listar()
    {
        $sql = "SELECT u.documento, u.nombre, u.apellido, u.correo, u.telefono, u.id_ficha,
                       r.nombre_rol, es.nombre_estado
                FROM usuario u
                LEFT JOIN rol r ON u.id_rol = r.id_rol
                LEFT JOIN estado es ON u.id_estado = es.id_estado
                ORDER BY u.nombre ASC, u.apellido ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Totales para las tarjetas del listado: total, aprendices, técnicos y administradores.
    public function contarPorRol()
    {
        $totales = ['total' => 0, 'aprendiz' => 0, 'tecnico' => 0, 'administrador' => 0];

        $sql = "SELECT r.nombre_rol, COUNT(*) AS n
                FROM usuario u
                LEFT JOIN rol r ON u.id_rol = r.id_rol
                GROUP BY r.nombre_rol";
        $filas = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($filas as $fila) {
            $totales['total'] += $fila['n'];
            $rol = strtolower($fila['nombre_rol']);
            if ($rol == 'aprendiz') {
                $totales['aprendiz'] += $fila['n'];
            } elseif ($rol == 'técnico') {
                $totales['tecnico'] += $fila['n'];
            } elseif ($rol == 'administrador') {
                $totales['administrador'] += $fila['n'];
            }
        }
        return $totales;
    }

    // Roles, para los botones de filtro, los formularios y la validación del archivo.
    public function listarRoles()
    {
        return $this->db->query("SELECT id_rol, nombre_rol FROM rol ORDER BY id_rol")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Solo los estados de tipo USUARIO (Activo, Inactivo).
    public function listarEstados()
    {
        return $this->db->query("SELECT id_estado, nombre_estado FROM estado WHERE tipo_estado = 'USUARIO' ORDER BY id_estado")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fichas (número y nombre de la formación), para los desplegables y la validación.
    public function listarFichas()
    {
        return $this->db->query("SELECT id_ficha, nom_forma FROM ficha ORDER BY id_ficha")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Documentos ya registrados, para detectar repetidos en el archivo.
    public function documentosExistentes()
    {
        return $this->db->query("SELECT documento FROM usuario")->fetchAll(PDO::FETCH_COLUMN);
    }

    // Correos ya registrados, para detectar repetidos en el archivo.
    public function correosExistentes()
    {
        return $this->db->query("SELECT correo FROM usuario")->fetchAll(PDO::FETCH_COLUMN);
    }

    // Datos de un usuario o false si no existe.
    public function obtener($documento)
    {
        $sql = "SELECT u.documento, u.nombre, u.apellido, u.correo, u.telefono, u.id_estado, u.id_ficha, u.id_rol
                FROM usuario u
                WHERE u.documento = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$documento]);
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
                $d = $this->validarFila($fila);

                if ($d['error'] != '') {
                    $omitidos[] = ['documento' => $d['documento_texto'], 'motivo' => $d['error']];
                    continue;
                }

                // La contraseña se guarda siempre cifrada.
                $clave = password_hash($d['contrasena'], PASSWORD_DEFAULT);

                $stmt = $this->db->prepare(
                    "INSERT INTO usuario (documento, nombre, apellido, correo, contrasena, telefono, id_estado, id_ficha, id_rol)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$d['documento'], $d['nombre'], $d['apellido'], $d['correo'], $clave,
                                $d['telefono'], $d['id_estado'], $d['id_ficha'], $d['id_rol']]);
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
        $d = ['documento' => 0, 'documento_texto' => '', 'nombre' => '', 'apellido' => '', 'correo' => '',
              'telefono' => null, 'contrasena' => '', 'id_estado' => 0, 'id_ficha' => null, 'id_rol' => 0,
              'error' => ''];

        if (!is_array($fila)) {
            $d['error'] = 'Fila con formato inválido';
            return $d;
        }

        // Se leen los datos de la fila como texto limpio (un arreglo u objeto cuenta como vacío).
        $d['documento_texto'] = $this->texto($fila, 'documento');
        // Nombre y apellido: primera letra en mayúscula y el resto en minúsculas. El correo va todo en minúsculas.
        $d['nombre'] = $this->capitalizar($this->texto($fila, 'nombre'));
        $d['apellido'] = $this->capitalizar($this->texto($fila, 'apellido'));
        $d['correo'] = mb_strtolower($this->texto($fila, 'correo'));
        $d['contrasena'] = isset($fila['contrasena']) && !is_array($fila['contrasena']) ? (string) $fila['contrasena'] : '';
        $telefono = $this->texto($fila, 'telefono');
        $ficha = $this->texto($fila, 'id_ficha');
        $rol = $this->texto($fila, 'rol');

        // 1) Formato de cada dato.
        if ($d['nombre'] == '' || $d['apellido'] == '' || $d['correo'] == '' || $rol == '') {
            $d['error'] = 'Faltan datos obligatorios';
        } elseif (strlen($d['nombre']) > 60 || strlen($d['apellido']) > 60 || strlen($d['correo']) > 255 || strlen($rol) > 50) {
            $d['error'] = 'Algún dato supera el largo permitido';
        } elseif (preg_match('/[\x00-\x1F]/', $d['nombre'] . $d['apellido'] . $d['correo'] . $rol)) {
            $d['error'] = 'Caracteres no válidos';
        } elseif ($this->entero($d['documento_texto']) == 0 || (int) $d['documento_texto'] > 2147483647) {
            $d['error'] = 'Documento no válido';
        } elseif (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            $d['error'] = 'Correo no válido';
        } elseif ($telefono != '' && (!ctype_digit($telefono) || strlen($telefono) > 10 || (int) $telefono > 4294967295)) {
            $d['error'] = 'Teléfono no válido';
        } elseif (!$this->contrasenaSegura($d['contrasena'])) {
            $d['error'] = 'Contraseña insegura: mínimo 8 caracteres con mayúscula, minúscula, número y carácter especial';
        }
        if ($d['error'] != '') {
            return $d;
        }

        // El formato está bien: se convierten los números y luego se revisa contra la base de datos.
        $d['documento'] = (int) $d['documento_texto'];
        if ($telefono != '') {
            $d['telefono'] = (int) $telefono;
        }
        $d['id_estado'] = $this->entero($this->texto($fila, 'id_estado'));
        if ($ficha != '') {
            $d['id_ficha'] = $this->entero($ficha);
        }

        // 2) Reglas que dependen de lo que ya existe en la base de datos.
        $d['id_rol'] = $this->buscarId("SELECT id_rol FROM rol WHERE nombre_rol = ?", $rol);

        if ($this->existe("SELECT COUNT(*) FROM usuario WHERE documento = ?", $d['documento'])) {
            $d['error'] = 'Documento ya existe';
        } elseif ($this->existe("SELECT COUNT(*) FROM usuario WHERE correo = ?", $d['correo'])) {
            $d['error'] = 'Correo ya existe';
        } elseif ($d['id_rol'] == 0) {
            $d['error'] = 'Rol no existe';
        } elseif (!$this->existe("SELECT COUNT(*) FROM estado WHERE id_estado = ? AND tipo_estado = 'USUARIO'", $d['id_estado'])) {
            $d['error'] = 'Estado no existe';
        } elseif ($d['id_ficha'] !== null && !$this->existe("SELECT COUNT(*) FROM ficha WHERE id_ficha = ?", $d['id_ficha'])) {
            $d['error'] = 'Ficha no existe';
        }

        return $d;
    }

    // ---------- Edición ----------

    // Cambia los datos de un usuario (el documento no cambia). La contraseña solo se cambia si viene llena.
    // Devuelve '' si salió bien, o el motivo del error.
    public function actualizar($documento, $datos)
    {
        // Datos que llegan del formulario de edición.
        $nombre = $this->texto($datos, 'nombre');
        $apellido = $this->texto($datos, 'apellido');
        $correo = $this->texto($datos, 'correo');
        $telefono = $this->texto($datos, 'telefono');
        $clave = isset($datos['contrasena']) && !is_array($datos['contrasena']) ? (string) $datos['contrasena'] : '';
        $idEstado = $this->entero($this->texto($datos, 'id_estado'));
        $idRol = $this->entero($this->texto($datos, 'id_rol'));
        $idFicha = null;
        if ($this->texto($datos, 'id_ficha') != '') {
            $idFicha = $this->entero($this->texto($datos, 'id_ficha'));
        }

        // Validaciones: el usuario debe existir y cada dato tener formato válido; se devuelve el primer error que aparezca.
        if (!$this->obtener($documento)) {
            return 'El usuario no existe.';
        }
        if ($nombre == '' || $apellido == '' || strlen($nombre) > 60 || strlen($apellido) > 60) {
            return 'Nombre y apellido son obligatorios (máximo 60 caracteres).';
        }
        if (preg_match('/[\x00-\x1F]/', $nombre . $apellido . $correo)) {
            return 'Hay caracteres no válidos.';
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 255) {
            return 'El correo no es válido.';
        }
        if ($telefono != '' && (!ctype_digit($telefono) || strlen($telefono) > 10 || (int) $telefono > 4294967295)) {
            return 'El teléfono no es válido.';
        }
        if ($clave != '' && !$this->contrasenaSegura($clave)) {
            return 'La contraseña debe tener mínimo 8 caracteres, con mayúscula, minúscula, número y carácter especial.';
        }
        if (!$this->existe("SELECT COUNT(*) FROM estado WHERE id_estado = ? AND tipo_estado = 'USUARIO'", $idEstado)) {
            return 'Selecciona un estado válido.';
        }
        if (!$this->existe("SELECT COUNT(*) FROM rol WHERE id_rol = ?", $idRol)) {
            return 'Selecciona un rol válido.';
        }
        if ($idFicha !== null && !$this->existe("SELECT COUNT(*) FROM ficha WHERE id_ficha = ?", $idFicha)) {
            return 'La ficha no existe.';
        }

        // El correo no puede ser de otro usuario.
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuario WHERE correo = ? AND documento <> ?");
        $stmt->execute([$correo, $documento]);
        if ($stmt->fetchColumn() > 0) {
            return 'Ese correo ya lo usa otro usuario.';
        }

        // El teléfono vacío se guarda como NULL.
        $telefonoNumero = null;
        if ($telefono != '') {
            $telefonoNumero = (int) $telefono;
        }

        // Solo se cambia la contraseña (cifrada) si se escribió una nueva.
        if ($clave != '') {
            $stmt = $this->db->prepare(
                "UPDATE usuario SET nombre = ?, apellido = ?, correo = ?, telefono = ?, id_estado = ?, id_ficha = ?, id_rol = ?, contrasena = ?
                 WHERE documento = ?"
            );
            $stmt->execute([$nombre, $apellido, $correo, $telefonoNumero, $idEstado, $idFicha, $idRol,
                            password_hash($clave, PASSWORD_DEFAULT), $documento]);
        } else {
            $stmt = $this->db->prepare(
                "UPDATE usuario SET nombre = ?, apellido = ?, correo = ?, telefono = ?, id_estado = ?, id_ficha = ?, id_rol = ?
                 WHERE documento = ?"
            );
            $stmt->execute([$nombre, $apellido, $correo, $telefonoNumero, $idEstado, $idFicha, $idRol, $documento]);
        }
        return '';
    }

    // Pasa el usuario a 'Activo' o 'Inactivo'. Devuelve '' si salió bien, o el motivo del error.
    public function cambiarEstado($documento, $nombreEstado)
    {
        if (!$this->obtener($documento)) {
            return 'El usuario no existe.';
        }

        // Busca el id del estado por su nombre.
        $idEstado = $this->buscarId("SELECT id_estado FROM estado WHERE nombre_estado = ? AND tipo_estado = 'USUARIO'", $nombreEstado);
        if ($idEstado == 0) {
            return 'No existe el estado ' . $nombreEstado . '.';
        }

        $stmt = $this->db->prepare("UPDATE usuario SET id_estado = ? WHERE documento = ?");
        $stmt->execute([$idEstado, $documento]);
        return '';
    }

    // ---------- Ayudas ----------

    // Una contraseña segura tiene de 8 a 72 caracteres (72 es el máximo que cifra bcrypt) e incluye
    // una mayúscula, una minúscula, un número y un carácter especial (cualquiera que no sea letra, número ni espacio).
    private function contrasenaSegura($clave)
    {
        if (strlen($clave) < 8 || strlen($clave) > 72) {
            return false;
        }
        return preg_match('/[A-Z]/', $clave)
            && preg_match('/[a-z]/', $clave)
            && preg_match('/[0-9]/', $clave)
            && preg_match('/[^A-Za-z0-9 ]/', $clave);
    }

    // Primera letra en mayúscula y las demás en minúsculas. Ejemplo: "lAURA gÓMEZ" => "Laura gómez"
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
        if ($texto == '' || !ctype_digit($texto) || strlen($texto) > 10) {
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
