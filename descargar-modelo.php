<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Codewithkyrian\Whisper\Whisper;

try {
    echo "Iniciando descarga del modelo base...\n";
    $whisper = Whisper::fromPretrained('base', baseDir: storage_path('app/models'));
    echo "Modelo descargado correctamente en: " . storage_path('app/models') . "\n";
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
