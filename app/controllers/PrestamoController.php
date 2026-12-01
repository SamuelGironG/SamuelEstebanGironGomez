<?php

class PrestamoController
{
    private $prestamoModel;
    private $auth;

    // Recibe el modelo de préstamos y el controlador de login (para exigir administrador).
    public function __construct($prestamoModel, $auth)
    {
        $this->prestamoModel = $prestamoModel;
        $this->auth = $auth;
    }

    // Muestra el historial de préstamos.
    public function index()
    {
        $usuario = $this->auth->requerirAdmin();
        $prestamos = $this->prestamoModel->listar();
        require __DIR__ . '/../views/prestamos/index.php';
    }

    // GET: muestra el formulario de solicitud. POST: registra la solicitud.
    public function crear()
    {
        $usuario = $this->auth->requerirAdmin();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // El solicitante siempre es quien tiene la sesión iniciada, aunque el formulario envíe otro documento.
            $datos = $_POST;
            $datos['documento'] = $usuario['documento'];
            // Con error se vuelve al formulario; si no, al historial con la posición en el turno.
            $resultado = $this->prestamoModel->crear($datos);
            if ($resultado['error'] != '') {
                $this->redirigir('crear_prestamo', 'error', $resultado['error']);
            }
            $codigo = 'P-' . str_pad($resultado['id'], 4, '0', STR_PAD_LEFT);
            $this->redirigir('prestamos', 'ok', 'Solicitud ' . $codigo . ' registrada. Posición en el turno: ' . $resultado['posicion'] . '.');
        }

        $equipos = $this->prestamoModel->listarEquiposDisponibles();
        require __DIR__ . '/../views/prestamos/crear.php';
    }

    // Muestra todos los datos de un préstamo.
    public function detalle()
    {
        $usuario = $this->auth->requerirAdmin();

        $id = 0;
        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
        }

        // Si el préstamo no existe, se vuelve al historial con un aviso.
        $prestamo = $this->prestamoModel->obtener($id);
        if (!$prestamo) {
            $this->redirigir('prestamos', 'error', 'El préstamo no existe.');
        }
        require __DIR__ . '/../views/prestamos/detalle.php';
    }

    // Notificaciones de entrega pendiente: las solicitudes que esperan la confirmación de un administrador.
    public function entregas()
    {
        $usuario = $this->auth->requerirAdmin();
        $pendientes = $this->prestamoModel->listarEntregasPendientes();
        require __DIR__ . '/../views/prestamos/entregas.php';
    }

    // Un administrador confirma la entrega del equipo (solo por POST). Aquí se llena la fecha de entrega.
    public function confirmarEntrega()
    {
        $this->auth->requerirAdmin();

        $id = 0;
        if (isset($_POST['id'])) {
            $id = (int) $_POST['id'];
        }

        // Cambiar datos solo se permite por POST, nunca con un simple enlace.
        if ($_SERVER['REQUEST_METHOD'] != 'POST' || $id < 1) {
            $this->redirigir('entregas', 'error', 'Solicitud no válida.');
        }

        $error = $this->prestamoModel->confirmarEntrega($id);
        if ($error == '') {
            $this->redirigir('entregas', 'ok', 'Entrega de P-' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' confirmada. El préstamo quedó vigente.');
        }
        $this->redirigir('entregas', 'error', $error);
    }

    // Cancela una solicitud en cola (solo por POST).
    public function cancelar()
    {
        $this->auth->requerirAdmin();

        $id = 0;
        if (isset($_POST['id'])) {
            $id = (int) $_POST['id'];
        }

        // Cambiar datos solo se permite por POST, nunca con un simple enlace.
        if ($_SERVER['REQUEST_METHOD'] != 'POST' || $id < 1) {
            $this->redirigir('prestamos', 'error', 'Solicitud no válida.');
        }

        $error = $this->prestamoModel->cancelar($id);
        if ($error == '') {
            $this->redirigir('prestamos', 'ok', 'Solicitud P-' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' cancelada.');
        }
        $this->redirigir('prestamos', 'error', $error);
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir($action, $tipo, $texto)
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
