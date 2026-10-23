<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datos de la promoción
    |--------------------------------------------------------------------------
    | Todo se configura desde el archivo .env, sin tocar código.
    | Las fechas se interpretan en la zona horaria de la aplicación
    | (America/Asuncion).
    */

    'titulo' => env('SORTEO_TITULO', 'Sorteo de 5 motos'),
    'empresa' => env('SORTEO_EMPRESA', 'Estaciones'),
    'premio' => env('SORTEO_PREMIO', 'Moto 0 km'),

    // Cantidad de ganadores y de suplentes que se eligen en el sorteo.
    'premios' => (int) env('SORTEO_PREMIOS', 5),
    'suplentes' => (int) env('SORTEO_SUPLENTES', 5),

    // Monto mínimo de la factura, en guaraníes.
    'monto_minimo' => (int) env('SORTEO_MONTO_MINIMO', 100000),

    // Vigencia de la promoción y fecha del sorteo.
    'inicio' => env('SORTEO_INICIO', '2026-11-01 00:00:00'),
    'fin' => env('SORTEO_FIN', '2027-01-31 23:59:59'),
    'fecha_sorteo' => env('SORTEO_FECHA', '2027-02-05 10:00:00'),

    'edad_minima' => 18,

    // Tamaño máximo de la foto del comprobante, en kilobytes.
    'foto_max_kb' => 10240,

    // Lado mayor, en píxeles, con el que se guarda la foto ya procesada.
    'foto_lado_max' => 2000,

    'contacto' => [
        'telefono' => env('SORTEO_CONTACTO_TELEFONO'),
        'email' => env('SORTEO_CONTACTO_EMAIL'),
        'instagram' => env('SORTEO_INSTAGRAM'),
    ],
];
