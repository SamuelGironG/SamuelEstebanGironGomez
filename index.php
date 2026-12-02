<?php

// Punto de entrada del sistema: todas las páginas pasan por aquí con ?action=nombre..

declare(strict_types=1);

session_start(); 
date_default_timezone_set('America/Bogota'); 

require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/models/Usuario.php';
require_once __DIR__ . '/app/models/Equipo.php';
require_once __DIR__ . '/app/models/Ficha.php';
require_once __DIR__ . '/app/models/Prestamo.php';
require_once __DIR__ . '/app/models/Devolucion.php';
require_once __DIR__ . '/app/models/Multa.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/EquipoController.php';
require_once __DIR__ . '/app/controllers/UsuarioController.php';
require_once __DIR__ . '/app/controllers/FichaController.php';
require_once __DIR__ . '/app/controllers/PrestamoController.php';
require_once __DIR__ . '/app/controllers/DevolucionController.php';
require_once __DIR__ . '/app/controllers/MultaController.php';

$database = new Database();
$pdo = $database->conectar();

$usuarioModel = new Usuario($pdo);
$equipoModel = new Equipo($pdo);
$authController = new AuthController($usuarioModel);
$equipoController = new EquipoController($equipoModel, $authController);
$usuarioController = new UsuarioController($usuarioModel, $authController);
$fichaController = new FichaController(new Ficha($pdo), $authController);
$prestamoModel = new Prestamo($pdo);
$prestamoController = new PrestamoController($prestamoModel, $authController);
$devolucionController = new DevolucionController(new Devolucion($pdo), $authController);
$multaController = new MultaController(new Multa($pdo), $authController);

// Entregas pendientes de confirmar: las muestra la campana del menú en todas las pantallas.
$entregasPendientes = 0;
if (!empty($_SESSION['usuario'])) {
    $entregasPendientes = $prestamoModel->contarEntregasPendientes();
}

$action = $_GET['action'] ?? 'login';

switch ($action) {
    // Sesión
    case 'login':
        $authController->login();
        break;
    case 'logout':
        $authController->logout();
        break;
    case 'dashboard':
        $authController->dashboard();
        break;
    // Equipos
    case 'equipos':
        $equipoController->index();
        break;
    case 'crear_equipo':
        $equipoController->crear();
        break;
    case 'editar_equipo':
        $equipoController->editar();
        break;
    case 'inactivar_equipo':
        $equipoController->inactivar();
        break;
    case 'activar_equipo':
        $equipoController->activar();
        break;
    // Usuarios y fichas
    case 'usuarios':
        $usuarioController->index();
        break;
    case 'crear_usuario':
        $usuarioController->crear();
        break;
    case 'editar_usuario':
        $usuarioController->editar();
        break;
    case 'inactivar_usuario':
        $usuarioController->inactivar();
        break;
    case 'activar_usuario':
        $usuarioController->activar();
        break;
    case 'crear_ficha':
        $fichaController->crear();
        break;
    // Préstamos y entregas pendientes de confirmar
    case 'prestamos':
        $prestamoController->index();
        break;
    case 'crear_prestamo':
        $prestamoController->crear();
        break;
    case 'detalle_prestamo':
        $prestamoController->detalle();
        break;
    case 'cancelar_prestamo':
        $prestamoController->cancelar();
        break;
    case 'entregas':
        $prestamoController->entregas();
        break;
    case 'confirmar_entrega':
        $prestamoController->confirmarEntrega();
        break;
    // Devoluciones
    case 'devoluciones':
        $devolucionController->index();
        break;
    case 'crear_devolucion':
        $devolucionController->crear();
        break;
    case 'detalle_devolucion':
        $devolucionController->detalle();
        break;
    // Multas por devoluciones con retraso
    case 'multas':
        $multaController->index();
        break;
    case 'pagar_multa':
        $multaController->pagar();
        break;
    default:
        $authController->login();
        break;
}
