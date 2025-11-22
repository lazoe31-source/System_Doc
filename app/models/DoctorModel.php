<?php
class DoctorModel extends Model {
    public function verificarEstadoPago($doctorId) {
        $this->query("CALL sp_verificar_pago_doctor(:doctor)");
        $this->bind(':doctor', $doctorId);
        return $this->single()['resultado'];
    }

    public function getEstadisticas($doctorId) {
        $this->query("
            SELECT 
                (SELECT COUNT(*) FROM citas WHERE doctor_id = :id AND fecha = CURDATE()) as citas_hoy,
                (SELECT COUNT(*) FROM pacientes WHERE registrado_por = :id2) as total_pacientes,
                (SELECT COUNT(*) FROM ingresos_hospital WHERE doctor_id = :id3 AND estado = 'activo') as pacientes_hospitalizados,
                (SELECT IFNULL(SUM(ingresos), 0) FROM estadisticas_consultas WHERE doctor_id = :id4 AND fecha = CURDATE()) as ingresos_hoy
        ");
        $this->bind(':id', $doctorId);
        $this->bind(':id2', $doctorId);
        $this->bind(':id3', $doctorId);
        $this->bind(':id4', $doctorId);
        return $this->single();
    }

    public function getCitasHoy($doctorId) {
        $this->query("SELECT * FROM citas WHERE doctor_id = :id AND fecha = CURDATE() ORDER BY hora");
        $this->bind(':id', $doctorId);
        return $this->resultSet();
    }

    public function getIngresosHoy($doctorId) {
        $this->query("SELECT IFNULL(SUM(ingresos), 0) as total FROM estadisticas_consultas WHERE doctor_id = :id AND fecha = CURDATE()");
        $this->bind(':id', $doctorId);
        return $this->single()['total'];
    }

    public function getBitacoraEnfermera($doctorId) {
        $this->query("
            SELECT b.*, u.nombres, u.apellidos 
            FROM bitacora_enfermera b 
            JOIN usuarios u ON b.enfermera_id = u.id 
            WHERE b.enfermera_id IN (SELECT secretaria_id FROM asignaciones_secretaria WHERE doctor_id = :doctor)
            ORDER BY b.fecha_accion DESC LIMIT 50
        ");
        $this->bind(':doctor', $doctorId);
        return $this->resultSet();
    }

    public function getPacientesActivos($doctorId) {
        $this->query("
            SELECT p.*, ih.hospital_nombre, ih.motivo_ingreso 
            FROM ingresos_hospital ih 
            JOIN pacientes p ON ih.paciente_id = p.id 
            WHERE ih.doctor_id = :id AND ih.estado = 'activo'
        ");
        $this->bind(':id', $doctorId);
        return $this->resultSet();
    }

    public function getDatosGraficos($doctorId, $tipo) {
        switch ($tipo) {
            case 'semanal':
                $sql = "SELECT DATE(fecha) as label, SUM(cantidad_pacientes) as pacientes, SUM(ingresos) as ingresos 
                        FROM estadisticas_consultas 
                        WHERE doctor_id = :id AND fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                        GROUP BY DATE(fecha)";
                break;
            case 'mensual':
                $sql = "SELECT DATE_FORMAT(fecha, '%Y-%m') as label, SUM(cantidad_pacientes) as pacientes, SUM(ingresos) as ingresos 
                        FROM estadisticas_consultas 
                        WHERE doctor_id = :id AND fecha >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) 
                        GROUP BY DATE_FORMAT(fecha, '%Y-%m')";
                break;
            case 'anual':
                $sql = "SELECT YEAR(fecha) as label, SUM(cantidad_pacientes) as pacientes, SUM(ingresos) as ingresos 
                        FROM estadisticas_consultas 
                        WHERE doctor_id = :id AND fecha >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR) 
                        GROUP BY YEAR(fecha)";
                break;
        }
        
        $this->query($sql);
        $this->bind(':id', $doctorId);
        return $this->resultSet();
    }

    public function getEnfermerasAsignadas($doctorId) {
        $this->query("
            SELECT u.*, s.fecha_ultima_actividad 
            FROM asignaciones_secretaria a 
            JOIN usuarios u ON a.secretaria_id = u.id 
            LEFT JOIN sesiones_activas s ON u.id = s.usuario_id 
            WHERE a.doctor_id = :id AND a.activa = 1
        ");
        $this->bind(':id', $doctorId);
        return $this->resultSet();
    }

    public function registrarAccionCamara($enfermeraId) {
        $this->query("INSERT INTO bitacora_enfermera (enfermera_id, accion, descripcion) VALUES (:id, 'activar_camara', 'Control de cámara activado')");
        $this->bind(':id', $enfermeraId);
        $this->execute();
    }
}
?>