<?php
class DoctorController extends Controller {
    private $doctorModel;
    private $authController;

    public function __construct() {
        // ELIMINAR parent::__construct();
        $this->authController = new AuthController();
        $this->authController->verificarRol([ROL_DOCTOR, ROL_SUPER_ADMIN]);
        $this->doctorModel = $this->model('Doctor');
    }

    public function dashboard() {
        $doctorId = $_SESSION[SESSION_NAME]['id'];
        
        // Verificar estado de pago
        $estadoPago = $this->doctorModel->verificarEstadoPago($doctorId);
        if ($estadoPago === 'BLOQUEADO') {
            session_destroy();
            die('Su cuenta ha sido bloqueada por falta de pago.');
        }

        $data = [
            'estadisticas' => $this->doctorModel->getEstadisticas($doctorId),
            'citas_hoy' => $this->doctorModel->getCitasHoy($doctorId),
            'ingresos_hoy' => $this->doctorModel->getIngresosHoy($doctorId),
            'bitacora' => $this->doctorModel->getBitacoraEnfermera($doctorId),
            'estado_pago' => $estadoPago,
            'pacientes_activos' => $this->doctorModel->getPacientesActivos($doctorId)
        ];
        
        $this->view('doctor_dashboard', $data);
    }

    public function pacientes() {
        $doctorId = $_SESSION[SESSION_NAME]['id'];
        $data['pacientes'] = $this->doctorModel->getPacientes($doctorId);
        $this->view('doctor_pacientes', $data);
    }

    public function verPaciente($id) {
        $data['paciente'] = $this->doctorModel->getPacienteById($id);
        $data['historial'] = $this->doctorModel->getHistorialPaciente($id);
        $this->view('doctor_ver_paciente', $data);
    }

    public function estadisticas() {
        $doctorId = $_SESSION[SESSION_NAME]['id'];
        $data['stats'] = $this->doctorModel->getEstadisticasDetalladas($doctorId);
        $this->view('doctor_estadisticas', $data);
    }

    public function getEstadisticasAjax() {
        $doctorId = $_SESSION[SESSION_NAME]['id'];
        $tipo = $this->secureInput($_GET['tipo']);
        $data = $this->doctorModel->getDatosGraficos($doctorId, $tipo);
        $this->jsonResponse($data);
    }

    public function bitacoraCompleta() {
        $doctorId = $_SESSION[SESSION_NAME]['id'];
        $data['bitacora'] = $this->doctorModel->getBitacoraCompleta($doctorId);
        $this->view('doctor_bitacora', $data);
    }

    public function controlEnfermera() {
        $doctorId = $_SESSION[SESSION_NAME]['id'];
        $data['enfermeras'] = $this->doctorModel->getEnfermerasAsignadas($doctorId);
        $this->view('doctor_control_enfermera', $data);
    }

    public function toggleCamaraEnfermera($enfermeraId) {
        // Lógica para activar/desactivar cámara
        $this->doctorModel->registrarAccionCamara($enfermeraId);
        $this->redirect('doctor/controlEnfermera');
    }
}
?>