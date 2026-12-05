<?php

/*
 * Timbrado CFDI 4.0. Lo normal es que cada emisor (datos_generales) suba su CSD y sus credenciales del PAC
 * desde Configuración → Empresa; estos valores del .env solo se usan como respaldo cuando el emisor no los tiene.
 */
return [
    'pac' => [
        'url'      => env('SW_URL', env('PAC_URL', 'https://services.test.sw.com.mx')),
        'user'     => env('SW_USER', env('PAC_USER')),
        'password' => env('SW_PASSWORD', env('PAC_PASSWORD')),
        // URLs de SW por ambiente
        'urls' => [
            'pruebas'    => 'https://services.test.sw.com.mx',
            'produccion' => 'https://services.sw.com.mx',
        ],
        // Servicio de consulta de estatus (el de pruebas de SW replica el del SAT para timbres de sandbox)
        'consulta' => [
            'pruebas'    => 'https://api.test.sw.com.mx/ConsultaCFDIService.svc',
            'produccion' => 'https://consultaqr.facturaelectronica.sat.gob.mx/ConsultaCFDIService.svc',
        ],
    ],
    'certificates' => [
        // Rutas relativas al disco local (storage/app)
        'cer_path' => env('CSD_CER_PATH', 'certs/csd.cer'),
        'key_path' => env('CSD_KEY_PATH', 'certs/csd.key.pem'),
        'password' => env('CSD_PASSWORD', ''),
    ],
    'xsd_path' => env('CFDI_XSD_PATH', storage_path('app/xsd/sat')),
    'debug'    => (bool) env('CFDI_DEBUG', false),
    'emisor' => [
        'rfc' => env('CFDI_EMISOR_RFC'),
        'nombre' => env('CFDI_EMISOR_NOMBRE'),
        'regimen_fiscal' => env('CFDI_EMISOR_REGIMEN', '601'),
        'cp' => env('CFDI_EMISOR_CP', '45100'),
    ],
];
