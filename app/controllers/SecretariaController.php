<?php
class SecretariaController extends Controller {
    private $secretariaModel;
    private $authController;

    public function __construct() {
        //parent::__construct();
        $this->authController = new AuthController();
        $this->authController->verificarRol([ROL_SECRETARIA]);
        $this->secretariaModel = $this->model('Secretaria');
    }

    public function dashboard() {
        $secretariaId = $_SESSION[SESSION_NAME]['id'];
        $data['doctor'] = $this->secretariaModel->getDoctorAsignado($secretariaId);
        $data['citas_hoy'] = $this->secretariaModel->getCitasHoy($secretariaId);
        $this->view('secretaria_dashboard', $data);
    }

    public function pacientes() {
        $secretariaId = $_SESSION[SESSION_NAME]['id'];
        $data['pacientes'] = $this->secretariaModel->getPacientes($secretariaId);
        $this->view('secretaria_pacientes', $data);
    }

    public function crearPaciente() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'nombres' => $this->secureInput($_POST['nombres']),
                'apellidos' => $this->secureInput($_POST['apellidos']),
                'dui' => $this->secureInput($_POST['dui']),
                'telefono' => $this->secureInput($_POST['telefono']),
                'email' => $this->secureInput($_POST['email']),
                'fecha_nacimiento' => $this->secureInput($_POST['fecha_nacimiento']),
                'sexo' => $this->secureInput($_POST['sexo']),
                'direccion' => $this->secureInput($_POST['direccion']),
                'secretaria_id' => $_SESSION[SESSION_NAME]['id']
            ];

            $pacienteId = $this->secretariaModel->crearPaciente($datos);
            
            // Registrar en bitácora
            $this->secretariaModel->registrarBitacora(
                $_SESSION[SESSION_NAME]['id'], 
                'crear_paciente', 
                "Paciente ID: $pacienteId"
            );

            $this->redirect('secretaria/pacientes');
        }
        $this->view('secretaria_crear_paciente');
    }

    public function editarPaciente($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'id' => $id,
                'nombres' => $this->secureInput($_POST['nombres']),
                'apellidos' => $this->secureInput($_POST['apellidos']),
                'dui' => $this->secureInput($_POST['dui']),
                'telefono' => $this->secureInput($_POST['telefono']),
                'email' => $this->secureInput($_POST['email']),
                'fecha_nacimiento' => $this->secureInput($_POST['fecha_nacimiento']),
                'sexo' => $this->secureInput($_POST['sexo']),
                'direccion' => $this->secureInput($_POST['direccion'])
            ];

            $this->secretariaModel->editarPaciente($datos);
            
            // Registrar en bitácora
            $this->secretariaModel->registrarBitacora(
                $_SESSION[SESSION_NAME]['id'], 
                'editar_paciente', 
                "Paciente ID: $id"
            );

            $this->redirect('secretaria/pacientes');
        }

        $data['paciente'] = $this->secretariaModel->getPacienteById($id);
        $this->view('secretaria_editar_paciente', $data);
    }

    public function eliminarPaciente($id) {
        $this->secretariaModel->eliminarPaciente($id);
        
        // Registrar en bitácora
        $this->secretariaModel->registrarBitacora(
            $_SESSION[SESSION_NAME]['id'], 
            'eliminar_paciente', 
            "Paciente ID: $id"
        );

        $this->redirect('secretaria/pacientes');
    }

    public function citas() {
        $secretariaId = $_SESSION[SESSION_NAME]['id'];
        $data['citas'] = $this->secretariaModel->getCitas($secretariaId);
        $data['pacientes'] = $this->secretariaModel->getPacientes($secretariaId);
        $this->view('secretaria_citas', $data);
    }

    public function crearCita() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'paciente_id' => $this->secureInput($_POST['paciente_id']),
                'doctor_id' => $this->secretariaModel->getDoctorAsignadoId($_SESSION[SESSION_NAME]['id']),
                'secretaria_id' => $_SESSION[SESSION_NAME]['id'],
                'fecha' => $this->secureInput($_POST['fecha']),
                'hora' => $this->secureInput($_POST['hora']),
                'motivo' => $this->secureInput($_POST['motivo']),
                'es_urgente' => isset($_POST['es_urgente']) ? 1 : 0,
                'nota_urgencia' => $this->secureInput($_POST['nota_urgencia'] ?? '')
            ];

            $citaId = $this->secretariaModel->crearCita($datos);
            
            // Enviar notificación WhatsApp
            $this->secretariaModel->enviarNotificacionWhatsApp($citaId);
            
            // Si es urgente, notificación especial
            if ($datos['es_urgente']) {
                $this->secretariaModel->enviarNotificacionUrgente($citaId);
            }

            $this->redirect('secretaria/citas');
        }
        $this->view('secretaria_crear_cita');
    }

    public function facturarCita($citaId) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'cita_id' => $citaId,
                'monto' => $this->secureInput($_POST['monto']),
                'iva' => $this->secureInput($_POST['iva'])
            ];
            
            $facturaId = $this->secretariaModel->generarFacturaElectronica($datos);
            
            // Enviar a Hacienda
            $this->secretariaModel->enviarFacturaHacienda($facturaId);
            
            // Enviar por correo al paciente
            $this->secretariaModel->enviarFacturaCorreo($facturaId);
            
            $this->redirect('secretaria/citas');
        }
    }
}
?>