<?php
// =========================================
// INSTALADOR DE USUARIOS - System_Doc
// Ejecutar UNA VEZ para crear usuarios válidos
// =========================================

require_once 'config/database.php';

echo "<h2>🚀 Instalando Usuarios del Sistema...</h2>";

try {
    // Conectar a BD
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Borrar usuarios viejos
    $pdo->exec("DELETE FROM usuarios WHERE username IN ('admin', 'doctor', 'secre')");
    $pdo->exec("DELETE FROM asignaciones_secretaria");
    echo "✅ Usuarios antiguos borrados<br>";
    
    // Contraseña común (puedes cambiarla aquí)
    $password = '123456';
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Preparar inserción
    $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, rol, nombres, apellidos, email, foto_perfil, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Crear Super Admin
    $stmt->execute(['admin', $hash, 'super_admin', 'Super', 'Admin', 'admin@systemdoc.sv', 'default.png', 'activo']);
    echo "✅ Super Admin creado: <b>admin</b> / <b>123456</b><br>";
    
    // Crear Doctor
    $stmt->execute(['doctor', $hash, 'doctor', 'Doctor', 'Prueba', 'doctor@systemdoc.sv', 'default.png', 'activo']);
    echo "✅ Doctor creado: <b>doctor</b> / <b>123456</b><br>";
    
    // Crear Secretaria
    $stmt->execute(['secre', $hash, 'secretaria', 'Secretaria', 'Prueba', 'secre@systemdoc.sv', 'default.png', 'activo']);
    echo "✅ Secretaria creada: <b>secre</b> / <b>123456</b><br>";
    
    // Asignar secretaria al doctor
    $pdo->exec("INSERT INTO asignaciones_secretaria (secretaria_id, doctor_id, activa) VALUES 
               ((SELECT id FROM usuarios WHERE username='secre'), 
                (SELECT id FROM usuarios WHERE username='doctor'), 1)");
    echo "✅ Secretaria asignada al doctor<br>";
    
    echo "<hr>";
    echo "<h3>🎉 ¡INSTALACIÓN COMPLETA!</h3>";
    echo "<p><strong>Contraseña para TODOS los usuarios: <span style='color:green;'>123456</span></strong></p>";
    echo "<p>Haz clic para ir al login: <a href='http://localhost/system_doc'>http://localhost/system_doc</a></p>";
    
} catch(PDOException $e) {
    echo "❌ ERROR: " . $e->getMessage();
}
?>