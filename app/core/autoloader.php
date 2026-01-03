<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/ErrorHandler.php';

ErrorHandler::register();

spl_autoload_register(function ($class_name) {
    // Define the base directories for class lookup
    $directories = [
        __DIR__ . '/../controllers/',
        __DIR__ . '/../models/',
        __DIR__ . '/../core/'
    ];

    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
