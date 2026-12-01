<?php

class FichaController
{
    private $fichaModel;
    private $auth;

    // Recibe el modelo de fichas y el controlador de login (para exigir administrador).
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
            // Con error se vuelve al formulario con el motivo; si no, al listado de usuarios.
            $error = $this->fichaModel->crear($_POST);
            if ($error != '') {
                $this->redirigir('crear_ficha', 'error', $error);
            }
            $this->redirigir('usuarios', 'ok', 'Ficha ' . (int) $_POST['id_ficha'] . ' creada.');
        }

        // Datos del formulario: jornadas, ambientes y niveles.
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
