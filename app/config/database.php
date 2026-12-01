<?php

// Datos de conexión a la base de datos MySQL del sistema.
class Database
{
    private $host = 'localhost';
    private $dbname = 'samuel_pruebafinal';
    private $user = 'root';
    private $pass = '';
    private $charset = 'utf8mb4'; // permite tildes y ñ

    // Abre la conexión y la devuelve (un objeto PDO). Si falla, detiene la página con el motivo.
    public function conectar()
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";

            $opciones = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // los errores de SQL lanzan excepciones
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // las filas llegan como arreglos con el nombre de la columna
                PDO::ATTR_EMULATE_PREPARES => false,                // consultas preparadas reales (más seguras)

            ];
            return new PDO($dsn, $this->user, $this->pass, $opciones);

        } catch (PDOException $e){
            die('Error de la conexion a MySQL: '. $e->getMessage());
        }
    }
}

?>
