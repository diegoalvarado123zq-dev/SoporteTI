<?php

declare(strict_types=1);

/**
 * Ejemplo de configuracion. Copiar a config/config.php y ajustar valores reales.
 * config/config.php esta ignorado por Git: nunca versionar credenciales.
 */
return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'tickets',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    // Clave exigida por el encabezado X-API-Key en cada peticion a /api/*
    'api_key' => 'cambiar-esta-clave-segura',

    // Zona horaria usada para fecha de creacion y calculo de SLA
    'timezone' => 'America/Lima',
];
