<?php

/*
 * Parámetros legales para el cálculo de nómina, por año.
 * Cada enero se agrega el año nuevo: UMA (INEGI, vigente desde el 1 de febrero), salarios mínimos (CONASAMI),
 * tarifa mensual del art. 96 LISR (Anexo 8 RMF) y subsidio para el empleo (decreto vigente).
 */
return [
    'anios' => [
        2025 => [
            'uma' => 113.14,
            'salario_minimo' => 278.80,
            'salario_minimo_frontera' => 419.88,
            // Subsidio para el empleo: % de la UMA mensual, solo si el ingreso mensual no rebasa el tope
            'subsidio' => ['porcentaje' => 13.8, 'tope_mensual' => 10171.00],
            // [límite inferior, cuota fija, % sobre excedente] — tarifa mensual art. 96 (Anexo 8 RMF 2023-2025)
            'tarifa_isr' => [
                [0.01, 0.00, 1.92], [746.05, 14.32, 6.40], [6332.06, 371.83, 10.88], [11128.02, 893.63, 16.00],
                [12935.83, 1182.88, 17.92], [15487.72, 1640.18, 21.36], [31236.50, 5004.12, 23.52], [49233.01, 9236.89, 30.00],
                [93993.91, 22665.17, 32.00], [125325.21, 32691.18, 34.00], [375975.62, 117912.32, 35.00],
            ],
        ],
        2026 => [
            'uma' => 117.31,
            'salario_minimo' => 315.04,
            'salario_minimo_frontera' => 440.87,
            // Decreto DOF 31-dic-2025: 15.02 % de la UMA mensual; en enero 15.59 % sobre la UMA 2025
            'subsidio' => ['porcentaje' => 15.02, 'tope_mensual' => 11492.66, 'enero' => ['porcentaje' => 15.59]],
            // Anexo 8 RMF 2026 (DOF 28-dic-2025)
            'tarifa_isr' => [
                [0.01, 0.00, 1.92], [844.60, 16.22, 6.40], [7168.52, 420.95, 10.88], [12598.03, 1011.68, 16.00],
                [14644.65, 1339.14, 17.92], [17533.65, 1856.84, 21.36], [35362.84, 5665.16, 23.52], [55736.69, 10457.09, 30.00],
                [106410.51, 25659.23, 32.00], [141880.67, 37009.69, 34.00], [425642.00, 133488.54, 35.00],
            ],
        ],
    ],

    // Cuotas obreras del IMSS (LSS). El patrón las absorbe cuando el trabajador gana el salario mínimo (art. 36).
    'imss_obrero' => [
        'enfermedad_excedente' => 0.40,   // sobre el SBC que excede 3 UMA
        'prestaciones_dinero'  => 0.25,
        'gastos_medicos_pens'  => 0.375,
        'invalidez_vida'       => 0.625,
        'cesantia_vejez'       => 1.125,
    ],
    'tope_sbc_umas' => 25,

    // Prestaciones mínimas de ley para integrar el SDI cuando el empleado no las tiene capturadas
    'aguinaldo_dias' => 15,
    'prima_vacacional' => 25,

    // Premio de asistencia para quienes lo tienen activado y no faltaron en el periodo (% del sueldo)
    'premio_asistencia' => 10,

    // Exenciones de ISR (art. 93 LISR) en UMA
    'exento_aguinaldo_umas' => 30,
    'exento_prima_vacacional_umas' => 15,
    'exento_ptu_umas' => 15,
];
