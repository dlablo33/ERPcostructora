<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== TABLAS RELEVANTES ===\n";
$tablas = DB::select("
    SELECT table_name
    FROM information_schema.tables
    WHERE table_schema = 'public'
      AND (
        table_name ILIKE '%presupuesto%'
        OR table_name ILIKE '%costo%'
        OR table_name ILIKE '%partida%'
        OR table_name ILIKE '%actividad%'
        OR table_name ILIKE '%proyecto%'
      )
    ORDER BY table_name
");
foreach ($tablas as $t) {
    echo "  - {$t->table_name}\n";
}

echo "\n=== COLUMNAS DE TABLAS CLAVE ===\n";
$candidatas = ['presupuestos','costos_reales','actividades','partidas','proyectos','proyecto_partidas'];
foreach ($candidatas as $tabla) {
    echo "\n--- {$tabla} ---\n";
    $cols = DB::select(
        "SELECT column_name, data_type
         FROM information_schema.columns
         WHERE table_schema = 'public' AND table_name = ?
         ORDER BY ordinal_position",
        [$tabla]
    );
    if (empty($cols)) {
        echo "  (NO EXISTE)\n";
        continue;
    }
    foreach ($cols as $c) {
        echo "  {$c->column_name}  ({$c->data_type})\n";
    }
}

echo "\n=== CONTEOS ===\n";
foreach ($candidatas as $t) {
    try {
        $n = DB::table($t)->count();
        echo "  {$t} = {$n}\n";
    } catch (\Throwable $e) {
        echo "  {$t} = NO EXISTE\n";
    }
}

echo "\n=== ÚLTIMOS ERRORES DEL CONTROLLER ===\n";
$logFile = storage_path('logs/laravel.log');
if (file_exists($logFile)) {
    $lines = file($logFile);
    $errores = array_filter($lines, fn($l) => stripos($l, 'DesviacionesController') !== false);
    $ultimos = array_slice($errores, -15);
    foreach ($ultimos as $l) echo $l;
}
