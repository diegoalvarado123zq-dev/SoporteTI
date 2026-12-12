<?php

declare(strict_types=1);

/** Autoload PSR-4 minimo para el prefijo App\. */
spl_autoload_register(static function (string $clase): void {
    $prefijo = 'App\\';
    if (!str_starts_with($clase, $prefijo)) {
        return;
    }
    $relativa = substr($clase, strlen($prefijo));
    $archivo = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relativa) . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});
