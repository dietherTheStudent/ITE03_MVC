<?php
namespace App\Controllers;

abstract class Controller {
    
    protected function render($viewName, $data = []) {
        // 1. Extract the data array into variables
        extract($data);

        // 2. Start capturing the output
        ob_start();
        
        // 3. Load the specific view file
        include __DIR__ . "/../../views/{$viewName}.php";
        
        // 4. Save the view content and stop capturing
        $content = ob_get_clean();

        // 5. Load the master layout (which uses $content)
        include __DIR__ . "/../../views/layouts/main.php";
    }
}