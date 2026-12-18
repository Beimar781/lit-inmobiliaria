<?php

/*
| Difusión en tiempo real (solo la usa el panel de indicadores, CU33).
|
| Si BROADCAST_CONNECTION no está definida, se usa Reverb únicamente cuando sus variables REVERB_* están completas;
| si no, "null" (nada se difunde y nada falla). Así un despliegue sin servicio Reverb sigue funcionando.
*/
$reverbCompleto = env('REVERB_APP_KEY') && env('REVERB_APP_SECRET') && env('REVERB_APP_ID') && env('REVERB_HOST');

return [

    'default' => env('BROADCAST_CONNECTION') ?: ($reverbCompleto ? 'reverb' : 'null'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST'),
                'port' => env('REVERB_PORT', 443),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            // Tiempos cortos: si Reverb no responde, guardar un pago no debe quedarse esperando.
            'client_options' => [
                'connect_timeout' => 1.5,
                'timeout' => 2,
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
