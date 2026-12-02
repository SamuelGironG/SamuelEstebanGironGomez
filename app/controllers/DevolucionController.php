<?php

class DevolucionController
{
    private $devolucionModel;
    private $auth;

    // Recibe el modelo de devoluciones y el controlador de login (para exigir administrador).
    public function __construct($devolucionModel, $auth)
    {
        $this->devolucionModel = $devolucionModel;
        $this->auth = $auth;
    }

    // Muestra el historial de devoluciones.
    public function index()
    {
        $usuario = $this->auth->requerirAdmin();
        $devoluciones = $this->devolucionModel->listar();
        require __DIR__ . '/../views/devoluciones/index.php';
    }

    // GET: muestra el formulario de registro. POST: registra la devolución.
    public function crear()
    {
        $usuario = $this->auth->requerirAdmin();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Quien registra es siempre el administrador que tiene la sesión iniciada.
            $resultado = $this->devolucionModel->crear($_POST, $usuario['documento']);
            if ($resultado['error'] != '') {
                $this->redirigir('crear_devolucion', 'error', $resultado['error']);
            }
            $texto = 'Devolución registrada. El préstamo quedó finalizado.';
            if (!empty($resultado['multa'])) {
                $texto .= ' Se generó una multa de $ ' . number_format((float) $resultado['multa'], 0, ',', '.') . '.';
            }
            $this->redirigir('devoluciones', 'ok', $texto);
        }

        // Datos del formulario: los préstamos vigentes y las condiciones posibles del equipo.
        $prestamos = $this->devolucionModel->listarPrestamosActivos();
        $condiciones = array_keys(Devolucion::CONDICIONES);
        $hoy = date('Y-m-d');
        require __DIR__ . '/../views/devoluciones/crear.php';
    }

    // Muestra todos los datos de una devolución.
    public function detalle()
    {
        $usuario = $this->auth->requerirAdmin();

        $id = 0;
        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
        }

        // Si la devolución no existe, se vuelve al historial con un aviso.
        $devolucion = $this->devolucionModel->obtener($id);
        if (!$devolucion) {
            $this->redirigir('devoluciones', 'error', 'La devolución no existe.');
        }
        require __DIR__ . '/../views/devoluciones/detalle.php';
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir($action, $tipo, $texto)
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
