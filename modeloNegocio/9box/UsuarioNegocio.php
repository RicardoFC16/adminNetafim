<?php

require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modelo/9box/UsuarioPerfil.php';
require_once __DIR__ . '/../../modelo/9box/UsuarioCargo.php';
require_once __DIR__ . '/../../modelo/9box/Nisira.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UsuarioNegocio extends ModeloNegocioBase
{

    public function getAll()
    {
        return Usuario::create()->getAll();
    }

    public function getAllHijos($usuarioId)
    {
        return Usuario::create()->getAllHijos($usuarioId);
    }

    public function getAllUsuarios()
    {
        return Usuario::create()->getAllInfo();
    }

    public function getAllUsuariosInfo()
    {
        $usuarios = Usuario::create()->getAllInfo();
        $response = array();
        foreach ($usuarios as $usuario) {
            $cod_ad = $usuario["cod_ad"];
            $fullname = explode(".", $cod_ad);
            $first_name = ucfirst(strtolower($fullname[0]));
            $last_name  = ucfirst(strtolower($fullname[1]));
            $usuario["descripcion"] = $first_name . " " . $last_name;
            array_push($response, $usuario);
        }
        return $response;
    }
    public function getSucesores()
    {
        $usuarios = Usuario::create()->getSucesores();
        $response = array();
        foreach ($usuarios as $usuario) {
            $cod_ad = $usuario["cod_ad"];
            $fullname = explode(".", $cod_ad);
            $first_name = ucfirst(strtolower($fullname[0]));
            $last_name  = ucfirst(strtolower($fullname[1]));
            $usuario["descripcion"] = $first_name . " " . $last_name;
            array_push($response, $usuario);
        }
        return $response;
    }
    public function guardarUsuario($usuarioCodAd, $perfiles, $estado, $usuarioCreacion)
    {
        // $responseUsuario = Usuario::create()->guardarUsuario($usuarioCodAd, $estado, $usuarioCreacion);
        // if ($responseUsuario[0]['vout_estado'] == 1) {
        //     $usuarioId = $responseUsuario[0]['id_usuario'];

        //     foreach ($perfiles as $perfilId) {
        //         UsuarioPerfil::create()->guardarUsuarioPerfil($usuarioId, $perfilId, $estado = 1);
        //     }

        //     return $responseUsuario;
        //     //   $this->setMensajeEmergente($responseUsuario[0]['vout_mensaje'] );
        // } else {
        //     throw new WarningException("Error al registrar usuario");
        // }

        $perfilesFaltantes = [];
        $perfilesIdFaltantes = [];

        foreach ($perfiles as $perfil) {
            $perfilesFaltantes = UsuarioPerfil::create()->obtenerPerfilesFaltantesXUsuario($usuarioCodAd, $perfil);
            if (empty($perfilesFaltantes)) {
                // Si $perfilesFaltantes está vacío, significa que el perfil no existe, así que lo añadimos a perfilesIdFaltantes
                $perfilesIdFaltantes[] = $perfil;

                $response = UsuarioPerfil::create()->guardarNuevoUsuarioPerfil($usuarioCodAd, $perfil, $estado = 1);
            }
        }



        $perfilId = Util::convertirArrayEnCadena($perfiles);

        $responseUsuario = [];


        $responseUsuario = UsuarioPerfil::create()->guardarUsuarioPerfil($usuarioCodAd, $perfilId, $estado = 1);



        return $responseUsuario;
    }

    public function delete($usuarioId)
    {
        $responseUsuario = Usuario::create()->delete($usuarioId);
        if ($responseUsuario[0]['vout_estado'] == 1) {

            $responseUsuarioPerfil = UsuarioPerfil::create()->delete($usuarioId, $estado = 2);

            if ($responseUsuarioPerfil[0]['vout_estado'] == 1) {

                return $responseUsuario;
            } else {
                throw new WarningException("Error al eliminar perfil usuario");
            }
        } else {
            throw new WarningException("Error al eliminar usuario");
        }
    }

    public function activarUsuario($usuarioId)
    {
        $responseUsuario = Usuario::create()->activar($usuarioId);
        if ($responseUsuario[0]['vout_estado'] == 1) {

            return $responseUsuario;
        } else {
            throw new WarningException("Error al activar usuario");
        }
    }
    public function getAllRegistrador($usuarioId)
    {
        return Usuario::create()->getAllRegistrador($usuarioId);
    }

    public function obtenerUsuarioXid($usuarioId)
    {
        return Usuario::create()->obtenerUsuarioXid($usuarioId);
    }
    public function subirExcelUsuarios($file)
    {
        $inputFile = $file[0]['base64'];
        $fileName = $file[0]['name'];


        if (strpos($inputFile, ';base64,') === false) {
            $inputFile = 'data:application/octet-stream;base64,' . $inputFile;
        }
        list(, $base64Data) = explode(';base64,', $inputFile);
        $fileData = base64_decode($base64Data);
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = 'subidaUsuarios.' . $extension;
        $filePath = '../../util/formatos/' . $newFileName;

        if (file_put_contents($filePath, $fileData)) {
        } else {
            throw new WarningException('No se cargo correctamente su archivo excel ' . $fileName);
        }

        // validar que la cabecera del excel importado sea el mismo que la cabecera del formato.
        $cabeceraImporte = excelHelper::obtenerCabeceraExcel("subidaUsuarios.xlsx", 1);
        $cabeceraFormato = excelHelper::obtenerCabeceraExcel("formato_Usuarios.xlsx", 1);
        if ($cabeceraImporte != $cabeceraFormato) {
            throw new WarningException("Formato de importación incorrecto.");
        }
        // fin validacion

    }


    public function generarXMl($File)
    {
        $excelFile = __DIR__ . "/../../util/formatos/" . $File;

        // Cargar el archivo Excel
        $spreadsheet = IOFactory::load($excelFile);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, true);

        // Crear el XML
        $xml = new SimpleXMLElement('<root/>');

        // Convertir las filas de Excel a nodos XML
        foreach ($data as $rowIndex => $row) {
            // Validar si la fila está completamente vacía
            if (array_filter($row, fn($value) => trim($value) !== '') === []) {
                continue; // Saltar las filas vacías
            }
            // Crear un nodo para cada fila
            $rowNode = $xml->addChild('row');
            foreach ($row as $column => $value) {
                // Agregar cada celda como nodo hijo
                $rowNode->addChild(strtolower($column), htmlspecialchars($value));
            }
        }

        // Guardar el XML a un archivo
        $xmlFile =  __DIR__ . "/../../util/formatos/usuarios.xml";
        $xml->asXML($xmlFile);
        return $xml;
    }

    public function insertUsuariosXML($xml)
    {
        // Verifica si la carga fue exitosa
        if ($xml === false) {
        }

        // Contador para controlar la primera fila (encabezado)
        $firstRow = true;
        $insertados = 0;  // Contador de registros insertados
        $noInsertados = 0;  // Contador de registros no insertados
        $arrayDetalleErrores = [];  // Array para almacenar los registros con error
        $nombreExcel = '';

        $trun = Usuario::create()->truncarTabla();

        foreach ($xml->row as $index => $row) {
            if ($firstRow) {
                $firstRow = false;
                continue;
            }
            $id_sap = (string) $row->a;
            $gerencia = (string) $row->b;
            $area = (string) $row->c;
            $sub_area = (string) $row->d;
            $nombres = (string) $row->e;
            $genero = (string) $row->f;
            $fecha_ingreso = (string) $row->g;
            $dni = (string) $row->h;
            $jefe_directo = (string) $row->i;
            $ubicacion = (string) $row->j;
            $cargo = (string) $row->k;
            $nivel_jerarquico = (string) $row->l;
            $correo = (string) $row->m;
            $correo_personal = (string) $row->n;

            $response = Usuario::create()->insertUsuariosXMLToBD($id_sap, $gerencia, $area, $sub_area, $nombres, $genero, $fecha_ingreso, $dni, $jefe_directo, $ubicacion, $cargo, $nivel_jerarquico, $correo, $correo_personal);
            // Inicializar los detalles de error
            $detalleError = "";

            // Manejar la respuesta
            if ($response[0]['vout_exito'] === 0) {
                // Si el DNI no se encuentra en la tabla persona, no se inserta y se maneja el error
                $noInsertados++;  // Incrementar contador de no insertados

                // Determinar el detalle del error
                if ($response[0]['dni_existente'] == 0) {
                    $detalleError .= "DNI no encontrado.;";
                } else {
                }

                if ($response[0]['area_existente'] == 0) {
                    $detalleError .= "Área no encontrada.;";
                } else {
                }

                if ($response[0]['subArea_existente'] == 0) {
                    $detalleError .= "Subárea no existente.;";
                } else {
                }


                // Almacenar los registros con error
                $arrayDetalleErrores[] = [
                    'id_sap' => $id_sap,
                    'gerencia' => $gerencia,
                    'area' => $area,
                    'sub_area' => $sub_area,
                    'nombres' => $nombres,
                    'genero' => $genero,
                    'fecha_ingreso' => $fecha_ingreso,
                    'dni' => $dni,
                    'jefe_directo' => $jefe_directo,
                    'ubicacion' => $ubicacion,
                    'cargo' => $cargo,
                    'nivel_jerarquico' => $nivel_jerarquico,
                    'correo' => $correo,
                    'correo_personal' => $correo_personal,
                    'detalle_error' => $detalleError // Agregar el detalle del error
                ];
            } else {
                // Si la inserción fue exitosa
                $insertados++;  // Incrementar contador de insertados
            }
        }

        
        // Si existen registros con error, generar el excel

        if ($noInsertados > 0) {
            // Crear una nueva hoja de cálculo
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();


            // Escribir encabezados
            $sheet->setCellValue('A1', 'ID SAP');
            $sheet->setCellValue('B1', 'Gerencia');
            $sheet->setCellValue('C1', 'Área');
            $sheet->setCellValue('D1', 'Sub Área');
            $sheet->setCellValue('E1', 'Nombres');
            $sheet->setCellValue('F1', 'Género');
            $sheet->setCellValue('G1', 'Fecha Ingreso');
            $sheet->setCellValue('H1', 'DNI');
            $sheet->setCellValue('I1', 'Jefe Directo');
            $sheet->setCellValue('J1', 'Ubicación');
            $sheet->setCellValue('K1', 'Cargo');
            $sheet->setCellValue('L1', 'Nivel Jerárquico');
            $sheet->setCellValue('M1', 'Correo');
            $sheet->setCellValue('N1', 'Correo Personal');
            $sheet->setCellValue('O1', 'Detalle del Error');

            // Aplicar bordes y centrado a los encabezados
            $sheet->getStyle('A1:O1')->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => '000000'],
                    ]
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'font' => [
                    'bold' => true,  // Negrita en los encabezados
                ]
            ]);

            // Escribir los datos de los registros con error
            $rowNum = 2;  // Comenzar a escribir desde la segunda fila
            foreach ($arrayDetalleErrores as $error) {
                $sheet->setCellValue('A' . $rowNum, $error['id_sap']);
                $sheet->setCellValue('B' . $rowNum, $error['gerencia']);
                $sheet->setCellValue('C' . $rowNum, $error['area']);
                $sheet->setCellValue('D' . $rowNum, $error['sub_area']);
                $sheet->setCellValue('E' . $rowNum, $error['nombres']);
                $sheet->setCellValue('F' . $rowNum, $error['genero']);
                $sheet->setCellValue('G' . $rowNum, $error['fecha_ingreso']);
                $sheet->setCellValue('H' . $rowNum, $error['dni']);
                $sheet->setCellValue('I' . $rowNum, $error['jefe_directo']);
                $sheet->setCellValue('J' . $rowNum, $error['ubicacion']);
                $sheet->setCellValue('K' . $rowNum, $error['cargo']);
                $sheet->setCellValue('L' . $rowNum, $error['nivel_jerarquico']);
                $sheet->setCellValue('M' . $rowNum, $error['correo']);
                $sheet->setCellValue('N' . $rowNum, $error['correo_personal']);
                $sheet->setCellValue('O' . $rowNum, $error['detalle_error']);  // Escribir el detalle del error

                // Aplicar estilos condicionalmente
                if (strpos($error['detalle_error'], 'DNI no encontrado.;') !== false) {
                    $sheet->getStyle('H' . $rowNum)->applyFromArray([
                        'font' => [
                            'color' => ['rgb' => 'FF0000'], // Rojo
                            'bold' => true
                        ]
                    ]);
                }
                if (strpos($error['detalle_error'], 'Área no encontrada.;') !== false) {
                    $sheet->getStyle('C' . $rowNum)->applyFromArray([
                        'font' => [
                            'color' => ['rgb' => 'FF0000'], // Rojo
                            'bold' => true
                        ]
                    ]);
                }
                if (strpos($error['detalle_error'], 'Subárea no existente.;') !== false) {
                    $sheet->getStyle('D' . $rowNum)->applyFromArray([
                        'font' => [
                            'color' => ['rgb' => 'FF0000'], // Rojo
                            'bold' => true
                        ]
                    ]);
                }
                $rowNum++;
            }

            // Aplicar bordes a todas las celdas con datos
            $sheet->getStyle('A2:O' . ($rowNum - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => '000000'],
                    ]
                ]
            ]);

            // Ajustar automáticamente el ancho de las columnas
            foreach (range('A', 'O') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Guardar el archivo Excel en el servidor
            // Verificar si el archivo ya existe y eliminarlo antes de crear uno nuevo}
            $writer = new Xlsx($spreadsheet);
            $nombreExcel = 'Errores_Usuarios.xlsx';
            $fileName = __DIR__ . '/../../util/formatos/' . $nombreExcel;

            if (file_exists($fileName)) {
                // Intentar eliminar el archivo si existe
                unlink($fileName);
            } else {
            }
            // Guardar el nuevo archivo Excel
            $writer->save($fileName);  // Guardar el archivo en el directorio actual
        }


        $response = Usuario::create()->actualizarUsuariosAreasSubAreasJefesGerentes();

        $response = [
            'insertados' => $insertados,
            'noInsertados' => $noInsertados,
            'archivo' => $nombreExcel
        ];

        // Luego de agregarlo, simplemente puedes devolver la respuesta
        return $response;
    }
}
