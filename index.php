<?php

// Punto de entrada del sistema: todas las páginas pasan por aquí con ?action=nombre.
// Carga las clases, crea los controladores y llama al que corresponde según la acción.

declare(strict_types=1);

session_start(); // la sesión guarda al administrador que inició sesión y los avisos de una sola vez
date_default_timezone_set('America/Bogota'); // las fechas se guardan con la hora local

// Configuración, modelos (consultas a la base de datos) y controladores (lógica de cada pantalla)

require_once __DIR__ . '/app/config/database.php';
require_once __DIR__ . '/app/models/Usuario.php';
require_once __DIR__ . '/app/models/Equipo.php';
require_once __DIR__ . '/app/models/Ficha.php';
require_once __DIR__ . '/app/models/Prestamo.php';
require_once __DIR__ . '/app/models/Devolucion.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/EquipoController.php';
require_once __DIR__ . '/app/controllers/UsuarioController.php';
require_once __DIR__ . '/app/controllers/FichaController.php';
require_once __DIR__ . '/app/controllers/PrestamoController.php';
require_once __DIR__ . '/app/controllers/DevolucionController.php';

// Conexión a la base de datos y creación de modelos y controladores (cada controlador recibe su modelo y el de login)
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

// Entregas pendientes de confirmar: las muestra la campana del menú en todas las pantallas.
$entregasPendientes = 0;
if (!empty($_SESSION['usuario'])) {
    $entregasPendientes = $prestamoModel->contarEntregasPendientes();
}

// Acción pedida en la URL; si no hay ninguna (o no existe), se muestra el login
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
    default:
        $authController->login();
        break;
}
