<?php

namespace App\Services\Licitaciones;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use ZipArchive;

class ImportarCatalogo
{
    public const MAX_CONCEPTOS = 1000;

    public const COLUMNAS = [
        'frente', 'partida', 'subpartida', 'codigo', 'nombre',
        'categoria', 'unidad', 'cantidad', 'costo_unitario', 'precio_unitario',
    ];

    public function leer(UploadedFile $archivo): array
    {
        $ruta = $archivo->getRealPath();
        $filas = match (strtolower($archivo->getClientOriginalExtension())) {
            'csv' => $this->leerCsv($ruta),
            'xlsx' => $this->leerXlsx($ruta),
            default => $this->error('Selecciona un archivo CSV o XLSX.'),
        };

        $encabezado = array_map(
            fn ($valor) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $valor))),
            $filas[1] ?? []
        );

        unset($filas[1]);

        while ($encabezado && end($encabezado) === '') {
            array_pop($encabezado);
        }

        if (count($encabezado) !== count(self::COLUMNAS)
            || array_diff(self::COLUMNAS, $encabezado)) {
            $this->error('Los encabezados deben coincidir con la plantilla de catálogo.');
        }

        $conceptos = [];
        foreach ($filas as $numero => $fila) {
            $campos = array_map(fn ($valor) => trim((string) $valor), $fila);
            if (!array_filter($campos, fn ($valor) => $valor !== '')) {
                continue;
            }
            if (array_filter(array_slice($campos, count($encabezado)), fn ($valor) => $valor !== '')) {
                $this->error("La fila $numero tiene columnas adicionales.");
            }

            $campos = array_pad(array_slice($campos, 0, count($encabezado)), count($encabezado), '');
            $conceptos[$numero] = array_combine($encabezado, array_map(fn ($valor) => $valor === '' ? null : $valor, $campos));
        }

        if (!$conceptos) {
            $this->error('Agrega al menos un concepto debajo del encabezado.');
        }

        return $conceptos;
    }

    private function leerCsv(string $ruta): array
    {
        $archivo = fopen($ruta, 'rb');
        try {
            $linea = fgets($archivo);
            if ($linea === false) {
                return [];
            }
            $separador = count(str_getcsv($linea, ';', '"', '')) > count(str_getcsv($linea, ',', '"', '')) ? ';' : ',';
            rewind($archivo);

            $filas = [];
            while (($fila = fgetcsv($archivo, 0, $separador, '"', '')) !== false) {
                if (count($filas) >= self::MAX_CONCEPTOS + 1) {
                    $this->error('El catálogo admite hasta ' . self::MAX_CONCEPTOS . ' conceptos.');
                }
                $filas[count($filas) + 1] = $fila;
            }

            return $filas;
        } finally {
            fclose($archivo);
        }
    }

    private function leerXlsx(string $ruta): array
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            $this->error('El archivo XLSX no se pudo abrir.');
        }
        try {
            $bytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $bytes += $zip->statIndex($i)['size'];
                if ($bytes > 16 * 1024 * 1024) {
                    $this->error('El contenido del libro supera el tamaño permitido.');
                }
            }
        } finally {
            $zip->close();
        }

        $lector = new Xlsx();
        try {
            $hoja = $lector->listWorksheetInfo($ruta)[0] ?? null;
            if (!$hoja || $hoja['totalRows'] > self::MAX_CONCEPTOS + 1 || $hoja['totalColumns'] > count(self::COLUMNAS)) {
                $this->error('La primera hoja debe seguir la plantilla y tener hasta ' . self::MAX_CONCEPTOS . ' conceptos.');
            }
            $lector->setLoadSheetsOnly($hoja['worksheetName']);
            $libro = $lector->load($ruta);
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception) {
            $this->error('No se pudo leer el catálogo XLSX.');
        }

        try {
            $filas = [];
            $sheet = $libro->getSheet(0);
            for ($fila = 1; $fila <= $hoja['totalRows']; $fila++) {
                $campos = [];
                for ($columna = 1; $columna <= $hoja['totalColumns']; $columna++) {
                    $celda = $sheet->getCell([$columna, $fila]);
                    if ($celda->getDataType() === DataType::TYPE_FORMULA) {
                        $this->error("La fila $fila contiene una fórmula. Pega los resultados como valores.");
                    }
                    $campos[] = $celda->getValue();
                }
                $filas[$fila] = $campos;
            }

            return $filas;
        } finally {
            $libro->disconnectWorksheets();
        }
    }

    private function error(string $mensaje): never
    {
        throw ValidationException::withMessages(['catalogo' => $mensaje]);
    }
}
