<?php

require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modelo/9box/Organizacion.php';
require_once __DIR__ . '/../../modelo/9box/Evaluacion.php';
require_once __DIR__ . '/../../modelo/9box/Reporte.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modelo/9box/Empresa.php';
require_once __DIR__ . '/../../modelo/9box/Area.php';
require_once __DIR__ . '/../../modelo/9box/SubArea.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PeriodoNegocio.php';
require_once __DIR__ . '/EvaluacionNegocio.php';
require_once __DIR__ . '/../../controlador/commons/tcpdf/config/lang/eng.php';
require_once __DIR__ . '/../../controlador/commons/tcpdf/tcpdf.php';
require_once __DIR__ . '/../../controlador/9box/PDFNineBoxControlador.php';
require_once __DIR__ . '/../../util/PHPExcel/PHPExcel.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionNegocio.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/PosicionEstrategicaNegocio.php';
require_once __DIR__ . '/EvaluacionFuncionNegocio.php';

class ReportesNegocio extends ModeloNegocioBase
{
    private $estiloTituloConBorde, $estiloBackgroundRojoLetrasBlancas, $estiloBackgroundAzulLetrasBlancasCentrado, $estiloTituloConBordeCentrado,$estiloTituloConBordeDerecha;

    /**
     * 
     * @return ReportesNegocio
     */
    static function create()
    {
        return parent::create();
    }
    //
    //    public function obtenerEstructuraOrganizacional($usuarioId) {
    //        $orgRaiz = Organizacion::create()->obtenerPrioridad($usuarioId);
    //        if (ObjectUtil::isEmpty($orgRaiz)) {
    //            throw new WarningException("No cuenta con asignaciones o privilegios para mostrar");
    //        } else {
    //            $hijos = $this->obtenerHijos($orgRaiz[0]["org_id"]);
    //            if (!ObjectUtil::isEmpty($hijos)) {
    //                $orgRaiz[0]["hijos"] = $hijos;
    //            }
    //        }
    //        return $orgRaiz;
    //    }

    private function obtenerHijos($orgPadreId)
    {
        $data = Organizacion::create()->obtenerXPadre($orgPadreId);
        if (!ObjectUtil::isEmpty($data)) {
            foreach ($data as $index => $org) {
                $hijos = $this->obtenerHijos($org["org_id"]);
                if (!ObjectUtil::isEmpty($hijos)) {
                    $data[$index]["hijos"] = $hijos;
                }
            }
        }
        return $data;
    }

    public function reporteGetInmediatoEO($organizacionId)
    {
        return Evaluacion::create()->reporteGetInmediatoEO($organizacionId);
    }

    public function reporteGetTotalEO($organizacionId)
    {
        return Evaluacion::create()->reporteGetTotalEO($organizacionId);
        //        $evaluaciones = Evaluacion::create()->reporteGetInmediatoEO($organizacionId);
        //        $orgs = Organizacion::create()->obtenerXPadre($organizacionId);
        //        foreach ($orgs as $org) {
        //            $evaluacionesHijos = $this->reporteGetTotalEO($org['org_id']);
        //            $evaluaciones = $this->reporteGetTotalAdd($evaluaciones, $evaluacionesHijos);
        //        }
        //        return $evaluaciones;
    }

    private function reporteGetTotalAdd($evaluaciones, $evaluacionesHijos)
    {
        if (!ObjectUtil::isEmpty($evaluaciones) && !ObjectUtil::isEmpty($evaluacionesHijos)) {
            foreach ($evaluacionesHijos as $evaluacionHijo) {
                array_push($evaluaciones, $evaluacionHijo);
            }
            return $evaluaciones;
        } else if (!ObjectUtil::isEmpty($evaluaciones)) {
            return $evaluaciones;
        } else if (!ObjectUtil::isEmpty($evaluacionesHijos)) {
            return $evaluacionesHijos;
        } else {
            return null;
        }
    }

    public function graficoGetTotalEO($organizacionId, $anioId)
    {
        // obtenemos los valores de base de datos
        $nineBox = Evaluacion::create()->graficoGetTotalEO($organizacionId, $anioId);
        if (ObjectUtil::isEmpty($nineBox)) {
            throw new WarningException("No se encontraron valores");
        } else {
            return $this->graficoGetInmediatoResponse($nineBox);
        }
        //        $nineBox = $this->graficoGetTotalRecursive($organizacionId, $anioId);
        //        if (ObjectUtil::isEmpty($nineBox)){
        //            throw new WarningException("No se encontraron valores");
        //        }else{
        //            return $this->graficoGetInmediatoResponse($nineBox);
        //        }
    }

    public function graficoGetTotalRecursive($organizacionId, $anioId)
    {
        $nineBox = Evaluacion::create()->graficoGetInmediatoEO($organizacionId, $anioId);
        $orgs = Organizacion::create()->obtenerXPadre($organizacionId);
        foreach ($orgs as $org) {
            $nineBoxHijos = $this->graficoGetTotalRecursive($org['org_id'], $anioId);
            $nineBox = $this->graficoGetTotalAdd($nineBox, $nineBoxHijos);
        }
        return $nineBox;
    }

    private function graficoGetTotalAdd($nineBox, $nineBoxHijos)
    {
        if (!ObjectUtil::isEmpty($nineBox) && !ObjectUtil::isEmpty($nineBoxHijos)) {
            foreach ($nineBoxHijos as $hijo) {
                array_push($nineBox, $hijo);
            }
            return $nineBox;
        } else if (!ObjectUtil::isEmpty($nineBox)) {
            return $nineBox;
        } else if (!ObjectUtil::isEmpty($nineBoxHijos)) {
            return $nineBoxHijos;
        } else {
            return null;
        }
    }

