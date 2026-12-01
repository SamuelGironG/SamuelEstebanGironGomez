<?php

class EquipoController
{
    private Equipo $equipoModel;
    private AuthController $auth;

    public function __construct(Equipo $equipoModel, AuthController $auth)
    {
        $this->equipoModel = $equipoModel;
        $this->auth = $auth;
    }

    // Muestra el listado de equipos con los totales por estado.
    public function index(): void
    {
        // Solo un administrador puede ver esta página.
        $usuario = $this->auth->requerirAdmin();
        $equipos = $this->equipoModel->listar();
        $totales = $this->equipoModel->contarPorEstado();
        $tipos = $this->equipoModel->listarTipos(); // chips del filtro
        require __DIR__ . '/../views/equipos/index.php';
    }

    // GET: muestra la pantalla de carga de archivo. POST: guarda los equipos.
    public function crear(): void
    {
        $usuario = $this->auth->requerirAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    // Recibe las filas válidas del archivo (llegan como JSON) y las registra.
    private function guardar(): void
    {
        $filas = json_decode((string) ($_POST['equipos'] ?? ''), true);

        // JSON inválido o sin filas: no hay nada que guardar.
        if (!is_array($filas) || !$filas) {
            $this->redirigir('crear_equipo', 'error', 'No se recibieron equipos para registrar.');
        }

        // El modelo inserta todo en una transacción; si algo falla, no se guarda nada.
        try {
            $res = $this->equipoModel->crearMasivo($filas);
        } catch (Throwable $e) {
            $this->redirigir('crear_equipo', 'error', 'No se pudo registrar el archivo; no se guardó ningún equipo.');
        }

        // Arma el aviso: cantidad creada y, si hubo, las filas que el servidor omitió con su motivo.
        $texto = $res['creados'] . ' equipos creados.';
        if ($res['omitidos']) {
            $detalle = array_map(fn($o) => $o['codigo'] . ' (' . $o['motivo'] . ')', $res['omitidos']);
            $texto .= ' Se omitieron ' . count($detalle) . ': ' . implode(', ', $detalle) . '.';
        }

        // Va al listado; el aviso es verde si se creó al menos un equipo y rojo si no.
        $this->redirigir('equipos', $res['creados'] ? 'ok' : 'error', $texto);
    }

    // Guarda el aviso en sesión (la siguiente vista lo muestra una sola vez) y redirige.
    private function redirigir(string $action, string $tipo, string $texto): never
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
        header('Location: index.php?action=' . $action);
        exit;
    }
}
