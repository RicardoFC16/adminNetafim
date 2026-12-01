<?php

require_once __DIR__ . '/../../modelo/9box/Evaluacion.php';
require_once __DIR__ . '/../../modelo/9box/Cargo.php';
require_once __DIR__ . '/../../modelo/9box/Categoria.php';
require_once __DIR__ . '/../../modelo/9box/AsignarEvaluacion.php';
require_once __DIR__ . '/../../modelo/9box/Pregunta.php';
require_once __DIR__ . '/../../modelo/9box/Anio.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/9box/Competencia.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/NineBoxNegocio.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/PosicionEstrategicaNegocio.php';

class EvaluacionNegocio extends ModeloNegocioBase
{
    /**
     * Estados del periodo (periodo.estado) en que se activan, agregan y copian evaluaciones. En uno cerrado o anulado sus
     * evaluaciones quedan cerradas (sp_evaluacion_periodo_sincronizar).
     */
    const PERIODO_ABIERTO = 1;
    const PERIODO_PROGRAMADO = 4;

    public function getAll($evaluacionId, $usuarioId)
    {
        return Evaluacion::create()->getAll($evaluacionId, $usuarioId);
    }

    public function guardarEvaluacionNegocio($anioId, $usuarioId, $estado, $usuarioCreacion)
    {
        return Evaluacion::create()->guardarEvaluacionNegocio($anioId, $usuarioId, $estado, $usuarioCreacion);
    }

    public function delete($evaluacionId)
    {
        return Evaluacion::create()->delete($evaluacionId);
    }

    public function getAllPreguntas($evaluacionId)
    {
        return Pregunta::create()->getAll($evaluacionId);
    }

    public function savePregunta($formatoId, $evaluacionId, $valor, $estado, $usuarioCreacion)
    {
        return Pregunta::create()->guardarPreguntaNegocio($formatoId, $evaluacionId, $valor, $estado, $usuarioCreacion);
    }

    public function savePreguntas($evaluacionId, $preguntas, $enviar, $usuarioCreacion)
    {
        if (ObjectUtil::isEmpty($preguntas))
            throw new WarningException("No se especificaron preguntas para guardar");
        if ((int) $enviar !== 3) {
            $valida = Evaluacion::create()->valida($evaluacionId);
            if (ObjectUtil::isEmpty($valida)) {
                throw new WarningException("No se puedo validar");
            } else {
                if ($valida[0]["vout_estado"] == 0) {
                    throw new WarningException($valida[0]["vout_mensaje"]);
                }
            }
        }
        foreach ($preguntas as $pregunta) {
            Pregunta::create()->guardarPreguntaNegocio($pregunta['formato_id'], $evaluacionId, $pregunta['valor'], 1, $usuarioCreacion);
        }
        if ($enviar) {
            $this->setMensajeEmergente(Evaluacion::create()->finaliza($evaluacionId));
        } else
            $this->setMensajeEmergente("Las preguntas se registraron de manera correcta");
    }

    public function reporteGetInmediato($usuarioId)
    {
        return Evaluacion::create()->reporteGetInmediato($usuarioId);
    }

    public function reporteGetTotal($usuarioId)
    {
        $evaluaciones = Evaluacion::create()->reporteGetInmediato($usuarioId);
        foreach ($evaluaciones as $evaluacion) {
            $evaluacionesHijos = $this->reporteGetTotal($evaluacion['usuario_id']);
            $evaluaciones = $this->reporteGetTotalAdd($evaluaciones, $evaluacionesHijos);
        }
        return $evaluaciones;
    }

    public function reporteGetRRHH($usuarioId)
    {
        return Evaluacion::create()->reporteGetRRHH($usuarioId);
    }

    private function reporteGetTotalAdd($evaluaciones, $evaluacionesHijos)
    {
        if (!ObjectUtil::isEmpty($evaluacionesHijos)) {
            foreach ($evaluacionesHijos as $evaluacionHijo) {
                array_push($evaluaciones, $evaluacionHijo);
            }
        }
        return $evaluaciones;
    }

