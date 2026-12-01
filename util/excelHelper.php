<?php
require __DIR__ . '/../util/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelHelper
{

    public static function obtenerCabeceraExcel($path, $utf8 = 0)
    {
        // Mapa de caracteres con tildes para reemplazo
        $tildes = array("á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u");

        // Asegúrate de que la ruta sea accesible
        $path = __DIR__ . "/../util/formatos/" . $path;

        try {
            // Carga el archivo Excel
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            // Lee solo la primera fila (cabecera)
            $rowIterator = $sheet->getRowIterator(1, 1);
            $headerRow = $rowIterator->current();
            $cellIterator = $headerRow->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);

            // Obtiene y procesa las cabeceras
            $headers = [];
            foreach ($cellIterator as $cell) {
                $header = trim($cell->getValue());

                // Evita recodificar si ya está en UTF-8
                if ($utf8 == 1 && !mb_check_encoding($header, 'UTF-8')) {
                    $header = utf8_encode($header);
                }

                // Reemplazo de tildes
                $header = strtr($header, $tildes);
                $headers[] = $header;
            }

            return $headers;
        } catch (Exception $e) {
            // Manejo de errores
            return ['Error' => $e->getMessage()];
        }
    }

    public static function parseExcelToSTD($path, $usuario, $tipo)
    {
        $xml = new SimpleXMLElement("<?xml version=\"1.0\" encoding=\"utf-8\"?><root></root>");
        $fila = 2; // Inicia en la fila 2
        $tipo = strtolower($tipo);
        $errors = [];
        $tildes = array("á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u");
        $path = __DIR__ . "/../util/formatos/" . $path;
    
        try {
            // Carga el archivo Excel
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
    
            // Obtén la primera fila como encabezados
            $headerRow = $sheet->getRowIterator(1, 1)->current();
            $cellIterator = $headerRow->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
    
            $headers = [];
            foreach ($cellIterator as $cell) {
                $header = trim(strtolower($cell->getValue()));
                if (!mb_check_encoding($header, 'UTF-8')) {
                    $header = utf8_encode($header);
                }
                $header = strtr($header, $tildes);
                $headers[] = $header;
            }
    
            // Recorre las filas desde la segunda en adelante
            foreach ($sheet->getRowIterator(2) as $row) {
                $content = [];
                $stocks = [];
                $error = "";
    
                // Procesa cada celda
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);
    
                $rowData = [];
                foreach ($cellIterator as $index => $cell) {
                    $value = trim($cell->getValue());
    
                    if (!mb_check_encoding($value, 'UTF-8')) {
                        $value = utf8_encode($value);
                    }
    
                    // Asocia el valor al encabezado correspondiente
                    // Convierte índices tipo "A", "B", etc. a numéricos (0 para "A", 1 para "B", ...)
                    if (!is_numeric($index)) {
                        $index = ord(strtoupper($index)) - 65; // Convierte "A" a 0, "B" a 1, etc.
                    }
    
                    if (isset($headers[$index])) {
                        $name = $headers[$index];
                        $value = self::easeElement($value, $name);
                        $error .= self::validElement($value, $name);
    
                        // Manejo de stocks
                        if (strpos($name, "stock") !== false) {
                            $name = str_replace("stock", "", $name);
                            $stocks[] = ["nombre" => $name, "valor" => $value];
                        } else {
                            $content[$name] = $value;
                        }
                    }
                }
    
                // Si hay errores en esta fila, los guarda
                if (strlen($error) > 0) {
                    $errors[] = ["row" => $fila, "cause" => $error, "content" => $rowData];
                    $fila++;
                    continue;
                }
    
                // Si no hay errores, agregar los datos al XML
                if (count($content) > 0) {
                    $rowElement = $xml->addChild($tipo);
                    $rowElement->addChild('row', $fila);
    
                    foreach ($content as $key => $value) {
                        // Sanitiza y agrega los valores al XML
                        if (!ObjectUtil::isEmpty($value)) {
                            $value = str_replace(
                                ['&', '<', '>', '\'', '"'],
                                ['&amp;', '&lt;', '&gt;', '&apos;', '&quot;'],
                                $value
                            );
                            $rowElement->addChild($key, $value);
                        }
                    }
    
                    // Agregar los stocks
                    foreach ($stocks as $stock) {
                        $stockElement = $rowElement->addChild('stock');
                        $stockElement->addChild('nombre', $stock['nombre']);
                        $stockElement->addChild('valor', $stock['valor']);
                    }
                }
    
                $fila++;
            }
    
            // Retorna el XML completo o los errores
            if (!empty($errors)) {
                return $errors;
            }
    
            return ["xml" => $xml->asXML()];
        } catch (Exception $e) {
            // Manejo de errores
            return ["error" => $e->getMessage()];
        }
    }
    
    // public static function parseExcelToSTD($path, $usuario, $tipo)
    // {
    //     $xml = "";
    //     $fila = 2; // Inicia en la fila 2
    //     $tipo = strtolower($tipo);
    //     $errors = [];
    //     $tildes = array("á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u");
    //     $path = __DIR__ . "/../util/formatos/" . $path;

    //     try {
    //         // Carga el archivo Excel
    //         $spreadsheet = IOFactory::load($path);
    //         $sheet = $spreadsheet->getActiveSheet();

    //         // Obtén la primera fila como encabezados
    //         $headerRow = $sheet->getRowIterator(1, 1)->current();
    //         $cellIterator = $headerRow->getCellIterator();
    //         $cellIterator->setIterateOnlyExistingCells(false);

    //         $headers = [];
    //         foreach ($cellIterator as $cell) {
    //             $header = trim(strtolower($cell->getValue()));
    //             if ( !mb_check_encoding($header, 'UTF-8')) {
    //                 $header = utf8_encode($header);
    //             }
    //             $header = strtr($header, $tildes);
    //             $header = str_replace(' ', '_', $header);
    //             $headers[] = $header;
    //         }

    //         // Recorre las filas desde la segunda en adelante
    //         foreach ($sheet->getRowIterator(2) as $row) {
    //             $content = "";
    //             $stocks = "";
    //             $error = "";

    //             // Procesa cada celda
    //             $cellIterator = $row->getCellIterator();
    //             $cellIterator->setIterateOnlyExistingCells(false);

    //             $rowData = [];
    //             foreach ($cellIterator as $index => $cell) {
    //                 $value = trim($cell->getValue());

    //                 if ( !mb_check_encoding($value, 'UTF-8')) {
    //                     $value = utf8_encode($value);
    //                 }

    //                 // Asocia el valor al encabezado correspondiente
    //                 // Convierte índices tipo "A", "B", etc. a numéricos (0 para "A", 1 para "B", ...)
    //                 if (!is_numeric($index)) {
    //                     $index = ord(strtoupper($index)) - 65; // Convierte "A" a 0, "B" a 1, etc.
    //                 }

    //                 if (isset($headers[$index])) {
    //                     $name = $headers[$index];
    //                     $value = self::easeElement($value, $name);
    //                     $error .= self::validElement($value, $name);



    //                     if (strpos($name, "stock") !== false) {
    //                         $name = str_replace("stock", "", $name);
    //                         $stocks .= "\t\t\t<stock>\n\t\t\t\t<nombre>$name</nombre>\n\t\t\t\t<valor>$value</valor>\n\t\t\t</stock>\n";
    //                     } else {
    //                         $content .= "\t\t<$name>$value</$name>\n";
    //                     }
    //                 }
    //             }

    //             // Si hay errores en esta fila, los guarda
    //                 if (strlen($error) > 0) {
    //                 $errors[] = ["row" => $fila, "cause" => $error, "content" => $rowData];
    //                 $fila++;
    //                 continue;
    //             }

    //             // Si no hay errores, genera el XML
    //             if (strlen($content) > 0) {
    //                 $content .= "\t\t<row>$fila</row>\n";
    //                 $content .= $stocks;
    //                 $xml .= "<$tipo>\n$content</$tipo>\n";
    //             }
    //             $fila++;
    //         }

    //         // Retorna el XML completo o los errores
    //         $xml = "<root>" . $xml . "</root>";
    //         if (!empty($errors)) {
    //             return $errors;
    //         }

    //         return ["xml" => $xml];
    //     } catch (Exception $e) {
    //         // Manejo de errores
    //         return ["error" => $e->getMessage()];
    //     }
    // }


    public static function easeElement($value, $name)
    {
        $value = trim($value); // Limpia espacios en blanco
        if ($name === "género") {
            // Normaliza géneros a formato estándar
            $value = strtolower($value);
            if (in_array($value, ["m", "masculino"])) {
                return "M";
            } elseif (in_array($value, ["f", "femenino"])) {
                return "F";
            }
        }
        return $value;
    }
    public static function validElement($value, $name)
    {
        switch (strtolower($name)) {
            case "género":
                return (!in_array(strtolower($value), ["M", "F"])) ? "Género inválido \n" : "";
            case "dni/ce":
                return (empty($value) || strlen($value) > 20) ? "DNI/CE inválido \n" : "";
        }
        return "";
    }
}
