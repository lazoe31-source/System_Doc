<?php
// Rutas del sistema
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOADS_PATH', PUBLIC_PATH . '/uploads');

// URLs
define('BASE_URL', 'http://localhost/system_doc');
define('CSS_URL', BASE_URL . '/public/css');
define('JS_URL', BASE_URL . '/public/js');
define('IMG_URL', BASE_URL . '/public/img');
define('UPLOADS_URL', BASE_URL . '/public/uploads');

// Roles
define('ROL_SUPER_ADMIN', 'super_admin');
define('ROL_DOCTOR', 'doctor');
define('ROL_SECRETARIA', 'secretaria');
?>