    public function reporteGetNineBox($evaluacionValor, $prpValor)
    {
        if (ObjectUtil::isEmpty($evaluacionValor) || !is_numeric($evaluacionValor))
            throw new WarningException("El valor de la evaluación no es correcto");
        if (ObjectUtil::isEmpty($prpValor) || !is_numeric($prpValor))
            throw new WarningException("El valor de PRP no es correcto");

        if ($evaluacionValor > 80) {
            if ($prpValor == 1 || $prpValor == 2) {
                return $this->reporteGetNineBoxReturn("B3", "B3 NEW AT THE POSITION", "USUALLY, THIS IS THE SITUATION OF AN EMPLOYEE WHO IS NEW AT THE POSITION. SO, HE/SHE PRESENTS LOW PERFORMANCE – DUE TO HIS/HER ADAPTATION – BUT HIGH POTENTIAL. IF THE EMPLOYEE IS NOT NEW AT THE POSITION, IT IS IMPORTANT TO INVESTIGATE THE INTERNAL AND EXTERNAL FACTORS THAT MAY BE INTERFERING ON THEIR PERFORMANCE. IT IS NECESSARY TO DEFINE AN ACTION PLAN TO SOLVE ANY PROBLEMS.");
            } else if ($prpValor == 3) {
                return $this->reporteGetNineBoxReturn("B6", "B6 POSSIBLE PROGRESSION AFTER ACHIEVING POTENTIAL", "THE EMPLOYEE HAS POTENTIAL, BUT THERE IS EVIDENCE OF NECESSARY IMPROVEMENTS ON HIS/HER PERFORMANCE. THUS, THE EMPLOYEE HAS THE POSSIBILITY OF PROGRESSING IN HIS/HER CAREER, BUT FIRST HE/SHE MUST GIVE CLEAR SIGNS OF BEING TURNING SUCH POTENTIAL INTO PERFORMANCE.");
            } else if ($prpValor == 4 || $prpValor == 5) {
                return $this->reporteGetNineBoxReturn("B9", "B9 POTENTIAL BEYOND THE POSITION", "HERE ARE THE HIGH-POTENTIAL PROFESSIONALS, THAT IS, THOSE GREAT TALENTS IN THE COMPANY. BESIDES THEIR HIGH PERFORMANCE, THEY ARE ABLE TO GROW EVEN MORE. THOSE PROFESSIONALS ARE READY TO TAKE NEW POSITIONS WITH HIGHER COMPLEXITY.");
            }
        } else if ($evaluacionValor > 51) {
            if ($prpValor == 1 || $prpValor == 2) {
                return $this->reporteGetNineBoxReturn("B2", "B2 POTENTIAL TO IMPROVE THE PERFORMANCE", "THE EMPLOYEE DOES NOT DELIVERY WHAT IS EXPECTED OF HIM/HER, BUT THERE IS EVIDENCE OF DEVELOPMENT POTENTIAL. THUS, IT IS RECOMMENDED TO INVEST ON TRAINING THE EMPLOYEE.");
            } else if ($prpValor == 3) {
                return $this->reporteGetNineBoxReturn("B5", "B5 POSSIBILITY TO CHANGE TO ANOTHER EQUALLY COMPLEX POSITION AFTER ACHIEVING POTENTIAL", "THE EMPLOYEE IS ON THE RIGHT TRACK, BUT IT IS NECESSARY TO TURN THE POTENTIAL INTO PERFORMANCE, TO DESERVE THE GROWTH AND RECOGNITION. ONCE AGAIN, THE IMPORTANCE OF THE LEADER’S FOLLOW-UP AND GUIDANCE IS HUGE.");
            } else if ($prpValor == 4 || $prpValor == 5) {
                return $this->reporteGetNineBoxReturn("B8", "B8 POSSIBLE CHANGE TO ANOTHER POSITION WITH THE SAME LEVEL OF COMPLEXITY", "THE EMPLOYEE HAS HIGH PERFORMANCE AND AVERAGE POTENTIAL. THIS MEANS THAT, BESIDES BEING RECOMMENDED TO PROVIDE THE EMPLOYEE WITH SALARY RECOGNITION, AS PART OF A POSITION AND SALARY PLAN, THERE MAY BE A POSITIONAL CHANGE, SUCH AS TRANSFERRING THE EMPLOYEE TO ANOTHER POSITION WITH THE SAME LEVEL OF COMPLEXITY.");
            }
        } else {
            if ($prpValor == 1 || $prpValor == 2) {
                return $this->reporteGetNineBoxReturn("B1", "B1 MAINTAINING THE EMPLOYEE IS AT RISK", "THE LEADERSHIP MUST INVEST ON VERY CLOSE FOLLOW-UP AND TRAINING TO THE EMPLOYEE, BEING ATTENTIVE TO ANY SIGNS OF EVOLUTION. IF NO EVOLUTION IS PRESENTED, THE EMPLOYEE MUST BE FIRED. MAYBE THE EMPLOYEE IS ON THE WRONG POSITION. ANALYZE THE POSSIBILITY AND REPLACE HIM/HER.");
            } else if ($prpValor == 3) {
                return $this->reporteGetNineBoxReturn("B4", "B4 AN GOOD EXPERT AT THE POSITION", "THIS EMPLOYEE IS FOCUSED ON THE EXECUTION OF HIS/HER ACTIVITIES, BUT HAS LITTLE POTENTIAL TO GROW. HERE, IT IS IMPORTANT TO BE ATTENTIVE TO THE EMPLOYEE’S AMBITION TO GROW. IF HE/SHE HAS AMBITION, BUT NO ACTION, THAT MAY BECOME A PROBLEM DUE TO HIS/HER AVERAGE PERFORMANCE AND LOW POTENTIAL. HIGH AMBITION + LOW POTENTIAL = FRUSTRATION. THE MANAGER MUST FOLLOW UP THE EMPLOYEE IN THIS CASE.");
            } else if ($prpValor == 4 || $prpValor == 5) {
                return $this->reporteGetNineBoxReturn("B7", "B7 SPECIALIST IN CRITICAL SITUATION", "SIMILAR TO B4, WE HAVE A TASK-ORIENTED EMPLOYEE, WHO DOES NOT HAVE A HIGH PERFORMANCE AND IT IS PROBABLY DIFFICULT TO REPLACED HIM/HER. SINCE HIS/HER POTENTIAL IS LOW, HIS/HER MANAGER MUST BE ATTENTIVE TO IDENTIFY THE FACTORS THAT KEEP HIM/HER MOTIVATED. IT IS RECOMMENDED TO PROVIDE THE EMPLOYEE WITH SALARY RECOGNITION, AS PART OF A POSITION AND SALARY PLAN, BUT NOT THE CHANGE TO A MORE COMPLEX ROLE.");
            }
        }
        throw new WarningException("Los valores especificados no son válidos");
    }

