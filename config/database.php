<?php
// Configuración de Base de Datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'system_doc');

// Seguridad
define('HASH_PASSWORD', PASSWORD_BCRYPT);
define('SESSION_NAME', 'SYSTEM_DOC_SESSION');
define('SESSION_LIFETIME', 3600); // 1 hora

// WhatsApp API (Configuración - Usar API oficial de Meta)
define('WHATSAPP_TOKEN', 'TU_TOKEN_WHATSAPP');
define('WHATSAPP_PHONE_ID', 'TU_PHONE_ID');

// Hacienda API
define('HACIENDA_API_URL', 'https://api.hacienda.gob.sv/facturacion');
define('HACIENDA_API_KEY', 'TU_API_KEY');
?>