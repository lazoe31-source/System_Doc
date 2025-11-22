<?php
class AuthController extends Controller {
    private $authModel;

    public function __construct() {
        // ELIMINAR parent::__construct(); - NO EXISTE EN LA CLASE PADRE
        $this->authModel = $this->model('Auth');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $this->secureInput($_POST['username']);
            $password = $_POST['password'];

            $user = $this->authModel->login($username, $password);
            
            if ($user) {
                // Verificar si está bloqueado
                if ($user['estado'] === 'bloqueado') {
                    $data['error'] = 'Su cuenta está bloqueada por falta de pago. Contacte al administrador.';
                    $this->view('login', $data);
                    return;
                }

                // Crear sesión
                $_SESSION[SESSION_NAME] = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'rol' => $user['rol'],
                    'nombres' => $user['nombres'],
                    'apellidos' => $user['apellidos']
                ];

                // Registrar acceso
                $this->authModel->registrarAcceso($user['id']);

                // Redireccionar según rol
                switch ($user['rol']) {
                    case ROL_SUPER_ADMIN:
                        $this->redirect('admin/dashboard');
                        break;
                    case ROL_DOCTOR:
                        $this->redirect('doctor/dashboard');
                        break;
                    case ROL_SECRETARIA:
                        $this->redirect('secretaria/dashboard');
                        break;
                }
            } else {
                $data['error'] = 'Credenciales incorrectas';
                $this->view('login', $data);
            }
        } else {
            $this->view('login');
        }
    }

    public function logout() {
        session_destroy();
        $this->redirect('auth/login');
    }

    public function verificarSesion() {
        if (!isset($_SESSION[SESSION_NAME])) {
            $this->redirect('auth/login');
        }
    }

    public function verificarRol($rolesPermitidos) {
        $this->verificarSesion();
        $rolActual = $_SESSION[SESSION_NAME]['rol'];
        if (!in_array($rolActual, $rolesPermitidos)) {
            die('Acceso denegado');
        }
    }
}
?>