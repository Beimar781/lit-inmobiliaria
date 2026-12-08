<?php

// Asistente virtual de propiedades (CU32). Las dos variables de entorno son opcionales.
return [
    'dias_novedades' => (int) env('ASISTENTE_DIAS_NOVEDADES', 30),
    'max_resultados' => 3,
    'longitud_maxima' => 300,
    'margen_presupuesto' => 0.20,
    'limite_diario_ia' => (int) env('ASISTENTE_LIMITE_DIARIO_IA', 300),
    'dias_conservacion' => 30,
    'mensajes_por_minuto' => 15,
];
