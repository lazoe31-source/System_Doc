<?php
class AdminController extends Controller {
    private $adminModel;
    private $authController;

    public function __construct() {
        // NO llamar parent::__construct() porque no existe en la clase padre
        $this->authController = new AuthController();
        $this->authController->verificarRol([ROL_SUPER_ADMIN]);
        $this->adminModel = $this->model('Admin');
    }

    /**
     * Dashboard Premium del Super Administrador
     * Envía datos para el Bento Grid y estadísticas
     */
    public function dashboard() {
        $data = [
            'total_doctores' => $this->adminModel->getTotalDoctores(),
            'total_secretarias' => $this->adminModel->getTotalSecretarias(),
            'doctores_activos' => $this->adminModel->getDoctoresActivos(),
            'doctores_morosos' => $this->adminModel->getDoctoresMorosos(),
            'pagos_pendientes' => $this->adminModel->getPagosPendientes(),
            'sesiones_activas' => $this->adminModel->getSesionesActivasTiempoReal(),
            'ingresos_mes' => $this->adminModel->getIngresosMensuales()
        ];
        
        // Cargar vista premium
        $this->view('admin_dashboard', $data);
    }

    /**
     * CRUD de Usuarios - Lista completa
     */
    public function crudUsuarios() {
        $data['usuarios'] = $this->adminModel->getAllUsuarios();
        $this->view('admin_usuarios', $data);
    }

    /**
     * Vista: Crear Usuario
     */
    public function crearUsuario() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Sanitizar datos
            $datos = [
                'username' => $this->secureInput($_POST['username']),
                'password' => password_hash($_POST['password'], PASSWORD_BCRYPT),
                'rol' => $this->secureInput($_POST['rol']),
                'nombres' => $this->secureInput($_POST['nombres']),
                'apellidos' => $this->secureInput($_POST['apellidos']),
                'email' => $this->secureInput($_POST['email']),
                'telefono' => $this->secureInput($_POST['telefono']),
                'foto_perfil' => null
            ];

            // Manejar foto de perfil
            if (!empty($_FILES['foto_perfil']['name'])) {
                $datos['foto_perfil'] = $this->uploadFoto($_FILES['foto_perfil']);
            }

