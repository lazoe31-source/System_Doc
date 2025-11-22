<?php
class Controller {
    // ✅ SIN CONSTRUCTOR PARA EVITAR CONFLICTOS
    public function __construct() {
        // Constructor vacío intencionalmente
    }

    protected function view($view, $data = []) {
        // ✅ VERIFICAR CONSTANTES ANTES DE USARLAS
        if (!defined('CSS_URL')) {
            define('CSS_URL', BASE_URL . '/public/css');
            define('JS_URL', BASE_URL . '/public/js');
            define('IMG_URL', BASE_URL . '/public/img');
            define('UPLOADS_URL', BASE_URL . '/public/uploads');
        }
        
        extract($data);
        require_once APP_PATH . '/views/layout/header.php';
        require_once APP_PATH . '/views/layout/sidebar.php';
        require_once APP_PATH . '/views/' . $view . '.php';
        require_once APP_PATH . '/views/layout/footer.php';
    }

    protected function model($model) {
        require_once APP_PATH . '/models/' . $model . 'Model.php';
        $modelClass = $model . 'Model';
        return new $modelClass();
    }

    protected function redirect($url) {
        header('Location: ' . BASE_URL . '/' . $url);
        exit();
    }

    protected function jsonResponse($data) {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    protected function secureInput($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}
?>