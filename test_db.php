<?php
require_once 'config/database.php';
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $stmt = $pdo->query("SELECT username, rol, estado FROM usuarios");
    echo "<h2>✅ USUARIOS EN BD:</h2>";
    foreach($stmt as $row) {
        echo "Usuario: {$row['username']} | Rol: {$row['rol']} | Estado: {$row['estado']}<br>";
    }
} catch(PDOException $e) {
    echo "❌ ERROR: " . $e->getMessage();
}