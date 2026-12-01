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
        $sql = "SELECT e.serial, e.ubicacion,
                       ma.nombre_marca, mo.nombre_modelo,
                       te.nombre_tipo, es.nombre_estado
                FROM equipo_electronico e
                LEFT JOIN marca ma ON e.id_marca = ma.id_marca
                LEFT JOIN modelo mo ON e.id_modelo = mo.id_modelo
                LEFT JOIN tipo_equipo te ON e.id_tipo = te.id_tipo
                LEFT JOIN estado es ON e.id_estado = es.id_estado
                ORDER BY e.serial ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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
