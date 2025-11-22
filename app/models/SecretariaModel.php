<?php
class SecretariaModel extends Model {
    public function getDoctorAsignado($secretariaId) {
        $this->query("
            SELECT u.* FROM usuarios u 
            JOIN asignaciones_secretaria a ON u.id = a.doctor_id 
            WHERE a.secretaria_id = :id AND a.activa = 1
        ");
        $this->bind(':id', $secretariaId);
        return $this->single();
    }

    public function getDoctorAsignadoId($secretariaId) {
        $doctor = $this->getDoctorAsignado($secretariaId);
        return $doctor['id'];
    }

    public function getCitasHoy($secretariaId) {
        $doctorId = $this->getDoctorAsignadoId($secretariaId);
        $this->query("SELECT * FROM citas WHERE doctor_id = :id AND fecha = CURDATE() ORDER BY hora");
        $this->bind(':id', $doctorId);
        return $this->resultSet();
    }

    public function getPacientes($secretariaId) {
        $doctorId = $this->getDoctorAsignadoId($secretariaId);
        $this->query("SELECT * FROM pacientes WHERE registrado_por IN (SELECT doctor_id FROM asignaciones_secretaria WHERE secretaria_id = :id)");
        $this->bind(':id', $secretariaId);
        return $this->resultSet();
    }

    public function crearPaciente($datos) {
        $this->query("
            INSERT INTO pacientes (nombres, apellidos, dui, telefono, email, fecha_nacimiento, sexo, direccion, registrado_por) 
            VALUES (:nombres, :apellidos, :dui, :telefono, :email, :fnac, :sexo, :direccion, :registrado)
        ");
        $this->bind(':nombres', $datos['nombres']);
        $this->bind(':apellidos', $datos['apellidos']);
        $this->bind(':dui', $datos['dui']);
        $this->bind(':telefono', $datos['telefono']);
        $this->bind(':email', $datos['email']);
        $this->bind(':fnac', $datos['fecha_nacimiento']);
        $this->bind(':sexo', $datos['sexo']);
        $this->bind(':direccion', $datos['direccion']);
        $this->bind(':registrado', $this->getDoctorAsignadoId($datos['secretaria_id']));
        $this->execute();
        
        return $this->lastInsertId();
    }

    public function editarPaciente($datos) {
        $this->query("
            UPDATE pacientes SET nombres = :nombres, apellidos = :apellidos, dui = :dui, 
            telefono = :telefono, email = :email, fecha_nacimiento = :fnac, sexo = :sexo, direccion = :direccion 
            WHERE id = :id
        ");
        $this->bind(':nombres', $datos['nombres']);
        $this->bind(':apellidos', $datos['apellidos']);
        $this->bind(':dui', $datos['dui']);
        $this->bind(':telefono', $datos['telefono']);
        $this->bind(':email', $datos['email']);
        $this->bind(':fnac', $datos['fecha_nacimiento']);
        $this->bind(':sexo', $datos['sexo']);
        $this->bind(':direccion', $datos['direccion']);
        $this->bind(':id', $datos['id']);
        return $this->execute();
    }

    public function eliminarPaciente($id) {
        $this->query("DELETE FROM pacientes WHERE id = :id");
        $this->bind(':id', $id);
        return $this->execute();
    }

    public function registrarBitacora($userId, $accion, $descripcion) {
        $this->query("INSERT INTO bitacora_enfermera (enfermera_id, accion, descripcion, ip_address) VALUES (:id, :accion, :desc, :ip)");
        $this->bind(':id', $userId);
        $this->bind(':accion', $accion);
        $this->bind(':desc', $descripcion);
        $this->bind(':ip', $_SERVER['REMOTE_ADDR']);
        $this->execute();
    }

    public function crearCita($datos) {
        $estado = $datos['es_urgente'] ? 'urgente' : 'programada';
        
        $this->query("
            INSERT INTO citas (paciente_id, doctor_id, secretaria_id, fecha, hora, motivo, estado, nota_urgencia) 
            VALUES (:paciente, :doctor, :secretaria, :fecha, :hora, :motivo, :estado, :nota)
        ");
        $this->bind(':paciente', $datos['paciente_id']);
        $this->bind(':doctor', $datos['doctor_id']);
        $this->bind(':secretaria', $datos['secretaria_id']);
        $this->bind(':fecha', $datos['fecha']);
        $this->bind(':hora', $datos['hora']);
        $this->bind(':motivo', $datos['motivo']);
        $this->bind(':estado', $estado);
        $this->bind(':nota', $datos['nota_urgencia']);
        $this->execute();
        
        return $this->lastInsertId();
    }

    public function enviarNotificacionWhatsApp($citaId) {
        // Obtener datos de la cita
        $this->query("
            SELECT c.*, p.nombres as p_nombre, p.apellidos as p_apellido, p.telefono as p_telefono,
                   d.nombres as d_nombre, d.apellidos as d_apellido, d.telefono as d_telefono
            FROM citas c
            JOIN pacientes p ON c.paciente_id = p.id
            JOIN usuarios d ON c.doctor_id = d.id
            WHERE c.id = :id
        ");
        $this->bind(':id', $citaId);
        $cita = $this->single();
        
        if (!$cita) return false;

        // Mensaje para el doctor
        $mensajeDoctor = "🏥 *System_Doc Notificación*\n\nDr. {$cita['d_nombre']}, tiene una nueva cita programada:\n\n";
        $mensajeDoctor .= "📅 Fecha: {$cita['fecha']}\n";
        $mensajeDoctor .= "🕐 Hora: {$cita['hora']}\n";
        $mensajeDoctor .= "👤 Paciente: {$cita['p_nombre']} {$cita['p_apellido']}\n";
        $mensajeDoctor .= "📱 Tel: {$cita['p_telefono']}\n";
        $mensajeDoctor .= "📝 Motivo: {$cita['motivo']}";
        
        // Enviar por API de WhatsApp (Meta)
        $this->enviarWhatsApp($cita['d_telefono'], $mensajeDoctor);
        
        // Mensaje para el paciente
        $mensajePaciente = "🏥 *System_Doc - Confirmación de Cita*\n\n";
        $mensajePaciente .= "Hola {$cita['p_nombre']}, su cita está confirmada:\n\n";
        $mensajePaciente .= "👨‍⚕️ Dr. {$cita['d_nombre']} {$cita['d_apellido']}\n";
        $mensajePaciente .= "📅 Fecha: {$cita['fecha']}\n";
        $mensajePaciente .= "🕐 Hora: {$cita['hora']}\n";
        $mensajePaciente .= "🏥 Por favor llegue 15 minutos antes.";
        
        $this->enviarWhatsApp($cita['p_telefono'], $mensajePaciente);
    }

    public function enviarNotificacionUrgente($citaId) {
        // Similar a enviarNotificacionWhatsApp pero con mensaje de urgencia
        // Código específico para urgencias...
    }

    private function enviarWhatsApp($telefono, $mensaje) {
        // Implementación de la API de WhatsApp Business
        $url = "https://graph.facebook.com/v18.0/" . WHATSAPP_PHONE_ID . "/messages";
        $data = [
            'messaging_product' => 'whatsapp',
            'to' => $telefono,
            'type' => 'text',
            'text' => ['body' => $mensaje]
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . WHATSAPP_TOKEN,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch);
        curl_close($ch);
    }

    public function generarFacturaElectronica($datos) {
        // Generar número de factura según normativa de Hacienda SV
        $numeroFactura = 'FE-' . date('Y') . '-' . str_pad($this->getNextFacturaNumber(), 8, '0', STR_PAD_LEFT);
        
        $this->query("
            INSERT INTO facturas_electronicas (cita_id, paciente_id, doctor_id, numero_factura, monto_total, iva, total_pagar) 
            VALUES (:cita, :paciente, :doctor, :numero, :monto, :iva, :total)
        ");
        // ... resto de la implementación
    }
}
?>