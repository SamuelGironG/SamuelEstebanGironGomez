<?php

class FichaController
{
    private $fichaModel;
    private $auth;

    public function __construct($fichaModel, $auth)
    {
        $this->fichaModel = $fichaModel;
        $this->auth = $auth;
    }

    // GET: muestra el formulario. POST: crea la ficha.
    public function crear()
    {
        $usuario = $this->auth->requerirAdmin();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $error = $this->fichaModel->crear($_POST);
            if ($error != '') {
                $this->redirigir('crear_ficha', 'error', $error);
            }
            $this->redirigir('usuarios', 'ok', 'Ficha ' . (int) $_POST['id_ficha'] . ' creada.');
        }

        $jornadas = $this->fichaModel->listarJornadas();
        $ambientes = $this->fichaModel->listarAmbientes();
        $niveles = Ficha::NIVELES;
        require __DIR__ . '/../views/fichas/crear.php';
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir($action, $tipo, $texto)
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
