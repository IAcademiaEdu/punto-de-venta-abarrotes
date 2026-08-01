<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => 'localhost',
        'name' => 'inventario_abarrotes',
        'user' => 'USUARIO_MYSQL',
        'pass' => 'CONTRASENA_MYSQL',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'Abarrotes Control',
        'base_url' => 'https://inventario.tudominio.com',
        'timezone' => 'America/Mazatlan',
        'production' => true,
    ],
];