    public function graficoGetInmediatoEO($organizacionId, $anioId)
    {
        // obtenemos los valores de base de datos
        $nineBox = Evaluacion::create()->graficoGetInmediatoEO($organizacionId, $anioId);
        if (ObjectUtil::isEmpty($nineBox)) {
            throw new WarningException("No se encontraron valores");
        } else {
            return $this->graficoGetInmediatoResponse($nineBox);
        }
    }

    private function graficoGetInmediatoResponse($nineBox)
    {
        $usuariosTotal = count($nineBox); // Numero total de usuarios a cargo
        $usuariosFaltantes = array();
        $response = array();
        foreach ($nineBox as $itemBox) {
            if (ObjectUtil::isEmpty($itemBox["evaluacion_valor"]) || ObjectUtil::isEmpty($itemBox["prp_valor"])) {
                array_push($usuariosFaltantes, $itemBox["cod_ad"]);
            } else {
                $valor = EvaluacionNegocio::create()->reporteGetNineBox($itemBox["evaluacion_valor"], $itemBox["prp_valor"]);
                $response = $this->grafigoGetInmediatoArray($response, $valor->valor, $itemBox["usuario_id"], $itemBox["cod_ad"]);
            }
        }
        $response = ObjectUtil::arrayOrderBy($response, 'valor', SORT_ASC);
        $responseFinal = new stdClass();
        $responseFinal->usuariosTotal = $usuariosTotal;
        $responseFinal->usuariosFaltantes = $usuariosFaltantes;
        $responseFinal->nineBox = $response;
        return $responseFinal;
    }

    private function grafigoGetInmediatoArray($response, $valor, $usuarioId, $usuarioCodAd)
    {
        if (ObjectUtil::isEmpty($response)) {
            array_push($response, $this->grafigoGetInmediatoArrayObjectNew($valor, $usuarioId, $usuarioCodAd));
            return $response;
        } else {
            $actualizo = false;
            foreach ($response as $index => $itemResponse) {
                if ($itemResponse["valor"] == $valor) {
                    $response[$index]["cantidad"] += 1;
                    array_push($response[$index]["usuarios"], array("id" => $usuarioId, "cod_ad" => $usuarioCodAd));
                    $actualizo = true;
                    break;
                }
            }
            if (!$actualizo) {
                array_push($response, $this->grafigoGetInmediatoArrayObjectNew($valor, $usuarioId, $usuarioCodAd));
            }
            return $response;
        }
    }

    private function grafigoGetInmediatoArrayObjectNew($valor, $usuarioId, $usuarioCodAd)
    {
        $usuarios = array();
        array_push($usuarios, array("id" => $usuarioId, "cod_ad" => $usuarioCodAd));
        //        $nineBox = new stdClass();
        //        $nineBox->valor = $valor;
        //        $nineBox->usuarios = $usuarios;
        //        $nineBox->cantidad = 1;
        //        $nineBox = new stdClass();
        $nineBox = array();
        $nineBox["valor"] = $valor;
        $nineBox["usuarios"] = $usuarios;
        $nineBox["cantidad"] = 1;
        return $nineBox;
    }

    //nuevas funciones

    public function obtenerConfiguracionesIniciales($usuarioId)
    {
        $respuesta = new stdClass();
        $respuesta->periodo = ResultadoEvaluacionNegocio::create()->completarPeriodos(PeriodoNegocio::create()->getAll());
        $respuesta->validacion = Reporte::create()->validarEsGerenteGeneral($usuarioId);
        $respuesta->area = Area::create()->obtenerActivos();
        $respuesta->sub_area = SubArea::create()->obtenerActivos();
        $respuesta->colaboradores = Usuario::create()->obtenerUsuarios();
        $respuesta->estadosDesempeño = Reporte::create()->obtenerEvaluacionEstadoXTipo(1);
        $respuesta->estadosPotencial = Reporte::create()->obtenerEvaluacionEstadoXTipo(2);
        // Filtro "Funciones del puesto" (Reporte Talento Humano, periodos que evaluan funciones)
        $respuesta->estadosFuncion = $this->estadosFuncion();
        // Filtro "Posiciones estrategicas" (reporte y grafico de Talento Humano): solo a quien puede usarlo
        $respuesta->posicionesEstrategicas = PosicionEstrategicaNegocio::create()->puedeUsar($usuarioId);

        return $respuesta;
    }

    public function obtenerConfiguracionesInicialArbol()
    {
        $respuesta = new stdClass();
        $respuesta->periodo = ResultadoEvaluacionNegocio::create()->completarPeriodos(PeriodoNegocio::create()->getAll());
        return $respuesta;
    }

    /** Los reportes devuelven cada fila con el resultado calculado segun la composicion del periodo. */
    public function obtenerReporteXPeriodoInmediato($periodoId, $usuarioId)
    {
        return ResultadoEvaluacionNegocio::create()->completarFilas(
            Reporte::create()->obtenerReporteXPeriodoInmediato($periodoId, $usuarioId), $periodoId);
    }
    public function obtenerReporteXPeriodoEvaluacionPeriodoPrueba($periodoId, $usuarioId)
    {
        $respuesta = Reporte::create()->obtenerReporteXPeriodoEvaluacionPeriodoPrueba($periodoId, $usuarioId);
        return $respuesta;
    }

    public function obtenerReporteXPeriodoTotal($periodoId, $usuarioId)
    {
        return ResultadoEvaluacionNegocio::create()->completarFilas(
            Reporte::create()->obtenerReporteXPeriodoTotal($periodoId, $usuarioId), $periodoId);
    }

