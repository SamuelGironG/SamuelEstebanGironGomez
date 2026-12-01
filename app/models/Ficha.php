<?php

class Ficha
{
    // Niveles de formación que acepta el formulario (se guardan como número en ficha.nivel_forma).
    const NIVELES = [1 => 'Técnico', 2 => 'Tecnólogo'];

    private $db;

    // Recibe la conexión a la base de datos (PDO).
    public function __construct($db)
    {
        $this->db = $db;
    }

    // Jornadas disponibles (Mañana, Tarde, Noche).
    public function listarJornadas()
    {
        return $this->db->query("SELECT id_jornada, nombre_jornada FROM jornada ORDER BY id_jornada")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ambientes, para el desplegable del formulario.
    public function listarAmbientes()
    {
        return $this->db->query("SELECT id_ambien, nombre_ambiente FROM ambien ORDER BY nombre_ambiente")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Crea una ficha: número, nombre de la formación, jornada, nivel y ambiente opcional.
    // Devuelve '' si salió bien, o el motivo del error.
    public function crear($datos)
    {
        $id = $this->entero($this->texto($datos, 'id_ficha'));
        $nombre = $this->texto($datos, 'nom_forma');
        $idJornada = $this->entero($this->texto($datos, 'id_jornada'));
        $nivel = $this->entero($this->texto($datos, 'nivel_forma'));
        $idAmbien = $this->entero($this->texto($datos, 'id_ambien'));

        if ($id == 0 || $id > 2147483647) {
            return 'El número de ficha debe ser un entero positivo.';
        }
        if ($nombre == '' || strlen($nombre) > 100 || preg_match('/[\x00-\x1F]/', $nombre)) {
            return 'El nombre de la formación es obligatorio (máximo 100 caracteres).';
        }
        if (!isset(self::NIVELES[$nivel])) {
            return 'Selecciona un nivel válido.';
        }
        if (!$this->existe("SELECT COUNT(*) FROM jornada WHERE id_jornada = ?", $idJornada)) {
            return 'Selecciona una jornada válida.';
        }

        // El ambiente es opcional; se guarda su nombre (ficha.ambiente es VARCHAR(20)).
        $ambiente = null;
        if ($this->texto($datos, 'id_ambien') != '') {
            $stmt = $this->db->prepare("SELECT nombre_ambiente FROM ambien WHERE id_ambien = ?");
            $stmt->execute([$idAmbien]);
            $ambiente = $stmt->fetchColumn();
            if (!$ambiente || strlen($ambiente) > 20) {
                return 'Selecciona un ambiente válido.';
            }
        }

        if ($this->existe("SELECT COUNT(*) FROM ficha WHERE id_ficha = ?", $id)) {
            return 'La ficha ' . $id . ' ya existe.';
        }

        $stmt = $this->db->prepare(
            "INSERT INTO ficha (id_ficha, id_jornada, nom_forma, nivel_forma, ambiente) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$id, $idJornada, $nombre, $nivel, $ambiente]);
        return '';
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
}