            // Crear usuario
            if ($this->adminModel->crearUsuario($datos)) {
                $this->redirect('admin/crudUsuarios');
            } else {
                $data['error'] = 'No se pudo crear el usuario';
                $this->view('admin_crear_usuario', $data);
            }
        } else {
            $this->view('admin_crear_usuario');
        }
    }

    /**
     * Vista: Editar Usuario
     */
    public function editarUsuario($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'id' => $id,
                'nombres' => $this->secureInput($_POST['nombres']),
                'apellidos' => $this->secureInput($_POST['apellidos']),
                'email' => $this->secureInput($_POST['email']),
                'telefono' => $this->secureInput($_POST['telefono']),
                'estado' => $this->secureInput($_POST['estado']),
                'foto_perfil' => null
            ];

            // Nueva contraseña (opcional)
            if (!empty($_POST['password'])) {
                $datos['password'] = password_hash($_POST['password'], PASSWORD_BCRYPT);
            }

            // Nueva foto (opcional)
            if (!empty($_FILES['foto_perfil']['name'])) {
                $datos['foto_perfil'] = $this->uploadFoto($_FILES['foto_perfil']);
            }

            // Actualizar
            if ($this->adminModel->actualizarUsuario($datos)) {
                $this->redirect('admin/crudUsuarios');
            } else {
                $data['error'] = 'No se pudo actualizar el usuario';
                $data['usuario'] = $this->adminModel->getUsuarioById($id);
                $this->view('admin_editar_usuario', $data);
            }
        } else {
            $data['usuario'] = $this->adminModel->getUsuarioById($id);
            $this->view('admin_editar_usuario', $data);
        }
    }

    /**
     * Eliminar Usuario (Soft Delete)
     */
    public function eliminarUsuario($id) {
        // No eliminar físicamente, solo desactivar
        if ($this->adminModel->toggleEstadoUsuario($id)) {
            $this->redirect('admin/crudUsuarios');
        } else {
            $data['error'] = 'No se pudo eliminar el usuario';
            $this->view('admin_usuarios', $data);
        }
    }

    /**
     * Habilitar/Deshabilitar Usuario
     */
    public function toggleEstado($id) {
        if ($this->adminModel->toggleEstadoUsuario($id)) {
            $this->redirect('admin/crudUsuarios');
        } else {
            $data['error'] = 'Error al cambiar estado';
            $this->view('admin_usuarios', $data);
        }
    }

    /**
     * Gestión de Pagos
     */
    public function gestionarPagos() {
        $data['pagos'] = $this->adminModel->getTodosLosPagos();
        $this->view('admin_pagos', $data);
    }

    /**
     * Registrar Pago Manualmente
     */
    public function registrarPago($doctorId) {
        $mes = date('n');
        $anio = date('Y');
        
        if ($this->adminModel->registrarPago($doctorId, $mes, $anio)) {
            $this->redirect('admin/gestionarPagos');
        } else {
            $data['error'] = 'Error al registrar pago';
            $this->view('admin_pagos', $data);
        }
    }

    /**
     * Enviar Notificación de Pago (WhatsApp/Email)
     * Respuesta JSON para AJAX
     */
    public function enviarNotificacionPago($doctorId) {
        header('Content-Type: application/json');
        
        $doctor = $this->adminModel->getUsuarioById($doctorId);
        
        if (!$doctor) {
            echo json_encode(['success' => false, 'message' => 'Doctor no encontrado']);
            exit();
        }

        // Mensaje de notificación
        $mensaje = "🏥 System_Doc Notificación\n\n";
        $mensaje .= "Dr. {$doctor['nombres']} {$doctor['apellidos']},\n";
        $mensaje .= "Le recordamos que su pago mensual está pendiente.\n";
        $mensaje .= "Para evitar el bloqueo de su cuenta, por favor realice el pago.";
        
        // Aquí iría la integración con WhatsApp API
        $notificacionEnviada = $this->simularEnvioWhatsApp($doctor['telefono'], $mensaje);
        
        if ($notificacionEnviada) {
            // Incrementar contador
            $this->adminModel->incrementarNotificaciones($doctorId);
            
            echo json_encode([
                'success' => true,
                'message' => 'Notificación enviada exitosamente'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Error al enviar notificación'
            ]);
        }
    }

    /**
     * Simular envío WhatsApp (reemplazar con API real)
     */
    private function simularEnvioWhatsApp($telefono, $mensaje) {
        // Simulación - En producción usar API de Meta/WhatsApp
        error_log("WhatsApp enviado a $telefono: $mensaje");
        return true; // Siempre retorna true en simulación
    }

    /**
     * Bloquear/Desbloquear Doctor (Toggle)
     * Respuesta JSON para AJAX
     */
    public function toggleEstadoDoctor($id) {
        header('Content-Type: application/json');
        
        if ($this->adminModel->toggleEstadoUsuario($id)) {
            echo json_encode(['success' => true, 'message' => 'Estado actualizado']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar estado']);
        }
    }

    /**
     * Obtener sesiones activas para AJAX
     */
    public function getSesionesAjax() {
        header('Content-Type: application/json');
        
        $sesiones = $this->adminModel->getSesionesActivasTiempoReal();
        echo json_encode($sesiones);
    }

    /**
     * Obtener datos para gráficos
     */
    public function getEstadisticasAjax() {
        header('Content-Type: application/json');
        
        $doctorId = $_SESSION[SESSION_NAME]['id'] ?? 0;
        $tipo = $this->secureInput($_GET['tipo'] ?? 'mensual');
        
        $data = $this->adminModel->getDatosGraficos($doctorId, $tipo);
        echo json_encode($data);
    }

    /**
     * Subir foto de perfil
     */
    private function uploadFoto($file) {
        // Validar archivo
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            return null;
        }

        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            return null;
        }

        $uploadDir = PUBLIC_PATH . '/uploads/profile_photos/';
        
        // Crear directorio si no existe
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Generar nombre único
        $fileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '', $file['name']);
        $targetFile = $uploadDir . $fileName;
        
        // Mover archivo
        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            return $fileName;
        }
        
        return null;
    }

    /**
     * Exportar datos a CSV/Excel
     */
    public function exportarDatos($tipo = 'usuarios') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $tipo . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        switch ($tipo) {
            case 'usuarios':
                fputcsv($output, ['ID', 'Usuario', 'Rol', 'Nombre', 'Email', 'Estado']);
                $datos = $this->adminModel->getAllUsuarios();
                foreach ($datos as $row) {
                    fputcsv($output, [$row['id'], $row['username'], $row['rol'], $row['nombres'] . ' ' . $row['apellidos'], $row['email'], $row['estado']]);
                }
                break;
                
            case 'pagos':
                fputcsv($output, ['Doctor', 'Mes', 'Año', 'Monto', 'Estado', 'Fecha Pago']);
                $datos = $this->adminModel->getTodosLosPagos();
                foreach ($datos as $row) {
                    fputcsv($output, [$row['nombres'] . ' ' . $row['apellidos'], $row['mes'], $row['anio'], $row['monto'], $row['estado'], $row['fecha_pago']]);
                }
                break;
        }
        
        fclose($output);
        exit();
    }
}
?>