<?php
class AuthModel extends Model {
    public function login($username, $password) {
    // ✅ SOLUCIÓN: Usar parámetros DIFERENTES aunque el valor sea el mismo
    $this->query("SELECT * FROM usuarios WHERE username = :username OR email = :email");
    $this->bind(':username', $username);
    $this->bind(':email', $username); // Mismo valor, parámetro diferente
    
    $user = $this->single();
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}

    public function registrarAcceso($userId) {
        $this->query("UPDATE usuarios SET fecha_ultimo_acceso = NOW(), ip_ultimo_acceso = :ip WHERE id = :id");
        $this->bind(':ip', $_SERVER['REMOTE_ADDR']);
        $this->bind(':id', $userId);
        $this->execute();
        
        // Registrar sesión activa
        $token = bin2hex(random_bytes(32));
        $this->query("INSERT INTO sesiones_activas (usuario_id, token, ip_address) VALUES (:id, :token, :ip)");
        $this->bind(':id', $userId);
        $this->bind(':token', $token);
        $this->bind(':ip', $_SERVER['REMOTE_ADDR']);
        $this->execute();
    }
}
?>