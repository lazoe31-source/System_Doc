<?php
// ✅ INICIAR SESIÓN ANTES DE TODO
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'config/constants.php';

// ✅ DEFINIR BASE_URL SI NO EXISTE
if (!defined('BASE_URL')) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    define('BASE_URL', $protocol . "://" . $_SERVER['HTTP_HOST'] . '/system_doc');
}

// ✅ AUTOLOAD DEFENSIVO
spl_autoload_register(function($class) {
    $paths = ['core/', 'app/controllers/', 'app/models/'];
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
    // Si no encuentra la clase, lanzar error silencioso
    error_log("Clase no encontrada: $class");
});

// ✅ MANEJADOR DE ERRORES AMIGABLE
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $errorMsg = "<div style='background:#dc3545;color:white;padding:20px;border-radius:10px;font-family:Arial;'>";
    $errorMsg .= "<h3>⚠️ Error de Sistema</h3>";
    $errorMsg .= "<p><strong>Error:</strong> $errstr</p>";
    $errorMsg .= "<p><strong>Archivo:</strong> " . basename($errfile) . "</p>";
    $errorMsg .= "<p><strong>Línea:</strong> $errline</p>";
    $errorMsg .= "<hr><small>Modo desarrollo - Desactive en producción</small>";
    $errorMsg .= "</div>";
    die($errorMsg);
});

$app = new App();
?>