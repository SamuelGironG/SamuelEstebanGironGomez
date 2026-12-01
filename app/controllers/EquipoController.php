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

    public function index(): void
    {
        $usuario = $this->auth->requerirAdmin();
        $equipos = $this->equipoModel->listar();
        $totales = $this->equipoModel->contarPorEstado();
        require __DIR__ . '/../views/equipos/index.php';
    }
}