    /**
     * $estrategica: solo quienes hoy ocupan un puesto estrategico (PosicionEstrategicaNegocio valida el perfil).
     * $estadoFuncion: estados de la evaluacion de funciones del puesto (lista o "-1" = todos), ver estadosFuncion.
     */
    public function obtenerReporteXPeriodoRRHH($periodoId, $usuarioId, $areaId, $subAreaId, $colaboradorId, $estadoDesempeñoId, $estadoPotencialId, $estrategica = null, $estadoFuncion = null)
    {
        $estrategica = PosicionEstrategicaNegocio::create()->validarFiltro($usuarioId, $estrategica);
        if ($estadoDesempeñoId == "-1") {
            $estadosDesempeñoIds = $estadoDesempeñoId;
        } else {
            $estadosDesempeñoIds = Util::convertirArrayXCadena($estadoDesempeñoId);
        }
        if ($estadoPotencialId == "-1") {
            $estadoPotencialIds = $estadoPotencialId;
        } else {
            $estadoPotencialIds = Util::convertirArrayXCadena($estadoPotencialId);
        }
        $filas = ResultadoEvaluacionNegocio::create()->completarFilas(Reporte::create()->obtenerReporteXPeriodoRRHH(
            $periodoId, $usuarioId, $areaId, $subAreaId, $colaboradorId, $estadosDesempeñoIds, $estadoPotencialIds), $periodoId);
        $filas = $this->filtrarEstadoFuncion($filas, $estadoFuncion);
        return $estrategica ? PosicionEstrategicaNegocio::create()->filtrarFilas($filas) : $filas;
    }

    /**
     * Estados de la evaluacion de funciones del puesto para el filtro, en el orden del flujo. "Por calibrar" solo
     * existe si la calibracion es obligatoria (FUNCIONES_CALIBRACION_OBLIGATORIA = 1): la evaluacion finalizada cuenta
     * recien cuando Talento Humano la calibra. Los nombres los pone la pantalla (EF_ESTADOS de visor_funcion.js).
     */
    public function estadosFuncion()
    {
        $estados = EvaluacionFuncionNegocio::ESTADOS;
        if (EvaluacionFuncionNegocio::create()->calibracionObligatoria()) {
            array_splice($estados, array_search('FINALIZADA', $estados), 0, ['POR_CALIBRAR']);
        }
        return $estados;
    }

    /** Filas cuya evaluacion de funciones esta en alguno de los estados pedidos (sin evaluacion = SIN_INICIAR). */
    private function filtrarEstadoFuncion($filas, $estados)
    {
        $estados = is_array($estados) ? $estados : explode(',', (string) $estados);
        $estados = array_values(array_diff(array_map('trim', $estados), ['', '-1']));
        if (empty($estados) || !is_array($filas)) {
            return $filas;
        }
        return array_values(array_filter($filas, function ($fila) use ($estados) {
            $estado = empty($fila['funcion_estado']) ? 'SIN_INICIAR' : $fila['funcion_estado'];
            return in_array($estado, $estados, true);
        }));
    }

    public function obtenerReporteXPeriodoDesempenio($periodoId, $usuarioId)
    {
        $respuesta = Reporte::create()->obtenerReporteXPeriodoDesempenio($periodoId, $usuarioId);
        return $respuesta;
    }

    public function guardarComentario($evaluacionId, $comentario)
    {
        $respuesta = Reporte::create()->guardarComentario($evaluacionId, $comentario);
        return $respuesta;
    }

    // public function obtenerEstructuraOrganizacional($usuarioId, $periodoId)
    // {
    //     if (ObjectUtil::isEmpty($periodoId)) {
    //         $dataPeriodo = Periodo::create()->obtenerPeriodoActivo();
    //         $periodoId = $dataPeriodo[0]['periodo_id'];
    //     }

    //     $data = [];
    //     $dataArea = [];
    //     $dataSubArea = [];
    //     //        $empresa = Empresa::create()->obtenerEmpresaXUsuario($usuarioId);
    //     /* $empresa = Empresa::create()->obtenerEmpresaActivos(); */
    //     $empresa = Empresa::create()->obtenerEmpresaActivosXPeriodo($periodoId);
    //     foreach ($empresa as $index => $item) {
    //         $data[$index]['descripcion'] = $item['razon_social'];
    //         $data[$index]['id'] = $item['id'];
    //         $data[$index]['tipo'] = 1;
    //         $data[$index]['porcentaje'] = round(($item['total_evaluados'] / $item['total_participantes']) * 100, 2);
    //         $empresaId = $item['id'];
    //         $area = Area::create()->obtenerAreaXEmpresaXPeriodoId($empresaId, $periodoId);
    //         $dataArea = [];
    //         foreach ($area as $indice => $elemento) {
    //             $dataArea[$indice]['id'] = $elemento['area_id'];
    //             $dataArea[$indice]['descripcion'] = $elemento['empresa'];
    //             $dataArea[$indice]['tipo'] = 2;
    //             $dataArea[$indice]['porcentaje'] = round(($elemento['total_evaluados'] / $elemento['total_participantes']) * 100, 2);
    //             $areaId = $elemento['area_id'];
    //             $subarea = SubArea::create()->obtenerSubAreaXAreaXPeriodoId($areaId, $periodoId);


    //             $dataSubArea = [];
    //             foreach ($subarea as $numero => $registro) {
    //                 $dataSubArea[$numero]['id'] = $registro['sub_area_id'];
    //                 $dataSubArea[$numero]['descripcion'] = $registro['descripcion'];
    //                 $dataSubArea[$numero]['tipo'] = 3;
    //                 $dataSubArea[$numero]['porcentaje'] = round(($registro['total_evaluados'] / $registro['total_participantes']) * 100, 2);
    //             }

