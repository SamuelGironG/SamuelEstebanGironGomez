<?php

class EquipoController
{
    private $equipoModel;
    private $auth;

    // Recibe el modelo de equipos y el controlador de login (para exigir administrador).
    public function __construct($equipoModel, $auth)
    {
        $this->equipoModel = $equipoModel;
        $this->auth = $auth;
    }

    // Muestra el listado de equipos con los totales por estado.
    public function index()
    {
        // Solo un administrador puede ver esta página.
        $usuario = $this->auth->requerirAdmin();
        $equipos = $this->equipoModel->listar();
        $totales = $this->equipoModel->contarPorEstado();
        $tipos = $this->equipoModel->listarTipos(); // botones del filtro
        require __DIR__ . '/../views/equipos/index.php';
    }

    // GET: muestra la pantalla de carga de archivo. POST: guarda los equipos.
    public function crear()
    {
        $usuario = $this->auth->requerirAdmin();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->guardar();
            return;
        }

        // Datos que la vista necesita para validar el archivo en el navegador.
        $estados = $this->equipoModel->listarEstados();
        $ambientes = $this->equipoModel->listarAmbientes();
        $tipos = $this->equipoModel->listarTipos();
        $marcas = $this->equipoModel->listarMarcas();
        $codigosExistentes = $this->equipoModel->codigosExistentes();
        require __DIR__ . '/../views/equipos/crear.php';
    }

    // GET: muestra el formulario de edición. POST: guarda los cambios.
    public function editar()
    {
        $usuario = $this->auth->requerirAdmin();

        // El serial llega por la URL (GET) o por el formulario (POST).
        $serial = '';
        if (isset($_GET['serial'])) {
            $serial = trim($_GET['serial']);
        } elseif (isset($_POST['serial'])) {
            $serial = trim($_POST['serial']);
        }

        // Si el equipo no existe, se vuelve al listado con un aviso.
        $equipo = $this->equipoModel->obtener($serial);
        if (!$equipo) {
            $this->redirigir('equipos', 'error', 'El equipo no existe.');
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Al guardar: con error se vuelve al formulario con el motivo; si no, al listado.
            $error = $this->equipoModel->actualizar($serial, $_POST);
            if ($error != '') {
                $this->redirigir('editar_equipo&serial=' . urlencode($serial), 'error', $error);
            }
            $this->redirigir('equipos', 'ok', 'Equipo ' . $serial . ' actualizado.');
        }

        $tipos = $this->equipoModel->listarTipos();
        $marcas = $this->equipoModel->listarMarcas();
        $ambientes = $this->equipoModel->listarAmbientes();
        $estados = $this->equipoModel->listarEstados();
        require __DIR__ . '/../views/equipos/editar.php';
    }

    // Inactiva un equipo (solo por POST). Un equipo prestado no se puede inactivar.
    public function inactivar()
    {
        $this->cambiarEstado('Inactivo', 'inactivado');
    }

    // Vuelve a dejar Disponible un equipo inactivo (solo por POST).
    public function activar()
    {
        $this->cambiarEstado('Disponible', 'activado');
    }

    // Pasa el equipo a $estado (Inactivo o Disponible) y avisa el resultado; $verbo es la palabra del aviso.
    private function cambiarEstado($estado, $verbo)
    {
        $this->auth->requerirAdmin();

        $serial = '';
        if (isset($_POST['serial'])) {
            $serial = trim($_POST['serial']);
        }

        // Cambiar datos solo se permite por POST, nunca con un simple enlace.
        if ($_SERVER['REQUEST_METHOD'] != 'POST' || $serial == '') {
            $this->redirigir('equipos', 'error', 'Solicitud no válida.');
        }

        $error = $this->equipoModel->cambiarEstado($serial, $estado);
        if ($error == '') {
            $this->redirigir('equipos', 'ok', 'Equipo ' . $serial . ' ' . $verbo . '.');
        }
        $this->redirigir('equipos', 'error', $error);
    }

    // Recibe las filas válidas del archivo (llegan como JSON) y las registra.
    private function guardar()
    {
        $filas = [];
        if (isset($_POST['equipos'])) {
            $filas = json_decode($_POST['equipos'], true);
        }

        // JSON inválido o sin filas: no hay nada que guardar.
        if (!is_array($filas) || count($filas) == 0) {
            $this->redirigir('crear_equipo', 'error', 'No se recibieron equipos para registrar.');
        }

        // El modelo guarda todo en una transacción; si falla, no se guarda nada.
        try {
            $resultado = $this->equipoModel->crearMasivo($filas);
        } catch (Exception $e) {
            $this->redirigir('crear_equipo', 'error', 'No se pudo registrar el archivo; no se guardó ningún equipo.');
        }

        // Arma el aviso: cantidad creada y, si hubo, las filas que el servidor omitió con su motivo.
        $texto = $resultado['creados'] . ' equipos creados.';
        if (count($resultado['omitidos']) > 0) {
            $detalle = [];
            foreach ($resultado['omitidos'] as $omitido) {
                $detalle[] = $omitido['codigo'] . ' (' . $omitido['motivo'] . ')';
            }
            $texto .= ' Se omitieron ' . count($detalle) . ': ' . implode(', ', $detalle) . '.';
        }

        // Va al listado; el aviso es verde si se creó al menos un equipo y rojo si no.
        $tipo = 'error';
        if ($resultado['creados'] > 0) {
            $tipo = 'ok';
        }
        $this->redirigir('equipos', $tipo, $texto);
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir($action, $tipo, $texto)
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
