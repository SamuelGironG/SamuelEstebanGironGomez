<?php

class UsuarioController
{
    private $usuarioModel;
    private $auth;

    // Recibe el modelo de usuarios y el controlador de login (para exigir administrador).
    public function __construct($usuarioModel, $auth)
    {
        $this->usuarioModel = $usuarioModel;
        $this->auth = $auth;
    }

    // Muestra el listado de usuarios con los totales por rol.
    public function index()
    {
        $usuario = $this->auth->requerirAdmin();
        $usuarios = $this->usuarioModel->listar();
        $totales = $this->usuarioModel->contarPorRol();
        $roles = $this->usuarioModel->listarRoles(); // botones del filtro
        require __DIR__ . '/../views/usuarios/index.php';
    }

    // GET: muestra la pantalla de carga de archivo. POST: guarda los usuarios.
    public function crear()
    {
        $usuario = $this->auth->requerirAdmin();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->guardar();
            return;
        }

        // Datos que la vista necesita para validar el archivo en el navegador.
        $estados = $this->usuarioModel->listarEstados();
        $roles = $this->usuarioModel->listarRoles();
        $fichas = $this->usuarioModel->listarFichas();
        $documentosExistentes = $this->usuarioModel->documentosExistentes();
        $correosExistentes = $this->usuarioModel->correosExistentes();
        require __DIR__ . '/../views/usuarios/crear.php';
    }

    // GET: muestra el formulario de edición. POST: guarda los cambios.
    public function editar()
    {
        $usuario = $this->auth->requerirAdmin();

        // El documento llega por la URL (GET) o por el formulario (POST).
        $documento = 0;
        if (isset($_GET['documento'])) {
            $documento = (int) $_GET['documento'];
        } elseif (isset($_POST['documento'])) {
            $documento = (int) $_POST['documento'];
        }

        // Si el usuario no existe, se vuelve al listado con un aviso.
        $editado = $this->usuarioModel->obtener($documento);
        if (!$editado) {
            $this->redirigir('usuarios', 'error', 'El usuario no existe.');
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Un administrador no puede cambiarse a sí mismo el estado ni el rol.
            if ($documento == $usuario['documento']) {
                $mismoEstado = isset($_POST['id_estado']) && $_POST['id_estado'] == $editado['id_estado'];
                $mismoRol = isset($_POST['id_rol']) && $_POST['id_rol'] == $editado['id_rol'];
                if (!$mismoEstado || !$mismoRol) {
                    $this->redirigir('editar_usuario&documento=' . $documento, 'error', 'No puedes cambiar tu propio rol ni tu propio estado.');
                }
            }

            // Al guardar: con error se vuelve al formulario con el motivo; si no, al listado.
            $error = $this->usuarioModel->actualizar($documento, $_POST);
            if ($error != '') {
                $this->redirigir('editar_usuario&documento=' . $documento, 'error', $error);
            }
            $this->redirigir('usuarios', 'ok', 'Usuario ' . $documento . ' actualizado.');
        }

        $estados = $this->usuarioModel->listarEstados();
        $roles = $this->usuarioModel->listarRoles();
        $fichas = $this->usuarioModel->listarFichas();
        require __DIR__ . '/../views/usuarios/editar.php';
    }

    // Inactiva un usuario (solo por POST). No puedes inactivar tu propia cuenta.
    public function inactivar()
    {
        $this->cambiarEstado('Inactivo', 'inactivado');
    }

    // Vuelve a activar un usuario inactivo (solo por POST).
    public function activar()
    {
        $this->cambiarEstado('Activo', 'activado');
    }

    // Pasa el usuario a $estado (Activo o Inactivo) y avisa el resultado; $verbo es la palabra del aviso.
    private function cambiarEstado($estado, $verbo)
    {
        $usuario = $this->auth->requerirAdmin();

        $documento = 0;
        if (isset($_POST['documento'])) {
            $documento = (int) $_POST['documento'];
        }

        // Cambiar datos solo se permite por POST, nunca con un simple enlace.
        if ($_SERVER['REQUEST_METHOD'] != 'POST' || $documento < 1) {
            $this->redirigir('usuarios', 'error', 'Solicitud no válida.');
        }
        if ($estado == 'Inactivo' && $documento == $usuario['documento']) {
            $this->redirigir('usuarios', 'error', 'No puedes inactivar tu propia cuenta.');
        }

        $error = $this->usuarioModel->cambiarEstado($documento, $estado);
        if ($error == '') {
            $this->redirigir('usuarios', 'ok', 'Usuario ' . $documento . ' ' . $verbo . '.');
        }
        $this->redirigir('usuarios', 'error', $error);
    }

    // Recibe las filas válidas del archivo (llegan como JSON) y las registra.
    private function guardar()
    {
        $filas = [];
        if (isset($_POST['usuarios'])) {
            $filas = json_decode($_POST['usuarios'], true);
        }

        // JSON inválido o sin filas: no hay nada que guardar.
        if (!is_array($filas) || count($filas) == 0) {
            $this->redirigir('crear_usuario', 'error', 'No se recibieron usuarios para registrar.');
        }

        // El modelo guarda todo en una transacción; si falla, no se guarda nada.
        try {
            $resultado = $this->usuarioModel->crearMasivo($filas);
        } catch (Exception $e) {
            $this->redirigir('crear_usuario', 'error', 'No se pudo registrar el archivo; no se guardó ningún usuario.');
        }

        // Arma el aviso: cantidad creada y, si hubo, las filas que el servidor omitió con su motivo.
        $texto = $resultado['creados'] . ' usuarios creados.';
        if (count($resultado['omitidos']) > 0) {
            $detalle = [];
            foreach ($resultado['omitidos'] as $omitido) {
                $detalle[] = $omitido['documento'] . ' (' . $omitido['motivo'] . ')';
            }
            $texto .= ' Se omitieron ' . count($detalle) . ': ' . implode(', ', $detalle) . '.';
        }

        $tipo = 'error';
        if ($resultado['creados'] > 0) {
            $tipo = 'ok';
        }
        $this->redirigir('usuarios', $tipo, $texto);
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir($action, $tipo, $texto)
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