    //             if (!ObjectUtil::isEmpty($subarea)) {
    //                 $dataArea[$indice]['hijos'] = $dataSubArea;
    //             }


    //         }
    //         $data[$index]['hijos'] = $dataArea;
    //     }
    //     return $data;
    // }





    /**
     * Reporte general: arbol empresa > area > sub area (activas) con el porcentaje de colaboradores evaluados del
     * periodo en cada nodo. El avance sale del calculo central (una consulta por periodo); antes cada nodo
     * recalculaba sus evaluados con un procedimiento propio y una regla fija de objetivos.
     */
    public function obtenerEstructuraOrganizacional($usuarioId, $periodoId)
    {
        $avance = ResultadoEvaluacionNegocio::create()->avancePorEstructura(ObjectUtil::isEmpty($periodoId) ? null : $periodoId);
        $porcentaje = function ($nivel, $id) use ($avance) {
            $nodo = isset($avance[$nivel][(int) $id]) ? $avance[$nivel][(int) $id] : null;
            return $nodo === null || $nodo['participantes'] === 0 ? 0 : round($nodo['evaluados'] / $nodo['participantes'] * 100, 2);
        };

        $subAreasXArea = [];
        foreach ((array) SubArea::create()->obtenerActivos() as $subArea) {
            $subAreasXArea[(int) $subArea['area_id']][] = [
                'id' => $subArea['id'], 'descripcion' => $subArea['descripcion'], 'tipo' => 3,
                'porcentaje' => $porcentaje('sub_area', $subArea['id']),
            ];
        }
        $areasXEmpresa = [];
        foreach ((array) Area::create()->obtenerActivos() as $area) {
            $nodo = ['id' => $area['id'], 'descripcion' => $area['descripcion'], 'tipo' => 2, 'porcentaje' => $porcentaje('area', $area['id'])];
            if (!empty($subAreasXArea[(int) $area['id']])) {
                $nodo['hijos'] = $subAreasXArea[(int) $area['id']];
            }
            $areasXEmpresa[(int) $area['empresa_id']][] = $nodo;
        }
        $data = [];
        foreach ((array) Empresa::create()->obtenerEmpresaActivos() as $empresa) {
            $data[] = [
                'descripcion' => $empresa['razon_social'], 'id' => $empresa['id'], 'tipo' => 1,
                'porcentaje' => $porcentaje('empresa', $empresa['id']),
                'hijos' => isset($areasXEmpresa[(int) $empresa['id']]) ? $areasXEmpresa[(int) $empresa['id']] : [],
            ];
        }
        return $data;
    }

    public function obtenerConfiguracionesInicialesGrafico($usuarioId)
    {
        $respuesta = new stdClass();
        $respuesta->periodo = ResultadoEvaluacionNegocio::create()->completarPeriodos(PeriodoNegocio::create()->getAll());
        $respuesta->colaboradores = Usuario::create()->obtenerParticipantesRegistrados();
        return $respuesta;
    }
    /** Evolucion del colaborador: una fila por periodo, con el resultado calculado segun la composicion de ese periodo. */
    public function obtenerGraficoPorColaborador($colaboradorId)
    {
        $periodos = [];
        foreach ((array) Periodo::create()->obtenerPeriodos() as $periodo) {
            $periodos[$periodo['periodo']] = (int) $periodo['id'];
        }
        $filas = [];
        foreach ((array) Reporte::create()->obtenerEvaluacionGraficos($colaboradorId) as $fila) {
            $periodoId = isset($periodos[$fila['periodo']]) ? $periodos[$fila['periodo']] : null;
            $completa = $periodoId === null ? [$fila] : ResultadoEvaluacionNegocio::create()->completarFilas([$fila], $periodoId);
            $filas[] = $completa[0];
        }
        return $filas;
    }
    public function obtenerConfiguracionesInicialesCapacitacion()
    {
        $respuesta = new stdClass();
        $respuesta->periodo = ResultadoEvaluacionNegocio::create()->completarPeriodos(PeriodoNegocio::create()->getAll());
        $respuesta->colaboradores = Usuario::create()->obtenerParticipantesRegistrados();
        return $respuesta;
    }

    public function obtenerCapacitacionesXFiltros($colaboradorId, $periodoId)
    {

        $respuesta = Reporte::create()->obtenerCapacitacionesXFiltros($colaboradorId, $periodoId);
        return $respuesta;
    }
    public function obtenerCapacitacionesXId($id)
    {

        $respuesta = Reporte::create()->obtenerCapacitacionesXId($id);
        return $respuesta;
    }


