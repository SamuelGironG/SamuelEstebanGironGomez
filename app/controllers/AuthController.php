<?php

// Inicio y cierre de sesión, y control de acceso: solo los administradores entran al sistema.
class AuthController
{
    private Usuario $usuarioModel;

    // Recibe el modelo de usuarios para buscarlos por correo.
    public function __construct(Usuario $usuarioModel)
    {
        $this->usuarioModel = $usuarioModel;
    }

    // Muestra el formulario de inicio de sesión (GET) y valida el correo y la contraseña (POST).
    public function login(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Si ya hay una sesión abierta, no se vuelve a pedir el login.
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

                // El mismo mensaje para correo inexistente y contraseña incorrecta, para no revelar cuál falló.
                if (!$usuario) {
                    $error = 'Correo o contraseña incorrectos.';
                } elseif (!$this->verificarPassword($password, (string) $usuario['contrasena'])) {
                    $error = 'Correo o contraseña incorrectos.';
                } elseif ((int) ($usuario['id_estado'] ?? 0) !== 1) {
                    // id_estado 1 = "Activo" (estado de usuario)
                    $error = 'El usuario no se encuentra activo.';
                } else {
                    // Solo entra el rol Administrador (por nombre o por id 1).
                    $rol = strtolower(trim((string) ($usuario['nombre_rol'] ?? '')));
                    $esAdmin = $rol === 'administrador' || (int) ($usuario['id_rol'] ?? 0) === 1;

                    if (!$esAdmin) {
                        $error = 'Acceso permitido solo para administradores.';
                    } else {
                        // Se renueva el identificador de sesión al entrar y se guardan solo los datos necesarios (sin la contraseña).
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

    // Cierra la sesión: vacía los datos, borra la cookie de sesión y vuelve al login.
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

    // Acceso directo al panel: comprueba que sea administrador y lo lleva a Equipos.
    public function dashboard(): void
    {
        $this->requerirAdmin();
        $this->redirect('index.php?action=equipos');
    }

    // La usan todos los controladores al inicio: si no hay un administrador con sesión, manda al login.
    // Si lo hay, devuelve sus datos (documento, nombre, rol...).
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

    // Compara la contraseña escrita con la guardada. Todas se guardan cifradas con password_hash.
    private function verificarPassword($escrita, $guardada)
    {
        return password_verify($escrita, $guardada);
    }

    // Redirige a otra página y detiene la ejecución.
    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
