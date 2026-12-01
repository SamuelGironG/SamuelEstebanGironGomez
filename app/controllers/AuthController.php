<?php

class AuthController
{
    private Usuario $usuarioModel;

    public function __construct(Usuario $usuarioModel)
    {
        $this->usuarioModel = $usuarioModel;
    }

    public function login(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['usuario'])) {
            $this->redirect('index.php?action=equipos');
        }

        $error = '';
        $correo = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim($_POST['correo'] ?? '');
            $password = (string) ($_POST['password'] ?? '');

            if ($correo === '' || $password === '') {
                $error = 'Debes ingresar correo y contraseña.';
            } else {
                $usuario = $this->usuarioModel->buscarPorCorreo($correo);

                if (!$usuario) {
                    $error = 'Correo o contraseña incorrectos.';
                } elseif (!$this->verificarPassword($password, (string) $usuario['contrasena'])) {
                    $error = 'Correo o contraseña incorrectos.';
                } elseif ((int) ($usuario['id_estado'] ?? 0) !== 1) {
                    $error = 'El usuario no se encuentra activo.';
                } else {
                    $rol = strtolower(trim((string) ($usuario['nombre_rol'] ?? '')));
                    $esAdmin = $rol === 'administrador' || (int) ($usuario['id_rol'] ?? 0) === 1;

                    if (!$esAdmin) {
                        $error = 'Acceso permitido solo para administradores.';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['usuario'] = [
                            'documento' => $usuario['documento'],
                            'nombre' => $usuario['nombre'],
                            'apellido' => $usuario['apellido'],
                            'correo' => $usuario['correo'],
                            'id_rol' => $usuario['id_rol'],
                            'nombre_rol' => $usuario['nombre_rol'] ?? 'Administrador',
                        ];
                        $this->redirect('index.php?action=equipos');
                    }
                }
            }
        }

        require __DIR__ . '/../views/auth/login.php';
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        $this->redirect('index.php?action=login');
    }

    public function dashboard(): void
    {
        $this->requerirAdmin();
        $this->redirect('index.php?action=equipos');
    }

    public function requerirAdmin(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $usuario = $_SESSION['usuario'] ?? null;
        $rol = strtolower(trim((string) ($usuario['nombre_rol'] ?? '')));
        $esAdmin = $usuario && ($rol === 'administrador' || (int) ($usuario['id_rol'] ?? 0) === 1);

        if (!$esAdmin) {
            $this->redirect('index.php?action=login');
        }

        return $usuario;
    }

    private function verificarPassword(string $input, string $stored): bool
    {
        $stored = trim($stored);
        if ($stored === '') {
            return false;
        }

        $info = password_get_info($stored);
        if (($info['algo'] ?? 0) !== 0) {
            return password_verify($input, $stored);
        }

        if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
            return hash_equals(strtolower($stored), md5($input));
        }

        if (preg_match('/^[a-f0-9]{40}$/i', $stored)) {
            return hash_equals(strtolower($stored), sha1($input));
        }

        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
            return password_verify($input, $stored);
        }

        return hash_equals($stored, $input);
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
