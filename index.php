<?php

declare(strict_types=1);

/**
 * Entrada principal del proyecto.
 * Redirige al front controller real en public/ sin cambiar la URL visible.
 */

$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$base = rtrim(str_replace('/index.php', '', $script), '/');
$destino = $base . '/public/index.php';

require __DIR__ . '/public/index.php';
