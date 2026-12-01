<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../modelo/exceptions/WarningException.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Utilitario para importar y exportar Excel sin dejar archivos en carpetas publicas.
 * - Los archivos subidos se escriben en el directorio temporal del sistema y se borran al leerlos.
 * - Los archivos generados se devuelven en base64 para que el navegador los descargue.
 */
class ExcelArchivoUtil
{
    const EXTENSIONES_PERMITIDAS = ['xlsx', 'xls'];
    const TAMANIO_MAXIMO = 4194304; // 4 MB

    /**
     * Lee todas las hojas de un Excel enviado desde la vista como [{name, base64}].
     * @return array [['titulo' => ..., 'filas' => [...]], ...]; en cada hoja el indice 0 es la
     *               primera fila del Excel y cada fila es un arreglo de textos.
     */
    public static function leerHojasArchivoSubido($fileData)
    {
        if (!is_array($fileData) || empty($fileData[0]['base64']) || empty($fileData[0]['name'])) {
            throw new WarningException('Seleccione un archivo Excel.');
        }

        $nombre = $fileData[0]['name'];
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            throw new WarningException('El archivo debe ser Excel (.xlsx o .xls).');
        }

        $base64 = $fileData[0]['base64'];
        if (strpos($base64, ';base64,') !== false) {
            $base64 = substr($base64, strpos($base64, ';base64,') + 8);
        }
        $contenido = base64_decode($base64, true);
        if ($contenido === false || $contenido === '') {
            throw new WarningException('No se pudo leer el archivo ' . $nombre . '.');
        }
        if (strlen($contenido) > self::TAMANIO_MAXIMO) {
            throw new WarningException('El archivo supera el tamaño máximo de 4 MB.');
        }

        $ruta = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($ruta, $contenido);
        $hojas = [];
        try {
            // Solo lectores de Excel: evita que un archivo de texto o HTML se interprete como CSV/HTML.
            $libro = IOFactory::load($ruta, 0, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
            foreach ($libro->getWorksheetIterator() as $hoja) {
                // Sin aplicar el formato de celda: con formato Texto se perderían las comillas y los montos con $
                $filas = $hoja->toArray(null, true, false, false);
                foreach ($filas as $i => $fila) {
                    foreach ($fila as $j => $valor) {
                        $filas[$i][$j] = trim((string) $valor);
                    }
                }
                $hojas[] = ['titulo' => $hoja->getTitle(), 'filas' => $filas];
            }
        } catch (\Throwable $e) {
            throw new WarningException('El archivo no es un Excel válido.');
        } finally {
            @unlink($ruta);
        }
        return $hojas;
    }

    /**
     * Normaliza un texto de cabecera para compararlo: minusculas, sin tildes ni asteriscos.
     */
    public static function normalizarCabecera($texto)
    {
        $texto = mb_strtolower(trim((string) $texto), 'UTF-8');
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', '*' => '']);
        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    /**
     * Crea un libro con una hoja, cabecera con estilo y filas escritas como texto
     * (evita perder ceros iniciales y que un texto que empieza con "=" se trate como formula).
     */
    public static function crearLibro($titulo, array $cabeceras, array $filas, array $anchos = [])
    {
        $libro = new Spreadsheet();
        self::escribirHoja($libro->getActiveSheet(), $titulo, $cabeceras, $filas, $anchos);
        return $libro;
    }

    /** Agrega al libro otra hoja con el mismo formato de crearLibro (cabecera con estilo, filas como texto). */
    public static function agregarHoja(Spreadsheet $libro, $titulo, array $cabeceras, array $filas, array $anchos = [])
    {
        self::escribirHoja($libro->createSheet(), $titulo, $cabeceras, $filas, $anchos);
        return $libro;
    }

    private static function escribirHoja($hoja, $titulo, array $cabeceras, array $filas, array $anchos)
    {
        $hoja->setTitle($titulo);

        foreach ($cabeceras as $col => $cabecera) {
            $hoja->setCellValueExplicit([$col + 1, 1], $cabecera, DataType::TYPE_STRING);
        }
        $ultimaColumna = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cabeceras));
        $hoja->getStyle('A1:' . $ultimaColumna . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4873B8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $numeroFila = 2;
        foreach ($filas as $fila) {
            foreach (array_values($fila) as $col => $valor) {
                if ($valor === null || $valor === '') {
                    continue;
                }
                if (is_int($valor) || is_float($valor)) {
                    $hoja->setCellValue([$col + 1, $numeroFila], $valor);
                } else {
                    $hoja->setCellValueExplicit([$col + 1, $numeroFila], (string) $valor, DataType::TYPE_STRING);
                }
            }
            $numeroFila++;
        }

        if ($numeroFila > 2) {
            $hoja->getStyle('A2:' . $ultimaColumna . ($numeroFila - 1))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            ]);
        }

        foreach ($cabeceras as $col => $cabecera) {
            $letra = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col + 1);
            $hoja->getColumnDimension($letra)->setWidth(isset($anchos[$col]) ? $anchos[$col] : 20);
        }
        $hoja->freezePane('A2');
    }

    /**
     * Devuelve el libro como ['nombre' => ..., 'base64' => ...] para descargarlo desde la vista.
     */
    public static function libroABase64(Spreadsheet $libro, $nombreArchivo)
    {
        $ruta = tempnam(sys_get_temp_dir(), 'exp');
        try {
            $escritor = new Xlsx($libro);
            $escritor->save($ruta);
            $contenido = file_get_contents($ruta);
        } finally {
            @unlink($ruta);
        }
        return ['nombre' => $nombreArchivo, 'base64' => base64_encode($contenido)];
    }
}
