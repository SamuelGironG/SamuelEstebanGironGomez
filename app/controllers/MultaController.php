<?php

class MultaController
{
    private $multaModel;
    private $auth;

    // Recibe el modelo de multas y el controlador de login (para exigir administrador).
    public function __construct($multaModel, $auth)
    {
        $this->multaModel = $multaModel;
        $this->auth = $auth;
    }

    // Muestra el historial de multas y sus totales.
    public function index()
    {
        $usuario = $this->auth->requerirAdmin();

        // Completa las multas de devoluciones con retraso que se registraron antes de esta vista.
        $this->multaModel->sincronizar();

        $multas = $this->multaModel->listar();
        $totales = $this->multaModel->totales();
        $tarifa = $this->multaModel->tarifa();
        require __DIR__ . '/../views/multas/index.php';
    }

    // Marca una multa como pagada (solo por POST).
    public function pagar()
    {
        $this->auth->requerirAdmin();

        $id = 0;
        if (isset($_POST['id'])) {
            $id = (int) $_POST['id'];
        }

        // Cambiar datos solo se permite por POST, nunca con un simple enlace.
        if ($_SERVER['REQUEST_METHOD'] != 'POST' || $id < 1) {
            $this->redirigir('multas', 'error', 'Multa no válida.');
        }

        $error = $this->multaModel->pagar($id);
        if ($error == '') {
            $this->redirigir('multas', 'ok', 'Multa M-' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' marcada como pagada.');
        }
        $this->redirigir('multas', 'error', $error);
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir($action, $tipo, $texto)
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
