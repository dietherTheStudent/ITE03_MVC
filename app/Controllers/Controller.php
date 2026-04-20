<?php
namespace App\Controllers;

abstract class Controller {
    
    protected function render($viewName, $data = []) {
        extract($data);
        ob_start();
        include __DIR__ . "/../Views/{$viewName}.php";
        $content = ob_get_clean();
        include __DIR__ . "/../Views/layouts/main.php";
    }
}