    public function exportarExcelCapacitaciones( $respuesta)
    {

        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException("No existe datos para exportar");
        } else {
            return $this->crearReporteExcelCapacitaciones($respuesta);
        }
    }

    private function crearReporteExcelCapacitaciones($respuesta)
    {
        $this->estilosExcel();

        $objPHPExcel = new PHPExcel();
        $dataCapacitaciones = $respuesta;

        $i = 1;
        // Aplicar estilo sin bordes a toda la hoja
        $sheet = $objPHPExcel->getActiveSheet();
        //  $highestRow = $sheet->getHighestRow(); // Obtener el número de la fila más alta
        //  $highestColumn = $sheet->getHighestColumn(); // Obtener la columna más alta (en letra)

        $sheet->getStyle('A1:Z200')->applyFromArray(
            array(
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => array(
                            'rgb' => 'FFFFFF'
                        )
                    )
                )
            )
        );

        $i += 1;
        $objPHPExcel->getActiveSheet()->mergeCells('B2:V2');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B2', 'NECESIDAD DE CAPACITACIONES PERIODO ' . $dataCapacitaciones[0]["evaluacion_periodo"]);

        $objPHPExcel->getActiveSheet()->getStyle('B2:V2')->applyFromArray($this->estiloBackgroundRojoLetrasBlancas);




        $objPHPExcel->getActiveSheet()->mergeCells('B4:C4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B4', 'Colaborador');
        $objPHPExcel->getActiveSheet()->getStyle('B4:C4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('D4:G4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('D4', 'Nombre de la capacitación');
        $objPHPExcel->getActiveSheet()->getStyle('D4:G4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        $objPHPExcel->getActiveSheet()->mergeCells('H4:K4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('H4', 'Descripción de los temas que requiere desarrollar');
        $objPHPExcel->getActiveSheet()->getStyle('H4:K4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('L4:P4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L4', 'Competencia tecnica y/o personal que atenderia esta capacitación');
        $objPHPExcel->getActiveSheet()->getStyle('L4:P4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        $objPHPExcel->getActiveSheet()->mergeCells('Q4:R4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('Q4', 'Propuesto por');
        $objPHPExcel->getActiveSheet()->getStyle('Q4:R4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('S4:T4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('S4', 'Tipo evaluador');
        $objPHPExcel->getActiveSheet()->getStyle('S4:T4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);

        $objPHPExcel->getActiveSheet()->mergeCells('U4:V4');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('U4', 'Fecha creación');
        $objPHPExcel->getActiveSheet()->getStyle('U4:V4')->applyFromArray($this->estiloBackgroundAzulLetrasBlancasCentrado);


        // ESTABLECER EL ALTO DE LAS FILAS

        $objPHPExcel->getActiveSheet()->getRowDimension(4)->setRowHeight(30); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(5)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(6)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(7)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(8)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(9)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(10)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(11)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(12)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(13)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(14)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(15)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(16)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(17)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(18)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(19)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(20)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(21)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(22)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(23)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(24)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(25)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(26)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(27)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(28)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(29)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        $objPHPExcel->getActiveSheet()->getRowDimension(30)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades




        // ESTABLECER EL ANCHO DE LAS COLUMNAS
        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(6.43); // Ancho de la columna A
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(18);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(18);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(16.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(17.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(11.43);

        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(15.43);
        $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(13.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(20.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(23.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(13.29);
        $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(17.14);
        $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(20.14);
        $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(20.14);


        $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setWidth(17.86);
        $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setWidth(17.86);






        $i += 3;

        $contador = 1;
        $pesoIncrementable = 0;


        foreach ($dataCapacitaciones as $detalle) {

            // DETALLE IZQUIERDA 
            $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, $detalle["nombres"]);
            $objPHPExcel->getActiveSheet()->mergeCells('B' . $i . ':C' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('B' . $i . ':C' . $i)->applyFromArray($this->estiloTituloConBorde);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, $detalle["nombre"]);
            $objPHPExcel->getActiveSheet()->mergeCells('D' . $i . ':G' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('D' . $i . ':G' . $i)->applyFromArray($this->estiloTituloConBorde);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('H' . $i, $detalle["descripcion"]);
            $objPHPExcel->getActiveSheet()->mergeCells('H' . $i . ':K' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('H' . $i . ':K' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, ' ' . $detalle['justificacion']);
            $objPHPExcel->getActiveSheet()->mergeCells('L' . $i . ':P' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('L' . $i . ':P' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('Q' . $i, ' ' . $detalle["evaluador_nombre"]);
            $objPHPExcel->getActiveSheet()->mergeCells('Q' . $i . ':R' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('Q' . $i . ':R' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('S' . $i, ' ' . $detalle["evaluador_descripcion"]);
            $objPHPExcel->getActiveSheet()->mergeCells('S' . $i . ':T' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('S' . $i . ':T' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('U' . $i, ' ' . $detalle["fecha_creacion"]);
            $objPHPExcel->getActiveSheet()->mergeCells('U' . $i . ':V' . $i);
            $objPHPExcel->getActiveSheet()->getStyle('U' . $i . ':V' . $i)->applyFromArray($this->estiloTituloConBorde);

            $i += 1;
            $contador++;
        }


        $i += 4;


        $objPHPExcel->getActiveSheet()->setTitle("Capacitaciones");
        // Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
        $objPHPExcel->setActiveSheetIndex(0);
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');

        // Cambiar el nombre del archivo aquí
        $nombreArchivo =   'capacitaciones_Usuarios.xlsx'; // Genera un nombre de archivo único basado en la fecha y hora actual

        // Guarda el archivo con el nuevo nombre
        $objWriter->save(__DIR__ . '/../../util/formatos/' . $nombreArchivo);


        return $nombreArchivo;
    }

    private function estilosExcel()
    {



        $this->estiloBackgroundRojoLetrasBlancas = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 14,
                'color' => array('rgb' => 'FFFFFF'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => 'C00000') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );

        $this->estiloBackgroundAzulLetrasBlancasCentrado = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'bold' => true,
                'size' => 12,
                'color' => array('rgb' => 'FFFFFF'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' => '44546A') // Color de fondo rojo
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );

        $this->estiloTituloConBorde = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'size' => 10,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );


        $this->estiloTituloConBordeCentrado = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'size' => 12,
                'bold' => true,

                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
        $this->estiloTituloConBordeDerecha = array(
            'font' => array(
                'name' => 'Bierstadt Display',
                'size' => 10,
                'color' => array('rgb' => '000000'),

            ),
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_RIGHT,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                'wrap' => FALSE
            ),
            'borders' => array(
                'allborders' => array(
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '000000'
                    )
                )
            )
        );
    }


    public function exportarExcelTalentoHumano($periodoId, $usuarioId, $areaId, $subAreaId, $colaboradorId, $estadoDesempeñoId, $estadoPotencialId, $tipo, $estrategica = null, $estadoFuncion = null)
    {
        // tipo = 0 (buscador depende de los filtros ) |  1 (Todos ) | 2 (administrativos que sean diferente de categoria_id 4) | 4 (solo operativos)
        // "Posiciones estrategicas" se respeta en todos: define a quienes abarca el reporte
        $estrategica = PosicionEstrategicaNegocio::create()->validarFiltro($usuarioId, $estrategica);
        $data = [];
        if ($tipo == 0) {
            $data = self::obtenerReporteXPeriodoRRHH($periodoId, $usuarioId, $areaId, $subAreaId, $colaboradorId, $estadoDesempeñoId, $estadoPotencialId, $estrategica, $estadoFuncion);
        } else {
            $data = self::obtenerReporteXPeriodoRRHH($periodoId, null, null, null, null, '-1', '-1');
            if (!is_array($data)) {
                $data = [];
            }
            if ($estrategica) {
                $data = PosicionEstrategicaNegocio::create()->filtrarFilas($data);
            }
            if ($tipo == 2) {
                $data = array_values(array_filter($data, fn($item) => isset($item['categoria_id']) && $item['categoria_id'] != 4));
            } elseif ($tipo == 4) {
                $data = array_values(array_filter($data, fn($item) => isset($item['categoria_id']) && $item['categoria_id'] == 4));
            }
        }

        if (ObjectUtil::isEmpty($data)) {
            throw new WarningException("No existe datos para exportar");
        } else {
            return $this->crearReporteExcelTalentoHumano($data, $tipo, $periodoId, $estrategica);
        }
    }

    private function crearReporteExcelTalentoHumano($data, $tipo, $periodoId = null, $estrategica = false)
    {
        $data;
        $this->estilosExcel();

        $objPHPExcel = new PHPExcel();

        $i = 1;
        // Aplicar estilo sin bordes a toda la hoja
        $sheet = $objPHPExcel->getActiveSheet();
        //  $highestRow = $sheet->getHighestRow(); // Obtener el número de la fila más alta
        //  $highestColumn = $sheet->getHighestColumn(); // Obtener la columna más alta (en letra)

        $sheet->getStyle('A1:Z200')->applyFromArray(
            array(
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => array(
                            'rgb' => 'FFFFFF'
                        )
                    )
                )
            )
        );

        $finColumna = 'P';
        // tipo = 0 (buscador depende de los filtros ) |  1 (Todos ) | 2 (administrativos que sean diferente de categoria_id 4) | 4 (solo operativos)
        if ($tipo == 2) {
            $descripcion = 'ADMINISTRATIVOS';
        } elseif ($tipo == 4) {
            $descripcion = 'OPERATIVOS';
        } else {
            $descripcion = '';
        }
        if ($estrategica) {
            $descripcion = trim($descripcion . ' - POSICIONES ESTRATÉGICAS', ' -');
        }


        $i += 1;
        $objPHPExcel->getActiveSheet()->mergeCells('B2:' . $finColumna . '2');
        $objPHPExcel->setActiveSheetIndex()->setCellValue('B2', 'REPORTE TALENTO HUMANO ' . $descripcion);
        $objPHPExcel->getActiveSheet()->getStyle('B2:' . $finColumna . '2')->applyFromArray($this->estiloTituloConBordeCentrado);


        $objPHPExcel->setActiveSheetIndex()->setCellValue('B3', 'USUARIO');
        $objPHPExcel->getActiveSheet()->getStyle('B3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('C3', 'TIPO USUARIO');
        $objPHPExcel->getActiveSheet()->getStyle('C3')->applyFromArray($this->estiloTituloConBordeCentrado);

        $objPHPExcel->setActiveSheetIndex()->setCellValue('D3', 'MATRIZ 9BOX');
        $objPHPExcel->getActiveSheet()->getStyle('D3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('E3', 'NOMENCLATURA 9BOX');
        $objPHPExcel->getActiveSheet()->getStyle('E3')->applyFromArray($this->estiloTituloConBordeCentrado);

        $objPHPExcel->setActiveSheetIndex()->setCellValue('F3', 'CARGO');
        $objPHPExcel->getActiveSheet()->getStyle('F3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $encabezados = $this->encabezadosExcelTalentoHumano($periodoId);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('G3', $encabezados['desempenio']);
        $objPHPExcel->getActiveSheet()->getStyle('G3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('H3', 'JEFE');
        $objPHPExcel->getActiveSheet()->getStyle('H3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('I3', $encabezados['competencias_jefe']);
        $objPHPExcel->getActiveSheet()->getStyle('I3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('J3', 'CAPACITACIONES JEFE');
        $objPHPExcel->getActiveSheet()->getStyle('J3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('K3', 'COMENTARIOS JEFE');
        $objPHPExcel->getActiveSheet()->getStyle('K3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('L3', 'EVALUADOR ASIGNADO');
        $objPHPExcel->getActiveSheet()->getStyle('L3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('M3', $encabezados['competencias_asignado']);
        $objPHPExcel->getActiveSheet()->getStyle('M3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('N3', $encabezados['potencial']);
        $objPHPExcel->getActiveSheet()->getStyle('N3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('O3', 'CAPACITACIONES ASIGNADO');
        $objPHPExcel->getActiveSheet()->getStyle('O3')->applyFromArray($this->estiloTituloConBordeCentrado);
        $objPHPExcel->setActiveSheetIndex()->setCellValue('P3', 'COMENTARIO ASIGNADO');
        $objPHPExcel->getActiveSheet()->getStyle('P3')->applyFromArray($this->estiloTituloConBordeCentrado);


        $i += 2;

        $contador = 1;
        foreach (ResultadoEvaluacionNegocio::create()->completarFilas($data, $periodoId) as $temp) {

            $desempeño = $this->valorExcel($temp['valor_desempenio']);
            $totalPotencial = $this->valorExcel($temp['valor_potencial']);
            $potencialJefe = $this->valorExcel($temp['valor_competencias_jefe']);
            $potencialasignado = $this->valorExcel($temp['valor_competencias_asignado']);
            // Operario sin evaluacion de competencias en el periodo (regla del periodo): sin potencial
            $sufijoPotencial = $temp['sin_competencias'] ? '' : '%';
            if ($temp['sin_competencias']) {
                $totalPotencial = $potencialJefe = $potencialasignado = 'NO APLICA';
            }
            $matriz = $this->matrizExcel($temp, $periodoId);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('B' . $i, $temp["cod_ad"]);
            $objPHPExcel->getActiveSheet()->getStyle('B' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('C' . $i, $temp['categoria_id'] == 4 ? 'Operativo' : 'Administrativo');
            $objPHPExcel->getActiveSheet()->getStyle('C' . $i)->applyFromArray($this->estiloTituloConBorde);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('D' . $i, $matriz->valor);
            $objPHPExcel->getActiveSheet()->getStyle('D' . $i)->applyFromArray( array(
                'font' => array(
                    'name' => 'Bierstadt Display',
                    'size' => 12,
                    'bold' => true,
                    'color' => array('rgb' => '000000'),
    
                ),
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                    'wrap' => FALSE
                ),
                'borders' => array(
                    'allborders' => array(
                        'style' => PHPExcel_Style_Border::BORDER_THIN,
                        'color' => array(
                            'rgb' => '000000'
                        )
                    )
                        ),
                 'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => array('rgb' =>$matriz->color) // Color de fondo rojo
            ),
            ));

            $objPHPExcel->setActiveSheetIndex()->setCellValue('E' . $i, $matriz->titulo);
            $objPHPExcel->getActiveSheet()->getStyle('E' . $i)->applyFromArray($this->estiloTituloConBorde);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('F' . $i, $temp["cargo_descripcion"]);
            $objPHPExcel->getActiveSheet()->getStyle('F' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('G' . $i, $desempeño . '%');
            $objPHPExcel->getActiveSheet()->getStyle('G' . $i)->getNumberFormat()->setFormatCode('0.00%');
            $objPHPExcel->getActiveSheet()->getStyle('G' . $i)->applyFromArray($this->estiloTituloConBordeDerecha);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('H' . $i, ' ' . $temp['usuario_jefe_nombre']);
            $objPHPExcel->getActiveSheet()->getStyle('H' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('I' . $i, ' ' . $potencialJefe . $sufijoPotencial);
            $objPHPExcel->getActiveSheet()->getStyle('I' . $i)->getNumberFormat()->setFormatCode('0.00%');
            $objPHPExcel->getActiveSheet()->getStyle('I' . $i)->applyFromArray($this->estiloTituloConBordeDerecha);

            // $objPHPExcel->setActiveSheetIndex()->setCellValue('G' . $i, ' ' . $temp["capacitacionesJefe"]);
            // $objPHPExcel->getActiveSheet()->getStyle('G' . $i)->applyFromArray($this->estiloTituloConBorde);

            $capacitacionesJefe = str_replace(',', " - " . PHP_EOL, $temp["capacitacionesJefe"]);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('J' . $i, ' ' . $capacitacionesJefe);
            $objPHPExcel->getActiveSheet()->getStyle('J' . $i)->getAlignment()->setWrapText(true);
            $objPHPExcel->getActiveSheet()->getStyle('J' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('K' . $i, ' ' . $temp["comentarioJefe"]);
            $objPHPExcel->getActiveSheet()->getStyle('K' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('L' . $i, ' ' . $temp["usuario_asignado_nombre"]);
            $objPHPExcel->getActiveSheet()->getStyle('L' . $i)->applyFromArray($this->estiloTituloConBorde);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('M' . $i, ' ' .  $potencialasignado . $sufijoPotencial);
            $objPHPExcel->getActiveSheet()->getStyle('M' . $i)->getNumberFormat()->setFormatCode('0.00%');
            $objPHPExcel->getActiveSheet()->getStyle('M' . $i)->applyFromArray($this->estiloTituloConBordeDerecha);


            $objPHPExcel->setActiveSheetIndex()->setCellValue('N' . $i, ' ' .  $totalPotencial . $sufijoPotencial);
            $objPHPExcel->getActiveSheet()->getStyle('N' . $i)->getNumberFormat()->setFormatCode('0.00%');
            $objPHPExcel->getActiveSheet()->getStyle('N' . $i)->applyFromArray($this->estiloTituloConBordeDerecha);

            $capacitacionesAsignado = str_replace(',', "  " . PHP_EOL, $temp["capacitacionesAsignado"]);
            $objPHPExcel->setActiveSheetIndex()->setCellValue('O' . $i, ' ' . $capacitacionesAsignado);
            $objPHPExcel->getActiveSheet()->getStyle('O' . $i)->getAlignment()->setWrapText(true);
            $objPHPExcel->getActiveSheet()->getStyle('O' . $i)->applyFromArray($this->estiloTituloConBorde);

            $objPHPExcel->setActiveSheetIndex()->setCellValue('P' . $i, ' ' . $temp["comentarioAsignado"]);
            $objPHPExcel->getActiveSheet()->getStyle('P' . $i)->applyFromArray($this->estiloTituloConBorde);


            $objPHPExcel->getActiveSheet()->getRowDimension($i)->setRowHeight(-1);

            $i += 1;
            $contador++;
        }


        $i += 4;


        // ESTABLECER EL ALTO DE LAS FILAS

        // $objPHPExcel->getActiveSheet()->getRowDimension(2)->setRowHeight(30); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(3)->setRowHeight(30); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(4)->setRowHeight(30); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(5)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(6)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(7)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(8)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(9)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(10)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(11)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(12)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(13)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(14)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(15)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(16)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(17)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(18)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(19)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(20)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(21)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(22)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(23)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(24)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(25)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(26)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(27)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(28)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(29)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades
        // $objPHPExcel->getActiveSheet()->getRowDimension(30)->setRowHeight(28); // Ajusta el valor de 40 según tus necesidades




        // ESTABLECER EL ANCHO DE LAS COLUMNAS
        // $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(6.43); // Ancho de la columna A
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(40);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(25);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(15);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(50);
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(45);
        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(20);
        $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(40);
        $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(32);
        $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(60);
        $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(60);
        $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(37);
        $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(35);
        $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(30);
        $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(60);
        $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setWidth(60);


        $objPHPExcel->getActiveSheet()->setTitle("REPORTE TALENTO HUMANO");
        // Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
        $objPHPExcel->setActiveSheetIndex(0);
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');

        // Cambiar el nombre del archivo aquí
        $nombreArchivo =   'reporte_talento_humano.xlsx'; // Genera un nombre de archivo único basado en la fecha y hora actual

        // Guarda el archivo con el nuevo nombre
        $objWriter->save(__DIR__ . '/../../util/formatos/' . $nombreArchivo);
        return $nombreArchivo;
    }


    /**
     * Encabezados de las columnas de resultado del Excel de Talento Humano con la composicion del periodo;
     * el porcentaje es la parte del puntaje total (desempeño + potencial) que aporta cada columna.
     */
    private function encabezadosExcelTalentoHumano($periodoId)
    {
        $resultados = ResultadoEvaluacionNegocio::create();
        $composicion = $resultados->obtenerComposicion($periodoId);
        $total = $composicion['X']['maximo'] + $composicion['Y']['maximo'];
        $parte = function ($eje, $peso = 100) use ($composicion, $total) {
            return $total > 0 ? rtrim(rtrim(number_format($composicion[$eje]['maximo'] * $peso / $total, 2, '.', ''), '0'), '.') : '0';
        };
        return [
            'desempenio' => '%' . mb_strtoupper($composicion['X']['nombre'], 'UTF-8') . ' (' . $parte('X') . '%): '
                . mb_strtoupper($resultados->describirEje($periodoId, 'X'), 'UTF-8'),
            'competencias_jefe' => '%COMPETENCIAS JEFE (' . $parte('Y', $resultados->pesoComponente($periodoId, 'COMPETENCIAS_JEFE')) . '%)',
            'competencias_asignado' => '%COMPETENCIAS ASIGNADO (' . $parte('Y', $resultados->pesoComponente($periodoId, 'COMPETENCIAS_ASIGNADO')) . '%)',
            'potencial' => 'TOTAL %' . mb_strtoupper($composicion['Y']['nombre'], 'UTF-8'),
        ];
    }

    /** Valor de un eje para el Excel (0 si aun no hay evaluacion, como antes). */
    private function valorExcel($valor)
    {
        return $valor === null ? 0 : $valor;
    }

    /**
     * Cuadrante del 9Box de la fila; "PENDIENTE" si aun no tiene ninguna evaluacion y "NO APLICA" si no se ubica en la
     * matriz (operario sin evaluacion de competencias en el periodo).
     */
    private function matrizExcel(array $fila, $periodoId)
    {
        $sinMatriz = isset($fila['en_matriz']) && !$fila['en_matriz'];
        if ($sinMatriz || ($fila['valor_desempenio'] === null && $fila['valor_potencial'] === null)) {
            $matriz = new stdClass();
            $matriz->valor = '-';
            $matriz->titulo = $sinMatriz ? 'NO APLICA (SIN EVALUACIÓN DE COMPETENCIAS)' : 'PENDIENTE';
            $matriz->color = 'FFFFFF';
            return $matriz;
        }
        return EvaluacionNegocio::create()->obtenerValorNineBox($this->valorExcel($fila['valor_desempenio']),
            $this->valorExcel($fila['valor_potencial']), $periodoId);
    }

    /**
     * Valores de los ejes del 9Box de todos los evaluados del periodo (sin quienes no se ubican en la matriz: operarios
     * sin evaluacion de competencias en el periodo).
     *
     * @return array lista de [desempeño, potencial]
     */
    public function obtenerEjesNineBoxXPeriodo($periodoId)
    {
        $valores = [];
        foreach (ResultadoEvaluacionNegocio::create()->obtenerResultados($periodoId) as $resultado) {
            if ($resultado['en_matriz'] && ($resultado['valor_desempenio'] !== null || $resultado['valor_potencial'] !== null)) {
                $valores[] = [(float) $resultado['valor_desempenio'], (float) $resultado['valor_potencial']];
            }
        }
        return $valores;
    }
}
