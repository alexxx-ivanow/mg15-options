<?php

spl_autoload_register(function ($class) {
    if (!str_starts_with($class, "Mg15\\Options")) {
        return;
    }

    $path = str_replace("Mg15\\Options", "", $class);
    $path = str_replace("\\", "/", $path);

    $file = __DIR__ . "/lib/classes/" . $path . ".php";

    if (file_exists($file)) {
        require_once $file;
    }
});