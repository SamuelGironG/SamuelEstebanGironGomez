<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/models/Usuario.php';
require_once __DIR__ . '/app/models/Equipo.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/EquipoController.php';

$database = new Database();
$pdo = $database->conectar();

$usuarioModel = new Usuario($pdo);
$equipoModel = new Equipo($pdo);
$authController = new AuthController($usuarioModel);
$equipoController = new EquipoController($equipoModel, $authController);

$action = $_GET['action'] ?? 'login';

switch ($action) {
    case 'login':
        $authController->login();
        break;
    case 'logout':
        $authController->logout();
        break;
    case 'dashboard':
        $authController->dashboard();
        break;
    case 'equipos':
        $equipoController->index();
        break;
    case 'crear_equipo':
        $equipoController->crear();
        break;
    default:
        $authController->login();
        break;
}
