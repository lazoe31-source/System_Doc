<?php
class AdminModel extends Model {
    
    /**
     * Obtener total de doctores
     */
    public function getTotalDoctores() {
        $this->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'doctor'");
        return $this->single()['total'];
    }

    /**
     * Obtener total de secretarias
     */
    public function getTotalSecretarias() {
        $this->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'secretaria'");
        return $this->single()['total'];
    }

    /**
     * Obtener doctores activos
     */
    public function getDoctoresActivos() {
        $this->query("SELECT * FROM usuarios WHERE rol = 'doctor' AND estado = 'activo'");
        return $this->resultSet();
    }

    /**
     * Obtener doctores morosos (con pagos atrasados)
     */
    public function getDoctoresMorosos() {
        $this->query("
            SELECT u.*, DATEDIFF(NOW(), DATE_FORMAT(CONCAT(pd.anio, '-', LPAD(pd.mes, 2, '0'), '-01'), '%Y-%m-%d')) as dias_atraso
            FROM usuarios u 
            JOIN pagos_doctor pd ON u.id = pd.doctor_id 
            WHERE u.rol = 'doctor' AND pd.estado = 'pendiente' 
            HAVING dias_atraso > 0
        ");
        return $this->resultSet();
    }

    /**
     * Obtener todos los pagos pendientes o atrasados
     */
    public function getPagosPendientes() {
        $this->query("
            SELECT pd.*, u.nombres, u.apellidos, u.telefono 
            FROM pagos_doctor pd 
            JOIN usuarios u ON pd.doctor_id = u.id 
            WHERE pd.estado != 'pagado'
            ORDER BY pd.fecha_pago ASC
        ");
        return $this->resultSet();
    }

    /**
     * Obtener sesiones activas en tiempo real
     */
    public function getSesionesActivasTiempoReal() {
        $this->query("
            SELECT u.id, u.nombres, u.apellidos, u.rol, s.fecha_ultima_actividad 
            FROM sesiones_activas s 
            JOIN usuarios u ON s.usuario_id = u.id 
            WHERE s.activa = 1 AND s.fecha_ultima_actividad > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            ORDER BY s.fecha_ultima_actividad DESC
        ");
        return $this->resultSet();
    }

    /**
     * Obtener ingresos del mes actual
     */
    public function getIngresosMensuales() {
        $this->query("SELECT IFNULL(SUM(monto), 0) as total FROM pagos_doctor WHERE estado = 'pagado' AND anio = YEAR(NOW()) AND mes = MONTH(NOW())");
        return $this->single()['total'];
    }

    /**
     * Obtener TODOS los usuarios para CRUD
     */
    public function getAllUsuarios() {
        $this->query("
            SELECT u.*, 
                   (SELECT COUNT(*) FROM asignaciones_secretaria WHERE doctor_id = u.id AND activa = 1) as secretarias_asignadas
            FROM usuarios u
            ORDER BY u.rol, u.nombres
        ");
        return $this->resultSet();
    }

    /**
     * Crear nuevo usuario
     */
    public function crearUsuario($datos) {
        $this->query("
            INSERT INTO usuarios (username, password, rol, nombres, apellidos, email, telefono, foto_perfil) 
            VALUES (:username, :password, :rol, :nombres, :apellidos, :email, :telefono, :foto)
        ");
        $this->bind(':username', $datos['username']);
        $this->bind(':password', $datos['password']);
        $this->bind(':rol', $datos['rol']);
        $this->bind(':nombres', $datos['nombres']);
        $this->bind(':apellidos', $datos['apellidos']);
        $this->bind(':email', $datos['email']);
        $this->bind(':telefono', $datos['telefono']);
        $this->bind(':foto', $datos['foto_perfil'] ?? null);
        
        return $this->execute();
    }

    /**
     * Obtener usuario por ID
     */
    public function getUsuarioById($id) {
        $this->query("SELECT * FROM usuarios WHERE id = :id");
        $this->bind(':id', $id);
        return $this->single();
    }

    /**
     * Actualizar usuario
     */
    public function actualizarUsuario($datos) {
        $sql = "UPDATE usuarios SET nombres = :nombres, apellidos = :apellidos, email = :email, telefono = :telefono, estado = :estado";
        
        if (isset($datos['password'])) {
            $sql .= ", password = :password";
        }
        if (isset($datos['foto_perfil'])) {
            $sql .= ", foto_perfil = :foto";
        }
        
        $sql .= " WHERE id = :id";
        
        $this->query($sql);
        $this->bind(':nombres', $datos['nombres']);
        $this->bind(':apellidos', $datos['apellidos']);
        $this->bind(':email', $datos['email']);
        $this->bind(':telefono', $datos['telefono']);
        $this->bind(':estado', $datos['estado']);
        $this->bind(':id', $datos['id']);
        
        if (isset($datos['password'])) {
            $this->bind(':password', $datos['password']);
        }
        if (isset($datos['foto_perfil'])) {
            $this->bind(':foto', $datos['foto_perfil']);
        }
        
        return $this->execute();
    }

    /**
     * Alternar estado activo/inactivo/bloqueado
     */
    public function toggleEstadoUsuario($id) {
        $this->query("UPDATE usuarios SET estado = CASE 
                      WHEN estado = 'activo' THEN 'inactivo' 
                      WHEN estado = 'inactivo' THEN 'activo' 
                      ELSE 'activo' 
                      END WHERE id = :id");
        $this->bind(':id', $id);
        return $this->execute();
    }

    /**
     * Registrar pago manual
     */
    public function registrarPago($doctorId, $mes, $anio) {
        $this->query("
            INSERT INTO pagos_doctor (doctor_id, monto, mes, anio, fecha_pago, estado) 
            VALUES (:doctor, 50.00, :mes, :anio, NOW(), 'pagado')
            ON DUPLICATE KEY UPDATE fecha_pago = NOW(), estado = 'pagado'
        ");
        $this->bind(':doctor', $doctorId);
        $this->bind(':mes', $mes);
        $this->bind(':anio', $anio);
        
        return $this->execute();
    }

    /**
     * Incrementar contador de notificaciones enviadas
     */
    public function incrementarNotificaciones($doctorId) {
        $this->query("UPDATE pagos_doctor SET notificaciones_enviadas = notificaciones_enviadas + 1 WHERE doctor_id = :id AND estado != 'pagado'");
        $this->bind(':id', $doctorId);
        return $this->execute();
    }

    /**
     * Obtener todos los pagos para gestión
     */
    public function getTodosLosPagos() {
        $this->query("
            SELECT pd.*, u.nombres, u.apellidos, u.username 
            FROM pagos_doctor pd 
            JOIN usuarios u ON pd.doctor_id = u.id
            ORDER BY pd.anio DESC, pd.mes DESC
        ");
        return $this->resultSet();
    }

    /**
     * Obtener estadísticas para gráficos (si aplica)
     */
    public function getDatosGraficos($doctorId, $tipo) {
        // Implementación básica - adaptar según necesidad
        return [];
    }
}
?>