    private function reporteGetNineBoxReturn($valor, $titulo, $descripcion,$color =null)
    {
        $nineBox = new stdClass();
        $nineBox->valor = $valor;
        $nineBox->titulo = $titulo;
        $nineBox->descripcion = $descripcion;
        $nineBox->color = $color;
        return $nineBox;
    }

    public function updateComentario($evaluacionId, $comentario)
    {
        return Evaluacion::create()->updateComentario($evaluacionId, $comentario);
    }

    public function graficoGetTotal($usuarioId, $anioId)
    {
        $nineBox = $this->graficoGetTotalRecursive($usuarioId, $anioId);
        if (ObjectUtil::isEmpty($nineBox)) {
            throw new WarningException("No se encontraron valores");
        } else {
            return $this->graficoGetInmediatoResponse($nineBox);
        }
    }

    public function graficoGetTotalRecursive($usuarioId, $anioId)
    {
        $nineBox = Evaluacion::create()->graficoGetInmediato($usuarioId, $anioId);
        foreach ($nineBox as $nBItem) {
            $nineBoxHijos = $this->graficoGetTotalRecursive($nBItem['usuario_id'], $anioId);
            $nineBox = $this->graficoGetTotalAdd($nineBox, $nineBoxHijos);
        }
        return $nineBox;
    }

    private function graficoGetTotalAdd($nineBox, $nineBoxHijos)
    {
        foreach ($nineBoxHijos as $hijo) {
            array_push($nineBox, $hijo);
        }
        return $nineBox;
    }

    public function graficoGetInmediato($usuarioId, $anioId)
    {
        // obtenemos los valores de base de datos
        $nineBox = Evaluacion::create()->graficoGetInmediato($usuarioId, $anioId);
        if (ObjectUtil::isEmpty($nineBox)) {
            throw new WarningException("No se encontraron valores");
        } else {
            return $this->graficoGetInmediatoResponse($nineBox);
        }
    }

    public function obtenerGraficoInmediato($usuarioId, $periodoId)
    {
        // obtenemos los valores de base de datos
        $nineBox = Evaluacion::create()->obtenerGraficoInmediato($usuarioId, $periodoId);
        if (ObjectUtil::isEmpty($nineBox)) {
            //            throw new WarningException("No se encontraron valores");
        } else {
            return $this->obtenerGraficoInmediatoResponse($nineBox, $periodoId);
        }
    }

    public function obtenerGraficoTotal($usuarioId, $periodoId)
    {
        // obtenemos los valores de base de datos
        $nineBox = Evaluacion::create()->obtenerGraficoTotal($usuarioId, $periodoId);
        if (ObjectUtil::isEmpty($nineBox)) {
            //            throw new WarningException("No se encontraron valores");
        } else {
            return $this->obtenerGraficoInmediatoResponse($nineBox, $periodoId);
        }
    }

