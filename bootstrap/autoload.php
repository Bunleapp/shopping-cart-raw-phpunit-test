<?php

/**
 * Class loader written in raw PHP (replaces Composer's vendor/autoload.php).
 *
 * "App\Cart" -> src/Cart.php
 */

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../src/'
          . str_replace('App\\', '', $class) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