    /**
     * $estrategica: solo quienes hoy ocupan un puesto estrategico; se filtra antes de contar, asi el total, los
     * porcentajes y los faltantes son de ese grupo (PosicionEstrategicaNegocio valida el perfil).
     */
    public function obtenerGraficoRRHH($usuarioId, $periodoId, $estrategica = null)
    {
        $posiciones = PosicionEstrategicaNegocio::create();
        $estrategica = $posiciones->validarFiltro($usuarioId, $estrategica);
        // obtenemos los valores de base de datos
        $nineBox = Evaluacion::create()->obtenerGraficoRRHH($usuarioId, $periodoId);
        if ($estrategica) {
            $nineBox = $posiciones->filtrarFilas($nineBox);
        }
        if (ObjectUtil::isEmpty($nineBox)) {
            //            throw new WarningException("No se encontraron valores");
        } else {
            return $this->obtenerGraficoInmediatoResponse($nineBox, $periodoId);
        }
    }

    /**
     * Ubica en la matriz a los colaboradores de un grafico. Los SP solo definen a quienes se muestra: los valores
     * se calculan con la composicion del periodo; quien aun no completa sus evaluaciones queda como faltante y el
     * operario sin evaluacion de competencias en el periodo (sin potencial), en usuariosSinMatriz.
     *
     * @param int|null $periodoId período cuya configuración del 9Box se usa para clasificar
     */
    private function obtenerGraficoInmediatoResponse($nineBox, $periodoId = null)
    {
        $nineBox = ResultadoEvaluacionNegocio::create()->completarFilas($nineBox, $periodoId);
        $usuariosTotal = count($nineBox); // Numero total de usuarios a cargo
        $usuariosFaltantes = array();
        $usuariosSinMatriz = array();
        $response = array();
        foreach ($nineBox as $itemBox) {
            if (!$itemBox["resultado_completo"]) {
                array_push($usuariosFaltantes, $itemBox["cod_ad"]);
            } elseif (!$itemBox["en_matriz"]) {
                array_push($usuariosSinMatriz, $itemBox["cod_ad"]);
            } else {
                $valor = $this->reporteObtenerNineBox($itemBox["valor_desempenio"], $itemBox["valor_potencial"], $periodoId);
                $response = $this->grafigoGetInmediatoArray($response, $valor->valor, $itemBox["usuario_id"], $itemBox["cod_ad"]);
            }
        }
        $response = ObjectUtil::arrayOrderBy($response, 'valor', SORT_ASC);
        $responseFinal = new stdClass();
        $responseFinal->usuariosTotal = $usuariosTotal;
        $responseFinal->usuariosFaltantes = $usuariosFaltantes;
        $responseFinal->usuariosSinMatriz = $usuariosSinMatriz;
        $responseFinal->nineBox = $response;
        return $responseFinal;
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
                $valor = $this->reporteGetNineBox($itemBox["evaluacion_valor"], $itemBox["prp_valor"]);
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

    //Nuevo Evaluaciones

    public function obtenerConfiguracionesIniciales($tipoEvaluacionId)
    {
        $dataCategoria = Categoria::create()->obtenerActivos();
        $dataCompetencia = Competencia::create()->obtenerActivos();
        $dataCargo  = Cargo::create()->getAll();
        $respuesta = self::obtenerEvaluacionXPeriodoXCategoria(NULL, NULL, $tipoEvaluacionId);
        $respuesta->categoria = $dataCategoria;
        $respuesta->competencia = $dataCompetencia;
        $respuesta->cargo = $dataCargo;
        // $respuesta->evaluacion = Evaluacion::create()->obtenerConfiguracionesIniciales($tipoEvaluacionId);
        $respuesta->periodo = Periodo::create()->getAll();

        return $respuesta;
    }

    public function obtenerEvaluacionesXCategoria($categoriaId, $tipoEvaluacionId)
    {
        $respuesta = new stdClass();
        $respuesta->evaluacion = Evaluacion::create()->obtenerEvaluacionesXCategoria($categoriaId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function obtenerConfiguracionesEvaluacion($id)
    {
        $respuesta = new stdClass();
        $respuesta->anio = Anio::create()->getAll();
        $respuesta->periodo = Periodo::create()->getAll();
        if (!ObjectUtil::isEmpty($id)) {
            $respuesta->evaluacion = Evaluacion::create()->obtenerEvaluacionXId($id);
            $respuesta->pregunta = Pregunta::create()->obtenerXEvaluacionId($id);
        }
        return $respuesta;
    }

    public function guardarEvaluacion($usuarioId, $evaluacionId, $descripcion, $listaPeriodo, $listaPregunta, $listaPreguntaEliminada, $listaPeriodoEliminado, $categoriaId, $tipoEvaluacionId,$cargoId)
    {
        $this->validarPeriodosNuevos($evaluacionId, $listaPeriodo);

        //Registrar Cabecera
        $respuestaEvaluacionCabecera = Evaluacion::create()->guardarEvaluacionCabecera($descripcion, $usuarioId, $evaluacionId, $categoriaId, $tipoEvaluacionId,$cargoId);
        if($respuestaEvaluacionCabecera[0]["vout_exito"] != 1){
            throw new WarningException('Evaluación duplicada intente con un periodo diferente ');
            
        }
            if (!ObjectUtil::isEmpty($respuestaEvaluacionCabecera[0]['id'])) {
            $evaluacionId = $respuestaEvaluacionCabecera[0]['id'];
        }
        //registrar periodos
        if (!ObjectUtil::isEmpty($listaPeriodo)) {
            foreach ($listaPeriodo as $index => $item) {
                $id = $item['id'];
                $existePeriodo = Periodo::create()->obtenerXPeriodoXEvaluacion($id, $evaluacionId);
                if ($existePeriodo[0]['existe'] * 1 == 0) {
                    $respuestaPeriodo = Periodo::create()->guardarEvaluacionPeriodo($id, $evaluacionId, $usuarioId);
                }
            }
        }
        //eliminar periodos
        if (!ObjectUtil::isEmpty($listaPeriodoEliminado)) {
            foreach ($listaPeriodoEliminado as $index => $item) {
                $id = $item;
                $estadoEvaluacion = Periodo::create()->obtenerEstadoEvaluacionPeriodo($id, $evaluacionId);
                if (!ObjectUtil::isEmpty($estadoEvaluacion[0]['estado'])) {
                    throw new WarningException('La evaluación en el periodo ' . $estadoEvaluacion[0]['periodo'] . ' está abierto o ya se ha cerrado');
                }
                //                $id = $item['id'];
                $respuestaEliminarPeriodo = Periodo::create()->eliminarEvaluacionPeriodo($id, $evaluacionId);
            }
        }
        //eliminar preguntas
        if (!ObjectUtil::isEmpty($listaPreguntaEliminada)) {
            foreach ($listaPreguntaEliminada as $index => $item) {
                $id = $item;
                //                $id = $item['id'];
                $respuestaEliminarPregunta = Pregunta::create()->eliminarPregunta($id);
            }
        }
        //registrar Preguntas
        $arrayDescripcion = array();
        foreach ($listaPregunta as $index => $item) {
            $descripcion = $item['descripcion'];
            if (in_array($item['descripcion'], $arrayDescripcion)) {
                throw new WarningException('Pregunta duplicada: Pregunta N° ' . $item['numero']);
            }
            $numero = $item['numero'];
            $id = $item['id'];
            if ($id == 'nuevaPregunta-'.$numero) {
                $id = null;
            }
            array_push($arrayDescripcion, $descripcion);

            $competenciaId = (ObjectUtil::isEmpty($item['competenciaId']) ? '-1' : $item['competenciaId']);

            $respuestaPregunta = Pregunta::create()->guardarPregunta($descripcion, $numero, $id, $evaluacionId, $usuarioId, $competenciaId);
        }
        return $respuestaEvaluacionCabecera;
    }

    /** A un período cerrado no se le agregan evaluaciones (las que ya tenía se conservan). */
    private function validarPeriodosNuevos($evaluacionId, $listaPeriodo)
    {
        foreach ((array) $listaPeriodo as $item) {
            if (!ObjectUtil::isEmpty($evaluacionId)
                && Periodo::create()->obtenerXPeriodoXEvaluacion($item['id'], $evaluacionId)[0]['existe'] * 1 > 0) {
                continue;
            }
            $periodo = Periodo::create()->obtenerPeriodoXId($item['id']);
            if (ObjectUtil::isEmpty($periodo)) {
                throw new WarningException('El período seleccionado no existe.');
            }
            if (!in_array((int) $periodo[0]['estado'], [self::PERIODO_ABIERTO, self::PERIODO_PROGRAMADO], true)) {
                throw new WarningException('El período ' . $periodo[0]['anio'] . '-' . $periodo[0]['numero']
                    . ' está cerrado: no se le pueden agregar evaluaciones.');
            }
        }
    }

    public function eliminarEvaluacion($idEvaluacion)
    {
        $existeEvaluacion = AsignarEvaluacion::create()->obtenerEvaluacionAsignadaXEvaluacion($idEvaluacion);
        $existe = $existeEvaluacion[0]['existe'];
        if ($existe == 0 || ObjectUtil::isEmpty($existe)) {
            $respuestaEliminarEvaluacion = Evaluacion::create()->eliminarEvaluacion($idEvaluacion);
        } else {
            return 'No se puede eliminar: Evaluación asignada a trabajadores';
        }
        return $respuestaEliminarEvaluacion;
    }

    public function obtenerEvaluacionXPeriodoXCategoria($periodoId, $categoriaId, $tipoEvaluacionId)
    {
        $respuesta = new stdClass();
        $respuesta->evaluacion = Evaluacion::create()->obtenerEvaluacionXPeriodoXCategoria($periodoId, $categoriaId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function obtenerEvaluacionXPeriodo($periodoId, $tipoEvaluacionId)
    {
        $respuesta = new stdClass();
        $respuesta->evaluacion = Evaluacion::create()->obtenerEvaluacionXPeriodo($periodoId, $tipoEvaluacionId);
        return $respuesta;
    }

    public function activarEvaluacionPeriodo($id, $periodoId, $categoriaId, $tipoEvaluacionId,$cargoId)
    {
        // Objetivos y competencias: solo en un período abierto o programado. El período y el destino se toman de la
        // evaluación del período (no de la pantalla).
        if ($tipoEvaluacionId != 3) {
            $evaluacionPeriodo = Evaluacion::create()->obtenerEvaluacionPeriodo($id);
            if (ObjectUtil::isEmpty($evaluacionPeriodo)) {
                throw new WarningException('La evaluación no está registrada en el período.');
            }
            $evaluacionPeriodo = $evaluacionPeriodo[0];
            if (!in_array((int) $evaluacionPeriodo['periodo_estado'], [self::PERIODO_ABIERTO, self::PERIODO_PROGRAMADO], true)) {
                throw new WarningException('El período ' . $evaluacionPeriodo['periodo'] . ' está cerrado: sus evaluaciones no se pueden activar.');
            }
            $periodoId = $evaluacionPeriodo['periodo_id'];
            $categoriaId = $evaluacionPeriodo['categoria_id'];
            $cargoId = $evaluacionPeriodo['cargo_id'];
        }
        //activar evaluación
        $respuestaEvaluaciones = Evaluacion::create()->obtenerEvaluacionActivaXPeriodoId($periodoId, $tipoEvaluacionId, $id, $categoriaId,$cargoId);
        $evaluaciones = $respuestaEvaluaciones[0]['cantidad'];
        if ($tipoEvaluacionId != 3) {
            if ($evaluaciones > 0) {
                throw new WarningException('Existen evaluaciones no cerradas asignadas en este periodo');
            }
        } else {
            if ($evaluaciones > 0) {
                throw new WarningException('Existen evaluaciones no desactivadas');
            }
        }
        $respuestaActivar = Evaluacion::create()->activarEvaluacionPeriodo($id, $periodoId, $categoriaId, $tipoEvaluacionId,$cargoId);
        return $respuestaActivar;
    }

    public function desactivarEvaluacionPeriodo($id, $tipoEvaluacionId)
    {
        $respuestaEvaluaciones = Evaluacion::create()->obtenerEvaluacionXEvaluacionPeriodo($id, $tipoEvaluacionId);
        $idEvaluacion = $respuestaEvaluaciones[0]['evaluacion_id'];
        if ($tipoEvaluacionId != 3) {
            $respuestaEvaluacionAsignada = AsignarEvaluacion::create()->obtenerEvaluacionAsignadaXEvaluacionPeriodo($id);
            $existe = $respuestaEvaluacionAsignada[0]['existe'];
            if ($existe == 0 || ObjectUtil::isEmpty($existe)) {
                $respuestaDesactivar = Evaluacion::create()->desactivarEvaluacionPeriodo($id, $tipoEvaluacionId);
            } else {
                throw new WarningException('Existen evaluaciones asignadas en este periodo');
            }
        } else {
            $respuestaDesactivar = Evaluacion::create()->desactivarEvaluacionPeriodo($id, $tipoEvaluacionId);
        }
        return $respuestaDesactivar;
    }

    /**
     * Copia las evaluaciones (plantillas activas) de un tipo de un periodo a otro: Configuración > Evaluaciones >
     * Copiar de otro período. Solo hacia el periodo abierto o uno programado; no cambia los destinos (categoria +
     * puesto) que ya tienen una plantilla activa en el periodo destino.
     *
     * @return array ['origen' => int, 'copiadas' => int, 'omitidas' => int]
     */
    public function copiarEvaluacionesPeriodo($origenId, $destinoId, $tipoEvaluacionId, $usuarioId)
    {
        if (!in_array((int) $tipoEvaluacionId, [1, 2], true)) {
            throw new WarningException('Solo se copian evaluaciones de objetivos o de competencias.');
        }
        $periodos = [];
        foreach ((array) Periodo::create()->getAll() as $periodo) {
            $periodos[(int) $periodo['periodo_id']] = $periodo;
        }
        if (!isset($periodos[(int) $origenId], $periodos[(int) $destinoId])) {
            throw new WarningException('Seleccione el período de origen y el de destino.');
        }
        if ((int) $origenId === (int) $destinoId) {
            throw new WarningException('El período de origen y el de destino deben ser distintos.');
        }
        if (!in_array((int) $periodos[(int) $destinoId]['estado'], [self::PERIODO_ABIERTO, self::PERIODO_PROGRAMADO], true)) {
            throw new WarningException('Solo se copian evaluaciones al período abierto o a uno programado.');
        }
        $resultado = Evaluacion::create()->copiarEvaluacionesPeriodo((int) $origenId, (int) $destinoId, (int) $tipoEvaluacionId, $usuarioId);
        return array_map('intval', $resultado[0]);
    }

    public function cerrarEvaluacionPeriodo($id)
    {
        $respuestaEvaluaciones = Evaluacion::create()->obtenerEvaluacionXEvaluacionPeriodo($id, NULL);
        $idEvaluacion = $respuestaEvaluaciones[0]['evaluacion_id'];
        /* $respuestaEvaluacionAsignada = AsignarEvaluacion::create()->obtenerEvaluacionAsignadaCerradaXEvaluacion($idEvaluacion); */
        $respuestaEvaluacionAsignada = AsignarEvaluacion::create()->obtenerEvaluacionAsignadaNoFinalizadaXEvaluacionPeriodo($id);
        $existe = $respuestaEvaluacionAsignada[0]['existe'];
        if ($existe == 0 || ObjectUtil::isEmpty($existe)) {
            $respuestaDesactivar = Evaluacion::create()->cerrarEvaluacionPeriodo($id);
        } else {
            throw new WarningException('Existen ' . $existe . ' evaluaciones asignadas no finalizadas en este periodo');
        }
        return $respuestaDesactivar;
    }

    public function reporteObtenerNineBoxDetallado($evaluacionDesempenio, $evaluacionPotencial, $usuarioId,  $evaluacionDesempenioId, $evaluacionPotencialId, $periodoId)
    {
        $respuesta = new stdClass();

        $respuesta->nineBox = $this->reporteObtenerNineBox($evaluacionDesempenio, $evaluacionPotencial, $periodoId);
        $respuesta->usuario = Usuario::create()->obtenerDatosPorUsuarioId($usuarioId);
        $respuesta->desempenioEvaluaciones = AsignarEvaluacion::create()->obtenerEvaluacionesXPeriodo($periodoId, 1, $usuarioId);

        $preguntasTodo = AsignarEvaluacion::create()->obtenerAsignarEvaluacionXId($evaluacionDesempenioId);

        $desempenioPreguntasAutoevaluacion = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 0);
        $desempenioPreguntasJefe = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 1);

        $preguntasTodoPotencial = AsignarEvaluacion::create()->obtenerAsignarEvaluacionXId($evaluacionPotencialId);
        $potencialPreguntasJefe = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodoPotencial, 'evaluador_tipo', 1);

        $respuesta->desempenioPreguntasAutoevaluacion = $desempenioPreguntasAutoevaluacion;
        $respuesta->desempenioPreguntasJefe = $desempenioPreguntasJefe;
        $respuesta->potencialPreguntasJefe = $potencialPreguntasJefe;

        return $respuesta;
    }

    /**
     * Cuadrante del 9Box con titulo "Bn NOMBRE" (graficos y PDF). Usa la configuracion del periodo
     * (Configuración por período); si no se indica periodo, la del periodo abierto.
     */
    public function reporteObtenerNineBox($evaluacionDesempenio, $evaluacionPotencial, $periodoId = null)
    {
        if (ObjectUtil::isEmpty($evaluacionDesempenio))
            throw new WarningException("El valor de la evaluación de objetivos no es correcto");
        if (ObjectUtil::isEmpty($evaluacionPotencial))
            throw new WarningException("El valor de la evaluación de competencias no es correcto");

        $cuadrante = NineBoxNegocio::create()->clasificar($evaluacionDesempenio, $evaluacionPotencial, $periodoId);
        return $this->reporteGetNineBoxReturn($cuadrante->codigo, $cuadrante->codigo . ' ' . mb_strtoupper($cuadrante->titulo, 'UTF-8'),
            $cuadrante->recomendacion, $cuadrante->color);
    }

    public function obtenerReporteInmediato($periodoId, $tipo, $id, $usuarioId)
    {
        if ($tipo == 1) {
            $respuesta = Evaluacion::create()->obtenerReporteInmediatoXEmpresa($id, $periodoId, $usuarioId);
        } else if ($tipo == 2) {
            $respuesta = Evaluacion::create()->obtenerReporteInmediatoXArea($id, $periodoId, $usuarioId);
        } else if ($tipo == 3) {
            $respuesta = Evaluacion::create()->obtenerReporteInmediatoXSubArea($id, $periodoId, $usuarioId);
        }
        return ResultadoEvaluacionNegocio::create()->completarFilas($respuesta, $periodoId);
    }

    public function obtenerReporteTotalXPeriodo($periodoId, $tipo, $id)
    {
        if ($tipo == 1) {
            $respuesta = Evaluacion::create()->obtenerReporteTotalXEmpresa($id, $periodoId);
        } else if ($tipo == 2) {
            $respuesta = Evaluacion::create()->obtenerReporteTotalXArea($id, $periodoId);
        } else if ($tipo == 3) {
            $respuesta = Evaluacion::create()->obtenerReporteTotalXSubArea($id, $periodoId);
        }
        return ResultadoEvaluacionNegocio::create()->completarFilas($respuesta, $periodoId);
    }

    public function obtenerGraficoInmediatoXPeriodo($periodoId, $tipo, $id, $usuarioId)
    {
        // obtenemos los valores de base de datos
        if ($tipo == 1) {
            $nineBox = Evaluacion::create()->obtenerGraficoInmediatoXEmpresa($id, $periodoId, $usuarioId);
        } else if ($tipo == 2) {
            $nineBox = Evaluacion::create()->obtenerGraficoInmediatoXArea($id, $periodoId, $usuarioId);
        } else if ($tipo == 3) {
            $nineBox = Evaluacion::create()->obtenerGraficoInmediatoXSubArea($id, $periodoId, $usuarioId);
        }
        if (ObjectUtil::isEmpty($nineBox)) {
            //            throw new WarningException("No se encontraron valores");
        } else {
            return $this->obtenerGraficoInmediatoResponse($nineBox, $periodoId);
        }
    }

    public function obtenerGraficoTotalXPeriodo($periodoId, $tipo, $id)
    {
        // obtenemos los valores de base de datos
        if ($tipo == 1) {
            $nineBox = Evaluacion::create()->obtenerGraficoTotalXEmpresa($id, $periodoId);
        } else if ($tipo == 2) {
            $nineBox = Evaluacion::create()->obtenerGraficoTotalXArea($id, $periodoId);
        } else if ($tipo == 3) {
            $nineBox = Evaluacion::create()->obtenerGraficoTotalXSubArea($id, $periodoId);
        }
        if (ObjectUtil::isEmpty($nineBox)) {
            //            throw new WarningException("No se encontraron valores");
        } else {
            return $this->obtenerGraficoInmediatoResponse($nineBox, $periodoId);
        }
    }



    /**
     * Cuadrante del 9Box con titulo, recomendacion y color (reporte de Talento Humano). Usa la configuracion
     * del periodo (Configuración por período); si no se indica periodo, la del periodo abierto.
     */
    public function obtenerValorNineBox($evaluacionDesempenio, $evaluacionPotencial, $periodoId = null)
    {
        if (ObjectUtil::isEmpty($evaluacionDesempenio))
            throw new WarningException("El valor de la evaluación de objetivos no es correcto");
        if (ObjectUtil::isEmpty($evaluacionPotencial))
            throw new WarningException("El valor de la evaluación de competencias no es correcto");

        $cuadrante = NineBoxNegocio::create()->clasificar($evaluacionDesempenio, $evaluacionPotencial, $periodoId);
        return $this->reporteGetNineBoxReturn($cuadrante->codigo, mb_strtoupper($cuadrante->titulo, 'UTF-8'),
            $cuadrante->recomendacion, $cuadrante->color);
    }
}
