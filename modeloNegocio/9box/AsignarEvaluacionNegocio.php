<?php

require_once __DIR__ . '/../../modelo/9box/AsignarEvaluacion.php';
require_once __DIR__ . '/../../modelo/9box/Categoria.php';
require_once __DIR__ . '/../../modelo/9box/Competencia.php';
require_once __DIR__ . '/../../modelo/9box/Pregunta.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/9box/Anio.php';
require_once __DIR__ . '/../../modelo/9box/Evaluacion.php';
require_once __DIR__ . '/../../modelo/9box/Participante.php';
require_once __DIR__ . '/../../modelo/9box/PRP.php';
require_once __DIR__ . '/../../modelo/9box/Objetivo.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/../../modelo/9box/ConsultaSql.php';
require_once __DIR__ . '/../../util/EmailEnvioUtil.php';
require_once __DIR__ . '/../../util/PlantillaCorreoUtil.php';
require_once __DIR__ . '/../../util/ArchivoAdjuntoUtil.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modelo/9box/EvaluacionFuncion.php';


/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of AsignarEvaluacionNegocio
 *
 * @author imagina014
 */
class AsignarEvaluacionNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    /** Evaluación de competencias (evaluacion_tipo): comentario por competencia y archivos de sustento. */
    const TIPO_COMPETENCIAS = 2;
    const LARGO_COMENTARIO_COMPETENCIA = 500;
    const CARPETA_ARCHIVOS = 'competencias';
    /** Registro de participantes: colaboradores con evaluaciones asignadas por llamada (la pantalla repite hasta terminar). */
    const LOTE_ASIGNACION_EVALUACIONES = 25;
    /** Evaluaciones que pueden faltar configurar en Configuración > Evaluaciones para asignarlas a un participante. */
    const FALTA_OBJETIVOS = 'Evaluación de objetivos operativos';
    const FALTA_COMPETENCIAS = 'Evaluación de competencias';
    /**
     * Calibración de Talento Humano (como la de funciones): con la evaluación de competencias finalizada, ajusta el
     * nivel de cada competencia; la calificación original se conserva y el resultado del período usa la calibrada
     * (sp_resultado_evaluacion_periodo). Qué calificación se calibra: COMPETENCIAS_CALIBRACION_EVALUADOR = ASIGNADO
     * (por defecto: el evaluador asignado = N+1; Olympic, 02/11/2026), JEFE o AMBOS.
     */
    const PARAMETRO_CALIBRACION_PERFILES = 'COMPETENCIAS_CALIBRACION_PERFILES';
    const PARAMETRO_CALIBRACION_EVALUADOR = 'COMPETENCIAS_CALIBRACION_EVALUADOR';
    /** Valores del parámetro y el evaluador_tipo de las respuestas que calibra cada uno (1 jefe, 2 evaluador asignado). */
    const CALIBRACION_EVALUADORES = ['ASIGNADO' => [2], 'JEFE' => [1], 'AMBOS' => [1, 2]];
    const CALIBRACION_EVALUADOR_DEFECTO = 'ASIGNADO';
    const CALIBRADA = 'CALIBRADA';
    const LARGO_SUSTENTO_CALIBRACION = 500;
    const LARGO_COMENTARIO_CALIBRACION = 1000;
    const ESTADO_EVALUACION_FINALIZADA = 12;

    /** Si el usuario calibra (usuario_id => bool; se consulta una vez por petición). */
    private $calibradores = [];
    /** Evaluaciones por asignar por período, categoría y puesto (se buscan una vez por petición). */
    private $evaluacionesPorPuesto = [];
    /** Preguntas de cada plantilla de evaluación (id de evaluación => cantidad). */
    private $preguntasPorEvaluacion = [];
    /** Asunto y cuerpo del aviso a los participantes por período y remitente (es el mismo para toda la tanda). */
    private $avisosParticipante = [];
    /**
     * Segundo evaluador (N+1) que Talento Humano registra en Colaboradores (persona.segundo_evaluador_id): la evaluación
     * de competencias nace con él (sp_evaluacion_asignada_generar). El jefe queda de respaldo: con
     * COMPETENCIAS_JEFE_ASIGNA_EVALUADOR = 1 (por defecto) asigna uno a la evaluación que no lo tiene; 0 = solo TH.
     */
    const PARAM_JEFE_ASIGNA_EVALUADOR = 'COMPETENCIAS_JEFE_ASIGNA_EVALUADOR';
    /** Evaluaciones asignadas al segundo evaluador al generarlas: [usuario_id del evaluador => [colaboradores]]. */
    private $asignacionesSegundoEvaluador = [];
    // Parámetros (parametro_sistema) y sus valores por defecto
    const PARAM_COMENTARIO_OBLIGATORIO = 'COMPETENCIAS_COMENTARIO_OBLIGATORIO';
    const PARAM_ADJUNTOS_MAXIMO_ARCHIVOS = 'COMPETENCIAS_ADJUNTOS_MAXIMO_ARCHIVOS';
    const PARAM_ADJUNTOS_MAXIMO_MB = 'COMPETENCIAS_ADJUNTOS_MAXIMO_MB';
    const PARAM_ADJUNTOS_EXTENSIONES = 'COMPETENCIAS_ADJUNTOS_EXTENSIONES';
    const ADJUNTOS_EXTENSIONES_DEFECTO = 'pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,txt,zip';

    //put your code here
    public function obtenerConfiguracionesIniciales($usuarioId, $tipoEvaluacionId)
    {
        $respuesta = new stdClass();

        if ($tipoEvaluacionId != 3) {
            //            $respuesta->evaluacion = AsignarEvaluacion::create()->obtenerConfiguracionesIniciales($usuarioId, $tipoEvaluacionId);
            $respuesta->categoria = Categoria::create()->obtenerActivos();
            // Cada periodo con la composicion de sus ejes y su escala de competencias (escala_competencias)
            $respuesta->periodo = ResultadoEvaluacionNegocio::create()->completarPeriodos(Periodo::create()->getAll());
        } else {
            $respuesta->periodo = Periodo::create()->getAll();
            $respuesta->evaluacion = AsignarEvaluacion::create()->obtenerConfiguracionesInicialesPeriodoPrueba($usuarioId, $tipoEvaluacionId);
        }
        $respuesta->calibracion = (int) $tipoEvaluacionId === self::TIPO_COMPETENCIAS && $this->esCalibrador($usuarioId);
        $respuesta->calibracionEvaluador = $respuesta->calibracion ? $this->evaluadorCalibracion() : null;
        $respuesta->jefeAsignaEvaluador = $this->jefeAsignaEvaluador();
        $respuesta->usuario = Usuario::create()->obtenerDatosPorUsuarioId($usuarioId);
        $respuesta->usuarios = Usuario::create()->obtenerUsuarios();


        return $respuesta;
    }

    public function obtenerParticipantes($usuarioid, $categoriaId)
    {
        $respuesta = Participante::create()->obtenerUsuarioXCategoriaXUsuario($usuarioid, $categoriaId);
        return $respuesta;
    }

    // public function guardarEvaluacion($usuarioId, $listaColaboradores, $tipoEvaluacionId = null)
    // {

    //     try {
    //         $valor = null;
    //         $estadoEvaluacion = AsignarEvaluacion::CONST_PENDIENTE_AUTOEVALUACION;
    //         $estadoEvaluacionPotencial = AsignarEvaluacion::CONST_PENDIENTE_CONFIRMACION;

    //         $periodoActivo = Periodo::create()->obtenerPeriodoActivo();
    //         if (ObjectUtil::isEmpty($periodoActivo)) {
    //             throw new Exception("Error al obtener el periodo activo");
    //         }
    //         /* $evaluacionPotencial = Evaluacion::create()->obtenerEvaluacionActivaXTipo(2); LO DE POTENCIAL IBA ACÁ ANTES AHORA ES POR CATEGORIA*/

    //         $listaCorreos = array();
    //         foreach ($listaColaboradores as $item => $valor) {
    //             array_push($listaCorreos, $valor['correo_electronico']);
    //             $participanteId = $valor['id'];
    //             $categoriaId = $valor['categoria_id'];
    //             $cargoId = $valor['cargo_id'];

    //             $evaluacionDesempeño = Evaluacion::create()->obtenerEvaluacionActivaXCategoriaXTipo($categoriaId, 1);
    //             $evaluacionDesempeñoId = $evaluacionDesempeño[0]['id'];
    //             $evaluacionPeriodoDesempeñoId = $evaluacionDesempeño[0]['evaluacion_periodo_id'];
    //             $evaluacionPreguntaDesempeño = Pregunta::create()->obtenerXEvaluacionId($evaluacionDesempeñoId);



    //             $evaluacionPotencial = Evaluacion::create()->obtenerEvaluacionActivaXCargoXTipo($cargoId, 2);  // POR CARGO

    //             if($evaluacionPotencial == null){
    //                 $evaluacionPotencial = Evaluacion::create()->obtenerEvaluacionActivaXCategoriaXTipo($categoriaId, 2);  // POR CATEGORIA]
    //             }


    //             $evaluacionPotencialId = $evaluacionPotencial[0]['id'];
    //             $evaluacionPeriodoPotencialId = $evaluacionPotencial[0]['evaluacion_periodo_id'];
    //             $evaluacionPreguntaPotencial = Pregunta::create()->obtenerXEvaluacionId($evaluacionPotencialId);

    //             if($categoriaId == 4){
    //                 foreach ($evaluacionPreguntaDesempeño as $index => $pregunta) {
    //                     $preguntaId = $pregunta['id'];
    //                     $respuestaPregunta = AsignarEvaluacion::create()->guardarEvaluacion($estadoEvaluacion, $participanteId, $evaluacionPeriodoDesempeñoId, $preguntaId, $valor, $usuarioId, null);
    //                 }
    //                 if($respuestaPregunta[0]["vout_exito"] ==1 ){
    //                     $respuestaPregunta = AsignarEvaluacion::create()->guardarEvaluacionEstado($respuestaPregunta[0]["evaluacion_asignada_id"], $estadoEvaluacion  , $usuarioId );
    //                 }
    //             }

    //             foreach ($evaluacionPreguntaPotencial as $index => $pregunta) {
    //                 $preguntaId = $pregunta['id'];
    //                 $respuestaPreguntas = AsignarEvaluacion::create()->guardarEvaluacion($estadoEvaluacionPotencial, $participanteId, $evaluacionPeriodoPotencialId, $preguntaId, $valor, $usuarioId, null);
    //             }
    //             if($respuestaPreguntas[0]["vout_exito"] ==1 ){
    //                 $respuestaPreguntas = AsignarEvaluacion::create()->guardarEvaluacionEstado($respuestaPreguntas[0]["evaluacion_asignada_id"], $estadoEvaluacionPotencial  , $usuarioId );
    //             }

    //             if ($item == 9) {
    //                 $this->commitTransaction();
    //                 $this->EnviarNotificacionEvaluacionAsignada($periodoActivo[0]["periodo"], $listaCorreos, $usuarioId);
    //                 return array("resultado" => "CONTINUAR", "cantidad" => $item + 1);
    //             }
    //         }



    //         if (!ObjectUtil::isEmpty($listaColaboradores)) {
    //             $this->commitTransaction();
    //             $this->EnviarNotificacionEvaluacionAsignada($periodoActivo[0]["periodo"], $listaCorreos, $usuarioId);
    //             return $respuestaPreguntas;
    //         } else {
    //             return 1;
    //         }
    //     } catch (Exception $e) {
    //         throw new WarningException('Error al generar evaluaciones de participantes:');
    //     }
    // }


    /**
     * Registro de participantes: genera las evaluaciones de los participantes del período abierto que aún no las
     * tienen ($listaColaboradores = sp_prp_pendientesEvaluacion) en tandas de LOTE_ASIGNACION_EVALUACIONES; la pantalla
     * vuelve a llamar mientras resultado = CONTINUAR. No confirma la transacción: cada tanda se confirma al terminar la
     * petición (antes se confirmaba aquí y, si la tanda no asignaba a nadie, la petición fallaba al confirmar sin
     * transacción abierta aunque los participantes ya estaban registrados).
     * Devuelve el avance:
     *   cantidad: participantes a los que se generaron evaluaciones en la tanda; restantes: los que faltan generar;
     *   solo_funciones: participantes que no tienen evaluaciones que generar (operarios sin competencias ni objetivos);
     *   sin_configuracion: participantes sin evaluaciones porque falta configurarlas, por evaluación y categoría.
     */
    public function guardarEvaluacion($usuarioId, $listaColaboradores, $tipoEvaluacionId = null)
    {
        try {
            $periodoActivo = Periodo::create()->obtenerPeriodoActivo();
            if (ObjectUtil::isEmpty($periodoActivo)) {
                throw new WarningException('No hay un período abierto en el que generar las evaluaciones.');
            }
            $periodoId = $periodoActivo[0]['periodo_id'];

            $porGenerar = [];
            $soloFunciones = 0;
            $sinConfiguracion = [];
            foreach (is_array($listaColaboradores) ? $listaColaboradores : [] as $colaborador) {
                $evaluaciones = $this->evaluacionesPorAsignar($colaborador['categoria_id'], $colaborador['cargo_id'], $periodoId);
                if ($evaluaciones['falta'] !== null) {
                    $this->agregarSinConfiguracion($sinConfiguracion, $evaluaciones['falta'], $colaborador);
                } elseif (empty($evaluaciones['asignar'])) {
                    $soloFunciones++;
                } else {
                    $porGenerar[] = ['colaborador' => $colaborador, 'evaluaciones' => $evaluaciones['asignar']];
                }
            }

            $tanda = array_slice($porGenerar, 0, self::LOTE_ASIGNACION_EVALUACIONES);
            $destinatarios = [];
            foreach ($tanda as $item) {
                $this->generarEvaluaciones($item['colaborador']['id'], $item['evaluaciones'], $usuarioId,
                    ['nombre' => $item['colaborador']['nombre'], 'puesto' => $item['colaborador']['cargo']]);
                $destinatarios[] = ['correo' => $item['colaborador']['correo_electronico'], 'nombre' => $item['colaborador']['nombre']];
            }
            $this->EnviarNotificacionEvaluacionAsignada($periodoActivo[0]['periodo'], $destinatarios, $usuarioId);
            $this->avisarSegundosEvaluadoresGenerados($usuarioId);

            $restantes = count($porGenerar) - count($tanda);
            return [
                'resultado' => $restantes > 0 ? 'CONTINUAR' : 'TERMINADO',
                'cantidad' => count($tanda),
                'restantes' => $restantes,
                'solo_funciones' => $soloFunciones,
                'sin_configuracion' => array_values($sinConfiguracion),
            ];
        } catch (WarningException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new WarningException('Error al generar evaluaciones de participantes: ' . $e->getMessage());
        }
    }

    /**
     * Evaluaciones que le corresponden en el período a un colaborador de la categoría y el puesto indicados:
     *   objetivos operativos: a los operarios, si el período evalúa objetivos (evaluación de su categoría);
     *   competencias: la de su puesto o, si no hay, la de su categoría (a los operarios solo si la regla del período
     *   COMPETENCIAS_OPERARIOS lo permite).
     * Si falta configurar alguna (o su plantilla no tiene preguntas) no se le asigna ninguna y 'falta' dice cuál.
     * Devuelve ['asignar' => [['evaluacion_periodo_id' => id, 'estado' => estado inicial], ...], 'falta' => null|FALTA_*].
     * Se busca una vez por período, categoría y puesto.
     */
    public function evaluacionesPorAsignar($categoriaId, $cargoId, $periodoId)
    {
        $clave = $periodoId . '|' . $categoriaId . '|' . $cargoId;
        if (!isset($this->evaluacionesPorPuesto[$clave])) {
            $this->evaluacionesPorPuesto[$clave] = $this->buscarEvaluacionesPorAsignar($categoriaId, $cargoId, $periodoId);
        }
        return $this->evaluacionesPorPuesto[$clave];
    }

    private function buscarEvaluacionesPorAsignar($categoriaId, $cargoId, $periodoId)
    {
        $asignar = [];
        if ((int) $categoriaId === Configuraciones::KOPERATIVO && $this->periodoUsaObjetivos($periodoId)) {
            $objetivos = $this->evaluacionPeriodoConPreguntas(Evaluacion::create()->obtenerEvaluacionActivaXCategoriaXTipo($categoriaId, 1));
            if ($objetivos === null) {
                return ['asignar' => [], 'falta' => self::FALTA_OBJETIVOS];
            }
            $asignar[] = ['evaluacion_periodo_id' => $objetivos, 'estado' => AsignarEvaluacion::CONST_PENDIENTE_AUTOEVALUACION];
        }
        if (ResultadoEvaluacionNegocio::create()->evaluaCompetencias($categoriaId, $periodoId)) {
            $competencias = ObjectUtil::isEmpty($cargoId) ? null
                : $this->evaluacionPeriodoConPreguntas(Evaluacion::create()->obtenerEvaluacionActivaXCargoXTipo($cargoId, self::TIPO_COMPETENCIAS));
            if ($competencias === null) {
                $competencias = $this->evaluacionPeriodoConPreguntas(Evaluacion::create()->obtenerEvaluacionActivaXCategoriaXTipo($categoriaId, self::TIPO_COMPETENCIAS));
            }
            if ($competencias === null) {
                return ['asignar' => [], 'falta' => self::FALTA_COMPETENCIAS];
            }
            $asignar[] = ['evaluacion_periodo_id' => $competencias, 'estado' => AsignarEvaluacion::CONST_PENDIENTE_CONFIRMACION];
        }
        return ['asignar' => $asignar, 'falta' => null];
    }

    /** evaluacion_periodo_id de la primera evaluación activa encontrada, si su plantilla tiene preguntas. */
    private function evaluacionPeriodoConPreguntas($evaluaciones)
    {
        if (ObjectUtil::isEmpty($evaluaciones) || ObjectUtil::isEmpty($evaluaciones[0]['evaluacion_periodo_id'])) {
            return null;
        }
        $evaluacionId = $evaluaciones[0]['id'];
        if (!isset($this->preguntasPorEvaluacion[$evaluacionId])) {
            $this->preguntasPorEvaluacion[$evaluacionId] = count((array) Pregunta::create()->obtenerXEvaluacionId($evaluacionId));
        }
        return $this->preguntasPorEvaluacion[$evaluacionId] > 0 ? $evaluaciones[0]['evaluacion_periodo_id'] : null;
    }

    /** Agrupa a los participantes sin evaluación configurada por evaluación faltante y categoría, con sus puestos. */
    private function agregarSinConfiguracion(array &$grupos, $falta, $colaborador)
    {
        $categoria = empty($colaborador['categoria']) ? 'Sin nivel' : $colaborador['categoria'];
        $puesto = empty($colaborador['cargo']) ? 'Sin puesto' : $colaborador['cargo'];
        $clave = $falta . '|' . $categoria;
        if (!isset($grupos[$clave])) {
            $grupos[$clave] = ['evaluacion' => $falta, 'categoria' => $categoria, 'colaboradores' => 0, 'puestos' => []];
        }
        $grupos[$clave]['colaboradores']++;
        if (!in_array($puesto, $grupos[$clave]['puestos'], true)) {
            $grupos[$clave]['puestos'][] = $puesto;
        }
    }

    /**
     * Genera las evaluaciones de un participante (una llamada por evaluación); devuelve la respuesta de la última.
     * Si su evaluación de competencias quedó con su segundo evaluador, lo anota para avisarle (avisarSegundosEvaluadoresGenerados).
     *
     * @param array $colaborador ['nombre' => ..., 'puesto' => ...] del participante, para el aviso al segundo evaluador
     */
    private function generarEvaluaciones($participanteId, array $evaluaciones, $usuarioId, array $colaborador = [])
    {
        $respuesta = 1;
        foreach ($evaluaciones as $evaluacion) {
            $respuesta = AsignarEvaluacion::create()->generarEvaluacion($participanteId, $evaluacion['evaluacion_periodo_id'], $evaluacion['estado'], $usuarioId);
            if (ObjectUtil::isEmpty($respuesta) || $respuesta[0]['vout_exito'] != 1) {
                throw new WarningException('No se pudo generar la evaluación del participante.');
            }
            if (!empty($respuesta[0]['vout_asignado_usuario_id'])) {
                $this->asignacionesSegundoEvaluador[(int) $respuesta[0]['vout_asignado_usuario_id']][] = $colaborador;
            }
        }
        return $respuesta;
    }

    /** Un correo a cada segundo evaluador con los participantes que se le asignaron al generar las evaluaciones. */
    private function avisarSegundosEvaluadoresGenerados($usuarioId)
    {
        $this->notificarSegundosEvaluadores($this->asignacionesSegundoEvaluador, $usuarioId);
        $this->asignacionesSegundoEvaluador = [];
    }


    /** El componente Objetivos tiene peso en la composicion del periodo. */
    private function periodoUsaObjetivos($periodoId)
    {
        return ResultadoEvaluacionNegocio::create()->pesoComponente($periodoId, 'OBJETIVOS') > 0;
    }

    /**
     * Encola el aviso de evaluación disponible a cada participante, dentro de la transacción de la petición.
     *
     * @param array $destinatarios [['correo' => ..., 'nombre' => ...], ...]
     */
    public function EnviarNotificacionEvaluacionAsignada($periodo, $destinatarios, $usuarioId)
    {
        foreach ((array) $destinatarios as $destinatario) {
            if (!ObjectUtil::isEmpty($destinatario['correo'])) {
                $this->notificarParticipantes($periodo, $destinatario['correo'], $usuarioId, $destinatario['nombre']);
            }
        }
        return true;
    }

    public function guardarEvaluacionPeriodoPrueba($evaluacionPeriodoPruebaPruebaId, $usuario_sincronizacion, $pregunta_id)
    {
        $valor = null;
        $obtenerPreguntas = AsignarEvaluacion::create()->obtenerPreguntasXTipoEstado();
        if (!ObjectUtil::isEmpty($evaluacionPeriodoPruebaPruebaId)) {
            foreach ($obtenerPreguntas as $index => $item) {
                $pregunta_id = $item['id'];
                $respuestaPregunta = AsignarEvaluacion::create()->guardarEvaluacionPeriodoPrueba($evaluacionPeriodoPruebaPruebaId, $pregunta_id, $valor, $usuario_sincronizacion, null);
            }
        } else {
            throw new WarningException('No existe evaluación de periodo de prueba');
        }
        return $respuestaPregunta;
    }

    public function eliminarEvaluacionPeriodoPrueba($evaluacionId)
    {
        $elimnarEvaluacionPersona = AsignarEvaluacion::create()->eliminarEvaluacionesAsignadasXParticipante($evaluacionId);
        return $elimnarEvaluacionPersona;
    }

    /**
     * Registro de participantes (activar a un colaborador): genera sus evaluaciones del período abierto con las mismas
     * reglas que la generación por tandas (evaluacionesPorAsignar). Si falta configurar alguna, avisa cuál. Al operario
     * que participa solo con la evaluación de funciones no se le genera nada ni se le envía el aviso.
     */
    public function guardarEvaluacionIndividual($usuarioId, $participanteId, $tipoEvaluacionId = null)
    {
        $categoriaUsuario = Participante::create()->obtenerCategoriaXParticipante($participanteId);
        $categoriaId = $categoriaUsuario[0]['categoria_id'];
        $cargoUsuario = Participante::create()->obtenerCargoXParticipante($participanteId);
        $cargoId = $cargoUsuario[0]['cargo_id'];

        $periodoActivo = Periodo::create()->obtenerPeriodoActivo();
        if (ObjectUtil::isEmpty($periodoActivo)) {
            throw new Exception("Error al obtener el periodo activo");
        }
        if (ObjectUtil::isEmpty($categoriaId)) {
            return null;
        }

        $evaluaciones = $this->evaluacionesPorAsignar($categoriaId, $cargoId, $periodoActivo[0]['periodo_id']);
        if ($evaluaciones['falta'] === self::FALTA_OBJETIVOS) {
            throw new WarningException('No hay una evaluación de objetivos operativos activa para operarios en el período abierto. Habilítela en Configuración > Evaluaciones.');
        }
        if ($evaluaciones['falta'] === self::FALTA_COMPETENCIAS) {
            throw new WarningException('El puesto del colaborador no tiene una evaluación de competencias activa en el período abierto. Habilítela en Configuración > Evaluaciones.');
        }
        $destinatarioCorreo = empty($evaluaciones['asignar']) ? null : PRP::create()->obtenerCorreoElectronico($participanteId);
        $nombre = ObjectUtil::isEmpty($destinatarioCorreo) ? '' : $destinatarioCorreo[0]["nombres"];
        $respuesta = $this->generarEvaluaciones($participanteId, $evaluaciones['asignar'], $usuarioId, ['nombre' => $nombre, 'puesto' => '']);

        if (!empty($evaluaciones['asignar'])) {
            if (!ObjectUtil::isEmpty($destinatarioCorreo) && !ObjectUtil::isEmpty($destinatarioCorreo[0]["correo_electronico"])) {
                $this->notificarParticipantes($periodoActivo[0]["periodo"], $destinatarioCorreo[0]["correo_electronico"], $usuarioId,
                    $destinatarioCorreo[0]["nombres"]);
            }
            $this->avisarSegundosEvaluadoresGenerados($usuarioId);
        }
        return $respuesta;
    }

    public function obtenerEvaluacionesXPeriodo($periodoId, $tipoEvaluacion, $usuarioId)
    {
        //SE USA TAMBIEN EN Reporte de desempeño PARA OBTENER EL JEFE , reporteObtenerNineBoxDetallado
        $respuesta = AsignarEvaluacion::create()->obtenerEvaluacionesXPeriodo($periodoId, $tipoEvaluacion, $usuarioId);
        if ((int) $tipoEvaluacion === self::TIPO_COMPETENCIAS && $this->esCalibrador($usuarioId)) {
            $respuesta = $this->agregarEvaluacionesParaCalibrar((array) $respuesta, $periodoId);
        }
        return $respuesta;
    }

    /* Calibración de Talento Humano ------------------------------------------------------------------------ */

    /**
     * Evaluación con las respuestas que se calibran según COMPETENCIAS_CALIBRACION_EVALUADOR (preguntas: del jefe;
     * preguntasAsignado: del evaluador asignado; vacía la que no se calibra). Cada una inicia con el nivel calibrado o,
     * si no, con el original. calibracion.evaluador: ASIGNADO, JEFE o AMBOS.
     */
    public function obtenerConfiguracionesCalibracion($evaluacionId, $usuarioId)
    {
        $this->obtenerEvaluacionCalibrable($evaluacionId, $usuarioId);
        $respuesta = $this->obtenerConfiguracionesAutoevaluacionEvaluadoPorJefe($evaluacionId, $usuarioId);
        $calibrables = $this->respuestasCalibrables($evaluacionId);
        if (empty($calibrables)) {
            throw new WarningException('La evaluación no tiene competencias calificadas para calibrar.');
        }
        $soloCalibrables = function ($p) use ($calibrables) {
            return isset($calibrables[(int) $p['id']]);
        };
        $respuesta->preguntas = array_values(array_filter((array) $respuesta->preguntas, $soloCalibrables));
        $respuesta->preguntasAsignado = array_values(array_filter((array) $respuesta->preguntasAsignado, $soloCalibrables));
        $respuesta->calibracion['puede'] = true;
        $respuesta->calibracion['evaluador'] = $this->evaluadorCalibracion();
        return $respuesta;
    }

    /**
     * Calibra la evaluación finalizada: un nivel por cada respuesta que se calibra (todas) y el sustento de las que
     * cambian respecto de la original. La calificación original no se modifica.
     *
     * @param array $calibraciones [['id' => evaluacion_asignada_detalle.id, 'valor' => nivel, 'comentario' => sustento], ...]
     */
    public function calibrarCompetencias($evaluacionId, $calibraciones, $comentario, $usuarioId)
    {
        $this->obtenerEvaluacionCalibrable($evaluacionId, $usuarioId);
        $detalle = $this->respuestasCalibrables($evaluacionId);
        $niveles = array_map('intval', array_column((array) Competencia::create()->listarEscalaEvaluacion($evaluacionId), 'valor'));
        if (empty($detalle) || empty($niveles)) {
            throw new WarningException('La evaluación no tiene competencias calificadas para calibrar.');
        }
        $comentario = $this->textoLargo($comentario);
        $this->validarLargo($comentario, self::LARGO_COMENTARIO_CALIBRACION, 'El comentario de la calibración');

        $validados = [];
        foreach ((array) $calibraciones as $calibracion) {
            $id = isset($calibracion['id']) ? (int) $calibracion['id'] : 0;
            if (!isset($detalle[$id]) || isset($validados[$id])) {
                throw new WarningException('Las competencias de la evaluación cambiaron. Cierre y vuelva a abrirla.');
            }
            $valor = isset($calibracion['valor']) && $calibracion['valor'] !== '' ? (int) $calibracion['valor'] : null;
            if ($valor === null || !in_array($valor, $niveles, true)) {
                throw new WarningException('Elija el nivel calibrado de cada competencia.');
            }
            $sustento = $this->textoLargo(isset($calibracion['comentario']) ? $calibracion['comentario'] : '');
            $this->validarLargo($sustento, self::LARGO_SUSTENTO_CALIBRACION, 'El sustento de cada competencia');
            if ($valor !== (int) $detalle[$id]['valor'] && $sustento === '') {
                throw new WarningException('Sustente cada competencia cuyo nivel cambie respecto de la calificación original.');
            }
            $validados[$id] = ['valor' => $valor, 'comentario' => $sustento === '' ? null : $sustento];
        }
        if (count($validados) !== count($detalle)) {
            throw new WarningException('Calibre todas las competencias de la evaluación.');
        }

        foreach ($validados as $id => $valor) {
            $this->validarRespuesta(AsignarEvaluacion::create()->guardarDetalleCalibracion(
                $evaluacionId, $id, $valor['valor'], $valor['comentario'], $usuarioId));
        }
        $this->validarRespuesta(AsignarEvaluacion::create()->guardarCalibracion(
            $evaluacionId, $this->evaluadorCalibracion(), $comentario === '' ? null : $comentario, $usuarioId));
        return $this->obtenerConfiguracionesCalibracion($evaluacionId, $usuarioId);
    }

    /** Vuelve a las calificaciones originales. */
    public function quitarCalibracionCompetencias($evaluacionId, $usuarioId)
    {
        $cabecera = $this->obtenerEvaluacionCalibrable($evaluacionId, $usuarioId);
        if ($cabecera['calibracion_estado'] !== self::CALIBRADA) {
            throw new WarningException('La evaluación no está calibrada.');
        }
        $this->validarRespuesta(AsignarEvaluacion::create()->quitarCalibracion($evaluacionId));
        return $this->obtenerConfiguracionesCalibracion($evaluacionId, $usuarioId);
    }

    public function obtenerEvaluacionesEnPeriodoPruebaXPeriodo($periodoId, $tipoEvaluacion, $usuarioId)
    {
        $respuesta = AsignarEvaluacion::create()->obtenerEvaluacionesEnPeriodoPruebaXPeriodo($periodoId, $tipoEvaluacion, $usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesAutoevaluacionEvaluadoPorJefe($evaluacionId, $usuarioId = null)
    {
        $respuesta = new stdClass();

        $respuesta->cabecera = AsignarEvaluacion::create()->obtenerAsignarEvaluacionCabeceraXId($evaluacionId);
        $preguntasTodo = AsignarEvaluacion::create()->obtenerAsignarEvaluacionXId($evaluacionId);

        if ($preguntasTodo == null) {
            throw new WarningException('Aún esta pendiente la evaluación');
        } else {
            $preguntas = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 1);
            $preguntasAsignado = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 2);
        }
        if ($respuesta->cabecera[0]["categoria_nueva"] == Configuraciones::KOPERATIVO) {
            $respuesta->pintaNivel0  = 1;
        } else {
            $respuesta->pintaNivel0  = 0;
        }

        $respuesta->preguntasAsignado = $preguntasAsignado;
        $respuesta->preguntas = $preguntas;
        // Niveles con que se califico (escala del periodo de la evaluacion)
        $respuesta->escala = (array) Competencia::create()->listarEscalaEvaluacion($evaluacionId);
        // Archivos de sustento del jefe y del evaluador asignado (evaluador_tipo 1 y 2)
        $respuesta->archivos = (array) AsignarEvaluacion::create()->listarArchivos($evaluacionId);
        // Calibración de Talento Humano: nivel calibrado y sustento en cada respuesta calibrada (jefe y evaluador asignado)
        $respuesta->calibracion = $this->agregarCalibracion($respuesta->preguntas, $respuesta->preguntasAsignado, $evaluacionId);
        return $respuesta;
    }


    public function obtenerConfiguracionesAutoevaluacion($evaluacionId, $usuarioId)
    {
        $respuesta = new stdClass();

        $respuesta->cabecera = AsignarEvaluacion::create()->obtenerAsignarEvaluacionCabeceraXId($evaluacionId);
        $preguntasTodo = AsignarEvaluacion::create()->obtenerAsignarEvaluacionXId($evaluacionId);

        $preguntas = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 0);

        if ($usuarioId != $respuesta->cabecera[0]['usuario_id']) {
            foreach ($preguntas as $index => $item) {
                $preguntas[$index]['valor'] = $this->obtenerValorEvaluacionXPreguntaIdXUsuarioCreacion($preguntasTodo, $item['pregunta_id'], $usuarioId);
                $preguntas[$index]['comentario'] = $this->campoXPreguntaIdXUsuarioCreacion($preguntasTodo, $item['pregunta_id'], $usuarioId, 'comentario');
            }
        }
        if ($respuesta->cabecera[0]["categoria_nueva"] == Configuraciones::KOPERATIVO) {
            $respuesta->pintaNivel0  = 1;
        } else {
            $respuesta->pintaNivel0  = 0;
        }
        $respuesta->preguntas = $preguntas;
        // Comentario por competencia y archivos de sustento (configurables)
        $respuesta->reglas = $this->reglasEvaluacion();
        return $respuesta;
    }

    public function obtenerValorEvaluacionXPreguntaIdXUsuarioCreacion($preguntasArray, $preguntaId, $usuarioId)
    {
        return $this->campoXPreguntaIdXUsuarioCreacion($preguntasArray, $preguntaId, $usuarioId, 'valor');
    }

    public function obtenerCategoriaEvaluacionXPreguntaIdXUsuarioCreacion($preguntasArray, $preguntaId, $usuarioId)
    {
        return $this->campoXPreguntaIdXUsuarioCreacion($preguntasArray, $preguntaId, $usuarioId, 'evaluador_tipo');
    }

    /** Si el usuario registró alguna respuesta con valor en la evaluación. */
    private function respondio($preguntasArray, $usuarioId)
    {
        foreach ((array) $preguntasArray as $item) {
            if ($item['ead_usuario_creacion'] == $usuarioId && $item['valor'] !== null && $item['valor'] !== '') {
                return true;
            }
        }
        return false;
    }

    /** Campo de la respuesta que el usuario registró para la pregunta (la última si hay varias), o null. */
    private function campoXPreguntaIdXUsuarioCreacion($preguntasArray, $preguntaId, $usuarioId, $campo)
    {
        $valor = null;
        foreach ((array) $preguntasArray as $item) {
            if ($item['pregunta_id'] == $preguntaId && $item['ead_usuario_creacion'] == $usuarioId) {
                $valor = isset($item[$campo]) ? $item[$campo] : null;
            }
        }
        return $valor;
    }

    public function obtenerConfiguracionesVisualizar($evaluacionId, $usuarioId)
    {
        $respuesta = new stdClass();
        $respuesta->cabecera = AsignarEvaluacion::create()->obtenerAsignarEvaluacionCabeceraXId($evaluacionId);
        $preguntasTodo = AsignarEvaluacion::create()->obtenerAsignarEvaluacionXId($evaluacionId);

        $preguntas = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 0);

        // Respuestas que se muestran: las del usuario o, si es hoy el líder directo y la evaluación de jefe la registró
        // otro (el jefe cambió en el período), las de quien la registró
        $evaluador = $usuarioId;
        if ($usuarioId != $respuesta->cabecera[0]['usuario_id'] && !$this->respondio($preguntasTodo, $usuarioId)) {
            $jefe = AsignarEvaluacion::create()->obtenerJefeRegistrado($evaluacionId, $usuarioId);
            if (!empty($jefe) && (int) $jefe[0]['es_lider'] === 1) {
                $evaluador = (int) $jefe[0]['usuario_id'];
                $respuesta->evaluadoPor = ['nombre' => $jefe[0]['nombres'], 'fecha' => $jefe[0]['fecha']];
            }
        }
        if ($usuarioId != $respuesta->cabecera[0]['usuario_id']) {
            foreach ($preguntas as $index => $item) {
                $preguntas[$index]['valor'] = $this->obtenerValorEvaluacionXPreguntaIdXUsuarioCreacion($preguntasTodo, $item['pregunta_id'], $evaluador);
                $preguntas[$index]['comentario'] = $this->campoXPreguntaIdXUsuarioCreacion($preguntasTodo, $item['pregunta_id'], $evaluador, 'comentario');
                $preguntas[$index]['evaluador_tipo'] = $this->obtenerCategoriaEvaluacionXPreguntaIdXUsuarioCreacion($preguntasTodo, $item['pregunta_id'], $evaluador);
            }
        }
        // Archivos de sustento que adjuntó quien evaluó
        $respuesta->archivos = (array) AsignarEvaluacion::create()->listarArchivos($evaluacionId, $evaluador);
        if ($respuesta->cabecera[0]["categoria_nueva"] == Configuraciones::KOPERATIVO) {
            $respuesta->pintaNivel0  = 1;
        } else {
            $respuesta->pintaNivel0  = 0;
        }

        $respuesta->preguntas = $preguntas;
        $capacitacionesTodo = AsignarEvaluacion::create()->obtenerCapacitacionesXEvaluacionId($evaluacionId);
        if($capacitacionesTodo){
            $respuesta-> capacitacionesJefe = Util::filtrarArrayPorColumnaTrimCorchete($capacitacionesTodo, 'evaluador_tipo', 1);
            $respuesta-> capacitacionesAsignado = Util::filtrarArrayPorColumnaTrimCorchete($capacitacionesTodo, 'evaluador_tipo', 2);
        }else{
            $respuesta-> capacitacionesJefe = [];
            $respuesta-> capacitacionesAsignado = [];
        }
        
        return $respuesta;
    }

    public function verEvaluacionDesempenioGeneral($evaluacionId, $usuarioId)
    {
        $respuesta = new stdClass();

        $respuesta->cabecera = AsignarEvaluacion::create()->obtenerAsignarEvaluacionCabeceraXId($evaluacionId);
        $preguntasTodo = AsignarEvaluacion::create()->obtenerAsignarEvaluacionXId($evaluacionId);

        $preguntas = Util::filtrarArrayPorColumnaTrimCorchete($preguntasTodo, 'evaluador_tipo', 1);

        $respuesta->preguntas = $preguntas;
        return $respuesta;
    }

    public function obtenerConfiguracionesVisualizarPeriodoPrueba($evaluacionId)
    {
        $respuesta = new stdClass();

        //      obtenerEvaluacionesXPeriodo
        $respuesta->preguntas = AsignarEvaluacion::create()->obtenerAsignarEvaluacionPeriodoPruebaXId($evaluacionId);
        $respuesta->cabecera = AsignarEvaluacion::create()->obtenerAsignarEvaluacionPeriodoPruebaCabeceraXId($evaluacionId);
        return $respuesta;
    }

    public function obtenerConfiguracionesPeriodoPrueba($evaluacionId)
    {
        $respuesta = new stdClass();

        $respuesta->preguntas = AsignarEvaluacion::create()->obtenerAsignarEvaluacionPeriodoPruebaXId($evaluacionId);
        $respuesta->cabecera = AsignarEvaluacion::create()->obtenerAsignarEvaluacionPeriodoPruebaCabeceraXId($evaluacionId);
        return $respuesta;
    }

    /**
     * $archivos: archivos de sustento de la evaluación de competencias ([['name', 'base64']]); el comentario de cada
     * competencia llega en $listaPregunta[i]['comentario']. Ambos se validan antes de guardar.
     */
    public function guardarPreguntas($listaPregunta, $evaluacionId, $estadoEvaluacion, $tipoEvaluacion, $usuario, $categoriaIdUsuario, $categoriaIdEvaluacion, $usuarioIdAsignado, $txtComentario, $archivos = null)
    {
        //        $estadoEvaluacion = AsignarEvaluacion::CONST_PENDIENTE_CONFIRMACION;
        $listaEvDetalle = [];
        $listaValores = [];
        $esCompetencias = (int) $tipoEvaluacion === self::TIPO_COMPETENCIAS;
        $comentarios = $esCompetencias ? $this->validarComentarios($listaPregunta) : [];
        $adjuntos = $esCompetencias ? $this->adjuntos()->validar((array) $archivos) : [];

        // Acualizar el comentario tanto como de jefe y asignado en la cabecera   | 1 = jefe | 2 = Asignado
        if ($usuarioIdAsignado !== null && $usuarioIdAsignado !== 'null' && !ObjectUtil::isEmpty($usuarioIdAsignado)) {
            $respuestaAutoevaluacionAsignado = AsignarEvaluacion::create()->actualizarEvaluacionCabeceraComentario($evaluacionId, $txtComentario, 2);
        } else {
            $respuestaAutoevaluacionAsignado = AsignarEvaluacion::create()->actualizarEvaluacionCabeceraComentario($evaluacionId, $txtComentario, 1);
        }

        foreach ($listaPregunta as $index => $item) {
            $valor = $item['valor'];
            $idPregunta = $item['idPregunta'];
            $comentario = isset($comentarios[$index]) ? $comentarios[$index] : null;
            if ($item['idPregunta'] != 'cierreContrato') {
                // GUardar la evaluacion de jefe y asignado
                if ($usuarioIdAsignado !== null && $usuarioIdAsignado !== 'null' && !ObjectUtil::isEmpty($usuarioIdAsignado)) {
                    $respuestaAutoevaluacionAsignado = AsignarEvaluacion::create()->guardarPreguntasAsignado($valor, $idPregunta, null, $usuario, $categoriaIdUsuario, $categoriaIdEvaluacion, $comentario);
                } else {
                    $respuestaAutoevaluacion = AsignarEvaluacion::create()->guardarPreguntas($valor, $idPregunta, null, $usuario, $categoriaIdUsuario, $categoriaIdEvaluacion, $comentario);
                    // Otro usuario ya registró la evaluación de jefe (el jefe cambió en el período): no se guarda nada
                    if (isset($respuestaAutoevaluacion[0]['vout_exito']) && (int) $respuestaAutoevaluacion[0]['vout_exito'] === 0) {
                        throw new WarningException($respuestaAutoevaluacion[0]['vout_mensaje']);
                    }
                }
                if ($tipoEvaluacion == 3) {
                    $conultaResultados = AsignarEvaluacion::create()->consultaResultados($evaluacionId, $idPregunta);
                    $evDetalle = array_push($listaEvDetalle, $conultaResultados);
                }
            } else {
                $actualizarCierreContrato = AsignarEvaluacion::create()->actualizarCierreContrato($valor, $evaluacionId);
            }
        }
        // actualizar el estado de la evaluación_asignada por el evaluador_tipo y agregar su estados en evaluación_asignada_estado
        if ($respuestaAutoevaluacion[0]["vout_exito"] == 1  && $tipoEvaluacion == "2") {
            $respuestaevaluacionestado = AsignarEvaluacion::create()->actualizarEvaluacionAsignadaEstado($respuestaAutoevaluacion[0]["evaluacion_asignada_id"], $usuario);
        } 
        if ($respuestaAutoevaluacion[0]["vout_exito"] == 1 && ($categoriaIdEvaluacion == "4" || $categoriaIdEvaluacion == 4) && $tipoEvaluacion == "1") {
            $respuestaevaluacionestado = AsignarEvaluacion::create()->actualizarEvaluacionEstadoFinalizado($respuestaAutoevaluacion[0]["evaluacion_asignada_id"], $usuario);
        }

        if ($respuestaAutoevaluacionAsignado[0]["vout_exito"] == 1) {
            $respuestaAutoevaluacionAsignadoestado = AsignarEvaluacion::create()->actualizarEvaluacionAsignadaEstado($respuestaAutoevaluacionAsignado[0]["evaluacion_asignada_id"], $usuario);
            $respuestaAutoevaluacion = $respuestaAutoevaluacionAsignado;
        }
        if (!empty($adjuntos) && $respuestaAutoevaluacion[0]["vout_exito"] == 1) {
            $this->guardarArchivos($evaluacionId, $adjuntos, $usuario);
        }


        // if ($estadoEvaluacion == 3) {
        //     $respuestaEstado = AsignarEvaluacion::create()->actualizarEstadoEvaluacion($estadoEvaluacion, $evaluacionId, $tipoEvaluacion, $usuario);
        //     if ($tipoEvaluacion == 3) {
        //         foreach ($listaEvDetalle as $index => $item) {
        //             foreach ($item as $indx => $valor) {
        //                 $valores = array_push($listaValores, $valor['valor']);
        //             }
        //         }
        //     }
        //     if ($tipoEvaluacion == 3) {
        //         $sumaValores = array_sum($listaValores);
        //         $resultados = number_format($sumaValores * 100 / ($evDetalle * 4), 2, '.', '');
        //         $obtenerDatosPersona = AsignarEvaluacion::create()->obtenerDatosPersona($evaluacionId);
        //         //$notificarRRHHResultados = AsignarEvaluacionNegocio::create()->notificarRRHHResultados($resultados, $obtenerDatosPersona, $usuario);
        //     }
        // } else {
        //     $respuestaEstado = AsignarEvaluacion::create()->actualizarEstadoEvaluacion($estadoEvaluacion, $evaluacionId, $tipoEvaluacion, $usuario);
        // }
        //cambia estado de evaluacion asignada

        return $respuestaAutoevaluacion;
    }

    public function notificarRRHHResultados($resultados, $obtenerDatosPersona, $usuario)
    {
        $obtenerRevisor = AsignarEvaluacion::create()->ObtenerRevisor($usuario);
        $revisor = $obtenerRevisor[0]['nombres'];
        $email = new EmailEnvioUtil();

        $personaInformacion = Objetivo::create()->obtenerXIdUsuarioInformacionPersona($usuario);
        $empresa_id = $personaInformacion[0]['empresa_id'];


        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }
        $asunto = 'Resultado de Evaluacion de Periodo de prueba';
        $cc = null;
        $to = $obtenerRevisor[0]['correo_rrhh'];
        //  $to = 'kvalderrama@imaginatecperu.com';
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $cuerpo .= "<html>"
            . "<head>"
            . " <style> body { background-color:#eee;background-image:none; background-repeat:repeat;color:#333; font-family:Helvetica,Arial,sans-serif;line-height:1.25}"
            . "</style>"
            . "</head>"
            . "<body>"
            . "<table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>"
            . "<tbody>"
            . "<tr>"
            . " <tbody>"
            . "<tr> <td align='center' valign='top'>"
            . "<table border='0' cellpadding='20' cellspacing='0' width='700'>"
            . "<tbody>"
            . "<tr>"
            . "<td align='center' valign='top'>"
            . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#fff;background-image:none;background-repeat:repeat'>"
            . "<tbody><tr> <td align='center' valign='top'>"
            . "<table border='0' cellpadding='0' cellspacing='0' width='100%' style='background-color:#ffffff;background-image:none;background-repeat:repeat'>"
            . "<tbody> <tr>"
            . "<td align='center' valign='middle' style='padding: 10;'>"
            . "<a target='_blank'><img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\" title='LogoEmpresa' width='50%' height='50%'></a>"
            . "</td>"
            . "</tr>"
            . "</tbody>"
            . "</table>"
            . "</td>"
            . "</tr>"
            . "<tr>"
            . "<td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>"
            . "<table width='100%' style='border-collapse: collapse; border: none' cellspacing='0' cellpadding='0' border='0'>"
            . "<tbody> <tr>"
            . " <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;' width='249' valign='top'>"
            . "<p>&nbsp;</p>"
            . "</td>"
            . "<td style='border-top: solid #007e96 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='102' valign='top'>"
            . "<p>&nbsp;</p>"
            . "</td>"
            . "<td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt' width='249' valign='top'>"
            . "<p>&nbsp;</p>"
            . "</td>"
            . "</tr>"
            . "</tbody>"
            . "</table>"
            . "</td>"
            . "</tr>"
            . "<tr>"
            . " <td align='center' valign='top'>"
            . "<table border='0' style='padding: 10px 30px 10px 30px;' cellspacing='0' height='0' width='100%'>"
            . "<tbody>"
            . "<tr>"
            . "<td align='center' valign='middle' style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'>RESULTADOS DE EVALUACION DE PERIODO DE PRUEBA </td>"
            . "</tr>"
            . "</tbody>"
            . "</table>"
            . "</td>"
            . "</tr>"
            . "<tr><br><br>"
            . "<table  style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;'  cellspacing='0' cellpadding='0' border='0'>"
            . "<tr><td style='text-align: justify;font-size:14px;  '>"
            . "<b>Estimados Sres:</b><br><br>"
            . "Para notificarles por el presente correo el resultado de la Evaluacion de periodo de prueba"
            . "</td></tr>"
            . " <tr><td> <b>Colaborador evaluado:</b>&nbsp;" . $obtenerDatosPersona[0]['nombres'] . "</p></tr></td>"
            . " <tr><td> <b>Revisado Por:</b>&nbsp;" . $revisor . "</p></tr></td>"
            . "  <tr><td>  <b>El resultado  es: </b>&nbsp;" . $resultados . ".% </p></tr><td>"
            . "  <tr><td>  <b>Estado: </b>&nbsp;Aprobado </p></tr><td></table>"
            . "<tr>"
            . " <td align='cente' valign='top'>"
            . "<table border='0' cellpadding='30' cellspacing='0' height='0' width='100%' style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>"
            . " <tbody>"
            . "<tr>"
            . "<td align='center' valign='middle'>"
            . "<div>"
            . "<small style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por favor, no responda a este correo. Este es un correo automatizado s&oacute;lo utilizado para enviarle avisos por email. Las respuestas a este mensaje se redirigen a un buz&oacute;n de correo sin supervisi&oacute;n.</small>"
            . "'<small style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado por  <a href='http://imaginatecperu.com/' target='_blank' rel='noreferrer'><img src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077' title='Imagina Technologies S.A.C.'  width='90px'></a></small>"
            . "</div>"
            . " </td>"
            . "</tr>"
            . "</tbody>"
            . "</table>";
        $guardarEmailEnvio = AsignarEvaluacion::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuario);
        //        $emailId = $guardarEmailEnvio[0]['id'];
        //        $enviarCorreo = $email->envio($to, $cc, $bcc, $asunto, $cuerpo, $attachString, $attachFilename, $arrayArchivos);
        //
        //        if ($enviarCorreo[status] == '0') {
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "No se envió el correo por alguna falla en el servidor.";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //
        //            echo $enviarCorreo[mensaje] . ". En ID: " . $emailId ;
        //        } else {
        //            AsignarEvaluacion::create()->actualizarEstadoEnviado($emailId);
        //            $actualizarIntentos = AsignarEvaluacion::create()->actualizarIntentos($emailId);
        //            $contenido = "Correo enviado satisfactoriamente. ";
        //            $logActividad = AsignarEvaluacion::create()->logActividad($emailId, $contenido);
        //        }
    }

    public function obtenerNoRegistradosXPeriodo()
    {
        $respuesta = new stdClass();

        $respuesta->colaboradores = AsignarEvaluacion::create()->obtenerNoRegistradosXPeriodo();
        return $respuesta;
    }

    public function obtenerEvaluacionesXCriterios($usuario, $estadoId, $fecha_inicio, $fecha_fin, $nombres)
    {
        $respuesta = new stdClass();

        $fecha_ini = ObjectUtil::formatDateTime($fecha_inicio);
        $fecha_f = ObjectUtil::formatDateTime($fecha_fin);
        $respuesta->evaluaciones = AsignarEvaluacion::create()->obtenerEvaluacionesXCriterios($usuario, $estadoId, $fecha_ini, $fecha_f, $nombres);
        //        if (ObjectUtil::isEmpty($respuesta->evaluaciones)) {
        //            throw new WarningException('No existen datos ');
        //        }
        return $respuesta;
    }

    public function obtenerEstados()
    {
        $respuesta = AsignarEvaluacion::create()->obtenerEstados();
        return $respuesta;
    }

    public function obtenerUsuarios($usuario)
    {
        $respuesta = AsignarEvaluacion::create()->obtenerUsuarios($usuario);
        return $respuesta;
    }

    public function obtenerEvaluacionesPeriodoPrueba($usuarioId, $estadoId, $fechaInicio, $fechaFin, $nombres)
    {
        $respuesta = AsignarEvaluacion::create()->obtenerEvaluacionesPeriodoPrueba($usuarioId, $estadoId, ObjectUtil::formatDateTime($fechaInicio), ObjectUtil::formatDateTime($fechaFin), $nombres);
        return $respuesta;
    }

    /**
     * Aviso al participante registrado en el periodo: sus evaluaciones estan disponibles en la plataforma, saludandolo
     * por su nombre. El titulo, el asunto y la lista de evaluaciones salen de la composicion de los ejes del periodo
     * abierto (p. ej. 2026: funciones del puesto y competencias; 2025: objetivos y competencias). El correo queda en cola
     * (email_envio).
     */
    public function notificarParticipantes($descripcionPeriodo, $correosDestinatarios, $usuario, $nombreColaborador = null)
    {
        // Las evaluaciones del período y la empresa del remitente son las mismas para todos: se leen una vez por petición
        $clave = $descripcionPeriodo . '|' . $usuario;
        if (!isset($this->avisosParticipante[$clave])) {
            $personaInformacion = Objetivo::create()->obtenerXIdUsuarioInformacionPersona($usuario);
            $this->avisosParticipante[$clave] = [
                'empresaId' => ObjectUtil::isEmpty($personaInformacion) ? 1 : (int) $personaInformacion[0]['empresa_id'],
                'evaluaciones' => $this->evaluacionesDelPeriodo(),
            ];
        }
        $aviso = $this->avisosParticipante[$clave];
        $asunto = 'Evaluación de ' . mb_strtolower($aviso['evaluaciones']['titulo'], 'UTF-8') . ' disponible - Período ' . $descripcionPeriodo;
        $cuerpo = $this->cuerpoAvisoParticipante($descripcionPeriodo, $aviso['evaluaciones'], $aviso['empresaId'], $nombreColaborador);
        AsignarEvaluacion::create()->guardarEmailEnvio($correosDestinatarios, $asunto, $cuerpo, null, null, null, null, $usuario);
    }

    /**
     * Evaluaciones del periodo abierto segun su composicion: titulo ("Funciones del puesto y Competencias") y, por eje,
     * sus componentes con peso (nombre, peso y descripcion). Sin periodo configurado usa el texto generico.
     */
    private function evaluacionesDelPeriodo()
    {
        try {
            $resultados = ResultadoEvaluacionNegocio::create();
            $periodoId = NineBoxNegocio::create()->resolverPeriodo(null);
            $titulos = array_filter([$resultados->tituloEje($periodoId, 'X'), $resultados->tituloEje($periodoId, 'Y')]);
            $ejes = ['X' => ['nombre' => 'Desempeño', 'componentes' => []], 'Y' => ['nombre' => 'Potencial', 'componentes' => []]];
            foreach ((array) PeriodoConfiguracion::create()->obtenerComponentes($periodoId) as $c) {
                if ((float) $c['peso'] > 0 && isset($ejes[$c['eje']])) {
                    $ejes[$c['eje']]['componentes'][] = ['nombre' => $c['nombre'], 'peso' => (float) $c['peso'], 'descripcion' => (string) $c['descripcion']];
                }
            }
            if (!empty($titulos)) {
                return ['titulo' => implode(' y ', $titulos), 'ejes' => $ejes];
            }
        } catch (Exception $e) {
            // Sin periodo abierto o sin configuracion: texto generico
        }
        return ['titulo' => 'Desempeño y Competencias', 'ejes' => []];
    }

    /** $nombreColaborador: nombre del participante para el saludo (sin nombre, "colaborador(a)"). */
    private function cuerpoAvisoParticipante($periodo, array $evaluaciones, $empresaId, $nombreColaborador = null)
    {
        $e = 'PlantillaCorreoUtil::e';
        $filas = [];
        foreach ($evaluaciones['ejes'] as $eje) {
            foreach ($eje['componentes'] as $c) {
                $filas[] = [$c['nombre'], $c['descripcion'], $eje['nombre'] . ' ' . rtrim(rtrim(number_format($c['peso'], 2, '.', ''), '0'), '.') . '%'];
            }
        }
        // Los nombres que llegan de SAP traen espacios repetidos o al final
        $nombre = trim(preg_replace('/\s+/u', ' ', (string) $nombreColaborador));
        $contenido = PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . ($nombre === '' ? 'colaborador(a)' : $e($nombre)) . ':</b>')
            . PlantillaCorreoUtil::parrafo('Le informamos que ya se encuentran disponibles en el módulo <b>' . Configuraciones::NOMBRE_PLATAFORMA . '</b> las evaluaciones del período <b>'
                . $e($periodo) . '</b> asignadas a su persona.')
            . (empty($filas) ? '' : PlantillaCorreoUtil::tarjeta('Evaluaciones del período', $filas))
            . PlantillaCorreoUtil::parrafo('Su líder directo realizará la evaluación de su desempeño; al completarse sus evaluaciones podrá recibir su '
                . '<b>feedback</b> y, si corresponde, construir su <b>Plan de Desarrollo Individual (PDI)</b>.', true);
        return PlantillaCorreoUtil::armar($empresaId, 'EVALUACIÓN DE DESEMPEÑO · PERÍODO ' . $periodo,
            'Evaluación de ' . mb_strtolower($evaluaciones['titulo'], 'UTF-8'), $contenido, 'Ingresar al módulo ' . Configuraciones::NOMBRE_PLATAFORMA, PlantillaCorreoUtil::urlSistema());
    }

    public function guardarComentario($evaluacionId, $fortaleza, $oportunidadMejora)
    {
        $respuesta = AsignarEvaluacion::create()->guardarComentario($evaluacionId, $fortaleza, $oportunidadMejora);
        return $respuesta;
    }
    /**
     * El jefe asigna un evaluador a la evaluación que no lo tiene (respaldo del segundo evaluador que registra Talento
     * Humano en Colaboradores), solo para esa evaluación. El procedimiento no reemplaza a uno ya asignado.
     */
    public function guardarEvaluadorAsignado($evaluacionId, $idUsuarioAsignado, $usuarioId)
    {
        if (!$this->jefeAsignaEvaluador()) {
            throw new WarningException('El segundo evaluador lo registra Talento Humano en Configuración > Colaboradores.');
        }
        $respuesta = AsignarEvaluacion::create()->guardarEvaluadorAsignado($evaluacionId, $idUsuarioAsignado);

        if ($respuesta[0]['vout_exito'] == 1) {
            $this->notificarEvaluadorAsignado($idUsuarioAsignado, $evaluacionId, $usuarioId);
        }

        return $respuesta;
    }




    public function notificarEvaluadorAsignado($idUsuarioAsignado, $evaluacionId, $usuarioId)
    {

        $usuarioAsignado = Objetivo::create()->obtenerXIdUsuarioInformacionPersona($idUsuarioAsignado);
        $evaluacionCabecera = AsignarEvaluacion::create()->obtenerInformacionEvaluacion($evaluacionId);

        $empresa_id = $usuarioAsignado[0]['empresa_id'];
        $empresa_descripcion  = $usuarioAsignado[0]['alias'];

        if ($empresa_id == 1) {
            $empresa = 'logoOlympic.png';
        } else if ($empresa_id == 4) {
            $empresa = 'logoZeus.png';
        } else if ($empresa_id = 2) {
            $empresa = 'SDEPiura.png';
        } else if ($empresa_id = 3) {
            $empresa = 'SouthAmerican.png';
        }

        // obtengo la descripcion del periodo y nombre del colaborador para el correo

        $descripcionPersonaAsignada = $usuarioAsignado[0]['nombres'];




        // obtener el id de la persona de la evaluacion
        $periodo = $evaluacionCabecera[0]['periodo_desc'];
        $usuarioEvaluacion = $evaluacionCabecera[0]['nombre_usuario'];


        $cuerpo = null;
        $email = new EmailEnvioUtil();
        $asunto = '[9BOX] EVALUACION DE COMPETENCIAS - ' . $usuarioEvaluacion . ' - ' . $periodo   . ' - PENDIENTE DE EVALUACIÓN';
        $cc = null;
        $to = $usuarioAsignado[0]["correo_electronico"];
        //  $to = 'kvalderrama@imaginatecperu.com';
        $bcc = null;
        $arrayArchivos = null;
        $attachFilename = null;
        $attachString = null;
        $intentos = null;
        $cuerpo = "<html>

                    <head>
                        <style>
                            body {
                                background-color: #eee;
                                background-image: none;
                                background-repeat: repeat;
                                color: #333;
                                font-family: Helvetica, Arial, sans-serif;
                                line-height: 1.25;
                            }
                        </style>
                    </head>

                    <body>
                        <table border='0' cellpadding='0' cellspacing='0' height='100%' width='100%'>
                            <tbody>
                                <tr>
                                    <td align='center' valign='top'>
                                        <table border='0' cellpadding='20' cellspacing='0' width='700'>
                                            <tbody>
                                                <tr>
                                                    <td align='center' valign='top'>
                                                        <table border='0' cellpadding='0' cellspacing='0' width='100%'
                                                            style='background-color:#fff;background-image:none;background-repeat:repeat'>
                                                            <tbody>
                                                                <tr>
                                                                    <td align='center' valign='top'>
                                                                        <table border='0' cellpadding='0' cellspacing='0' width='100%'
                                                                            style='background-color:#ffffff;background-image:none;background-repeat:repeat'>
                                                                            <tbody>
                                                                                <tr>
                                                                                    <td align='center' valign='middle' style='padding: 10;'>
                                                                                        <img src=\"https://ovofresh.imaginatechnologies.com/vistas/images/$empresa\"
                                                                                            title='LogoEmpresa' width='50%' height='50%'>
                                                                                        </a>
                                                                                    </td>
                                                                                </tr>
                                                                            </tbody>
                                                                        </table>
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td align='center' valign='top' style='padding: 0cm 5.4pt 0cm 5.4pt'>
                                                                        <table width='100%' style='border-collapse: collapse; border: none'
                                                                            cellspacing='0' cellpadding='0' border='0'>
                                                                            <tbody>
                                                                                <tr>
                                                                                    <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt;'
                                                                                        width='249' valign='top'>
                                                                                        <p>&nbsp;</p>
                                                                                    </td>
                                                                                    <td style='border-top: solid #ae261e 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt'
                                                                                        width='102' valign='top'>
                                                                                        <p>&nbsp;</p>
                                                                                    </td>
                                                                                    <td style='border-top: solid #eeeeee 1.0pt; padding: 0cm 5.4pt 0cm 5.4pt'
                                                                                        width='249' valign='top'>
                                                                                        <p>&nbsp;</p>
                                                                                    </td>
                                                                                </tr>
                                                                            </tbody>
                                                                        </table>
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td align='center' valign='top'>
                                                                        <table border='0' style='padding: 10px 30px 10px 30px;'
                                                                            cellspacing='0' height='0' width='100%'>
                                                                            <tbody>
                                                                                <tr>
                                                                                    <td align='center' valign='middle'
                                                                                        style='background-color:#ae261e;color:white;font-size:16px; padding: 15px;font-weight: 600;'>
                                                                                        ASIGNACIÓN DE EVALUACIÓN DE COMPETENCIAS – PENDIENTE DE
                                                                                        EVALUACIÓN</td>
                                                                                </tr>
                                                                            </tbody>
                                                                        </table>
                                                                    </td>


                                                                </tr>
                                                                <table
                                                                    style='font-size:16px; padding: 10px 30px 30px 30px;background-color: white ;'
                                                                    cellspacing='0' cellpadding='0' border='0'>
                                                                    <tr>
                                                                        <td style='text-align: justify;font-size:14px;'>
                                                                            <b>Estimado(a) usuario(a) : {$descripcionPersonaAsignada}</b><br><br>
                                                                            <p>Se le ha asignado la responsabilidad de realizar la evaluación de competencias de {$usuarioEvaluacion}, la cual se encuentra pendiente.</p>
                                                                            <p>Para proceder, por favor ingrese al sistema Intranet, en el módulo 9BOX, y complete la evaluación asignada.</p>
                                                                            <p>Agradecemos su pronta atención a esta solicitud.</p>
                                                                            <p>Saludos cordiales.</p>
                                                                            <p>Equipo de Recursos Humanos</p>
                                                                            <p>{$empresa_descripcion}</p>

                                                                        </td>
                                                                    </tr>
                                                                </table>
                                                                <tr>
                                                                    <td align='center' valign='top'>
                                                                        <table border='0' cellpadding='30' cellspacing='0' height='0'
                                                                            width='100%'
                                                                            style='border-top-width:1px;border-top-style:solid;border-top-color:#eee'>
                                                                            <tbody>
                                                                                <tr>
                                                                                    <td align='center' valign='middle'>
                                                                                        <div>
                                                                                            <small
                                                                                                style='color:#999;font-size:12px;margin-top:4px;margin-bottom:4px;margin-right:4px;margin-left:4px'>Por
                                                                                                favor, no responda a este correo. Este es un
                                                                                                correo automatizado sólo utilizado para
                                                                                                enviarle avisos por email. Las respuestas a
                                                                                                este mensaje se redirigen a un buzón de
                                                                                                correo sin supervisión.</small>
                                                                                            <small
                                                                                                style='color:#999;font-size:11px;margin-top:4px;margin-right:4px;margin-left:4px'><br><br>Desarrollado
                                                                                                por <a href='http://imaginatecperu.com/'
                                                                                                    target='_blank' rel='noreferrer'><img
                                                                                                        src='https://cherediaimaginatecperucom.odoo.com/web/image/website/1/logo/ImaginaTecPeru?unique=cec0077'
                                                                                                        title='Imagina Technologies S.A.C.'
                                                                                                        width='90px'></a></small>
                                                                                        </div>
                                                                                    </td>
                                                                                </tr>
                                                                            </tbody>
                                                                        </table>
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </body>

                    </html>
            ";
        $log = "Enviar notificación al evaluador asignado";
        $respuesta = Objetivo::create()->guardarEmailEnvio($to, $asunto, $cuerpo, $intentos, $log, $cc, $bcc, $usuarioId);

        return $respuesta;
    }


    public function guardarCapacitaciones($arrayCapacitaciones, $evaluacionId,$periodoId,$usuarioIdAsignado,$usuarioCreacion)
    {
        if($usuarioIdAsignado === "null"){
            //  jefe 
            $evaluadorTipo = 1;
        }else{
            // asignado
            $evaluadorTipo = 2;
        }

        foreach ($arrayCapacitaciones as $index => $item) {
            $nombre = $item['nombreCapacitacion'];
            $descripcion = $item['descripcion'];
            $justificacion = $item['justificacion'];
            $respuesta = AsignarEvaluacion::create()->guardarCapacitacion($nombre,$descripcion,$justificacion,$evaluacionId,$periodoId, $evaluadorTipo,$usuarioCreacion);
        }
        return $respuesta;
    }

    /* Evaluación de competencias: comentario por competencia y archivos de sustento ---------------------------- */

    /** Reglas configurables de la evaluación para la pantalla (parametro_sistema). */
    public function reglasEvaluacion()
    {
        return [
            'comentarioObligatorio' => $this->comentarioObligatorio(),
            'largoComentario' => self::LARGO_COMENTARIO_COMPETENCIA,
            'adjuntos' => $this->adjuntos()->reglas()
        ];
    }

    /**
     * Archivo de sustento para descargar: ['nombre', 'base64']. $soloPropios: en la pantalla de evaluación cada
     * evaluador descarga los que adjuntó; en los reportes, los de la evaluación que muestra el visor.
     */
    public function descargarArchivo($usuarioId, $archivoId, $soloPropios = true)
    {
        $archivo = AsignarEvaluacion::create()->obtenerArchivo((int) $archivoId);
        if (ObjectUtil::isEmpty($archivo)) {
            throw new WarningException('El archivo no existe.');
        }
        // Talento Humano descarga los del evaluador asignado al calibrar
        if ($soloPropios && (int) $archivo[0]['usuario_creacion'] !== (int) $usuarioId && !$this->esCalibrador($usuarioId)) {
            throw new WarningException('Solo puede descargar los archivos que adjuntó.');
        }
        return $this->adjuntos()->leer($archivo[0]['archivo'], $archivo[0]['nombre']);
    }

    /** Comentario de cada competencia (por índice de $listaPregunta), sin espacios sobrantes; null si está vacío. */
    private function validarComentarios($listaPregunta)
    {
        $obligatorio = $this->comentarioObligatorio();
        $comentarios = [];
        foreach ((array) $listaPregunta as $index => $item) {
            // La cola de la base es utf8 de 3 bytes: se quitan los emojis
            $comentario = trim(preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', isset($item['comentario']) ? (string) $item['comentario'] : ''));
            if (mb_strlen($comentario, 'UTF-8') > self::LARGO_COMENTARIO_COMPETENCIA) {
                throw new WarningException('El comentario de cada competencia admite hasta ' . self::LARGO_COMENTARIO_COMPETENCIA . ' caracteres.');
            }
            if ($obligatorio && $comentario === '') {
                throw new WarningException('Escriba el comentario de cada competencia.');
            }
            $comentarios[$index] = $comentario === '' ? null : $comentario;
        }
        return $comentarios;
    }

    private function guardarArchivos($evaluacionId, array $adjuntos, $usuarioId)
    {
        $util = $this->adjuntos();
        foreach ($adjuntos as $archivo) {
            AsignarEvaluacion::create()->guardarArchivo($evaluacionId, $archivo['nombre'], $util->escribir($archivo), $archivo['tamano'], $usuarioId);
        }
    }

    /* Segundo evaluador (N+1) ------------------------------------------------------------------------------------- */

    /** COMPETENCIAS_JEFE_ASIGNA_EVALUADOR: el jefe asigna un evaluador a la evaluación que no lo tiene (1, por defecto). */
    private function jefeAsignaEvaluador()
    {
        return (string) ParametroSistema::create()->obtenerValor(self::PARAM_JEFE_ASIGNA_EVALUADOR, '1') !== '0';
    }

    /**
     * Un correo a cada segundo evaluador con los colaboradores cuya evaluación de competencias del período abierto se le
     * asignó (al generar las evaluaciones o al registrarlo en Colaboradores), en vez de un correo por colaborador.
     * Al evaluador sin correo no se le envía nada. Devuelve cuántos correos quedaron en la cola.
     *
     * @param array $asignaciones [usuario_id del evaluador => [['nombre' => ..., 'puesto' => ...], ...]]
     */
    public function notificarSegundosEvaluadores(array $asignaciones, $usuarioId)
    {
        if (empty($asignaciones)) {
            return 0;
        }
        $periodo = Periodo::create()->obtenerPeriodoActivo();
        if (ObjectUtil::isEmpty($periodo)) {
            return 0;
        }
        $enviados = 0;
        foreach ($asignaciones as $evaluadorId => $colaboradores) {
            $evaluador = Objetivo::create()->obtenerXIdUsuarioInformacionPersona($evaluadorId);
            if (ObjectUtil::isEmpty($evaluador) || ObjectUtil::isEmpty($evaluador[0]['correo_electronico'])) {
                continue;
            }
            $asunto = 'Evaluación de competencias: colaboradores por evaluar - Período ' . $periodo[0]['periodo'];
            $cuerpo = $this->cuerpoAvisoSegundoEvaluador($periodo[0]['periodo'], $evaluador[0], $colaboradores);
            AsignarEvaluacion::create()->guardarEmailEnvio($evaluador[0]['correo_electronico'], $asunto, $cuerpo, null, null, null, null, $usuarioId);
            $enviados++;
        }
        return $enviados;
    }

    private function cuerpoAvisoSegundoEvaluador($periodo, array $evaluador, array $colaboradores)
    {
        $e = 'PlantillaCorreoUtil::e';
        // Los nombres que llegan de SAP traen espacios repetidos o al final
        $limpiar = function ($texto) {
            return trim(preg_replace('/\s+/u', ' ', (string) $texto));
        };
        $filas = [];
        foreach ($colaboradores as $c) {
            $filas[] = [$limpiar(isset($c['nombre']) ? $c['nombre'] : ''), $limpiar(isset($c['puesto']) ? $c['puesto'] : '')];
        }
        usort($filas, function ($a, $b) {
            return strcmp($a[0], $b[0]);
        });
        $nombre = $limpiar($evaluador['nombres']);
        $cantidad = count($filas);
        $contenido = PlantillaCorreoUtil::parrafo('<b>Estimado(a) ' . ($nombre === '' ? 'colaborador(a)' : $e($nombre)) . ':</b>')
            . PlantillaCorreoUtil::parrafo('Usted es el <b>segundo evaluador (N+1)</b> ' . ($cantidad === 1 ? 'del siguiente colaborador' : 'de los siguientes ' . $cantidad . ' colaboradores')
                . ' en la evaluación de competencias del período <b>' . $e($periodo) . '</b>.')
            . PlantillaCorreoUtil::tarjeta($cantidad === 1 ? 'Colaborador por evaluar' : 'Colaboradores por evaluar', $filas)
            . PlantillaCorreoUtil::parrafo('Ingrese al módulo <b>' . Configuraciones::NOMBRE_PLATAFORMA . '</b>, opción <b>Ev. Desempeño &rsaquo; Ev. Comp. personales</b>. '
                . 'Su calificación se combina con la del jefe directo de cada colaborador.', true);
        return PlantillaCorreoUtil::armar($evaluador['empresa_id'], 'EVALUACIÓN DE COMPETENCIAS · PERÍODO ' . $periodo,
            'Colaboradores por evaluar', $contenido, 'Ingresar al módulo ' . Configuraciones::NOMBRE_PLATAFORMA, PlantillaCorreoUtil::urlSistema());
    }

    private function comentarioObligatorio()
    {
        return (string) ParametroSistema::create()->obtenerValor(self::PARAM_COMENTARIO_OBLIGATORIO, '0') === '1';
    }

    /** Archivos de sustento con los límites de parametro_sistema (o sus valores por defecto si no son válidos). */
    private function adjuntos()
    {
        $parametros = ParametroSistema::create();
        $maximoMb = $parametros->obtenerValor(self::PARAM_ADJUNTOS_MAXIMO_MB, 5);
        $maximoArchivos = $parametros->obtenerValor(self::PARAM_ADJUNTOS_MAXIMO_ARCHIVOS, 3);
        $extensiones = ArchivoAdjuntoUtil::extensionesDeTexto($parametros->obtenerValor(self::PARAM_ADJUNTOS_EXTENSIONES, self::ADJUNTOS_EXTENSIONES_DEFECTO));
        return new ArchivoAdjuntoUtil(self::CARPETA_ARCHIVOS,
            empty($extensiones) ? ArchivoAdjuntoUtil::extensionesDeTexto(self::ADJUNTOS_EXTENSIONES_DEFECTO) : $extensiones,
            is_numeric($maximoMb) && $maximoMb > 0 ? $maximoMb : 5,
            is_numeric($maximoArchivos) && $maximoArchivos >= 0 ? $maximoArchivos : 3);
    }

    /* Apoyo de la calibración -------------------------------------------------------------------------------- */

    /** Talento Humano: perfiles de COMPETENCIAS_CALIBRACION_PERFILES. */
    private function esCalibrador($usuarioId)
    {
        $usuarioId = (int) $usuarioId;
        if (!isset($this->calibradores[$usuarioId])) {
            $contexto = EvaluacionFuncion::create()->obtenerContextoUsuario($usuarioId);
            $perfilesUsuario = ObjectUtil::isEmpty($contexto) ? [] : array_map('trim', explode(',', (string) $contexto[0]['perfiles']));
            $perfilesCalibracion = array_map('trim', explode(',', (string) ParametroSistema::create()->obtenerValor(
                self::PARAMETRO_CALIBRACION_PERFILES, '')));
            $this->calibradores[$usuarioId] = count(array_intersect(array_filter($perfilesUsuario), array_filter($perfilesCalibracion))) > 0;
        }
        return $this->calibradores[$usuarioId];
    }

    /**
     * Suma a la lista del usuario las evaluaciones finalizadas del período que aún no ve (solo_calibracion: las abre
     * únicamente para calibrarlas) y el estado de la calibración en todas.
     */
    private function agregarEvaluacionesParaCalibrar(array $evaluaciones, $periodoId)
    {
        $calibracion = [];
        foreach ((array) AsignarEvaluacion::create()->listarEvaluacionesParaCalibrar($periodoId) as $evaluacion) {
            $calibracion[(int) $evaluacion['id']] = $evaluacion;
        }
        foreach ($evaluaciones as $i => $evaluacion) {
            $id = (int) $evaluacion['id'];
            $evaluaciones[$i]['calibracion_estado'] = isset($calibracion[$id]) ? $calibracion[$id]['calibracion_estado'] : null;
            unset($calibracion[$id]);
        }
        foreach ($calibracion as $evaluacion) {
            $evaluaciones[] = array_merge($evaluacion, ['solo_calibracion' => 1, 'evaluado_por_usuario' => 0, 'estado' => 1]);
        }
        return $evaluaciones;
    }

    /** Evaluación que el usuario puede calibrar: es de Talento Humano y la evaluación está finalizada en un período abierto. */
    private function obtenerEvaluacionCalibrable($evaluacionId, $usuarioId)
    {
        if (!$this->esCalibrador($usuarioId)) {
            throw new WarningException('Solo Talento Humano calibra la evaluación de competencias.');
        }
        $respuesta = AsignarEvaluacion::create()->obtenerCabeceraCalibracion($evaluacionId);
        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException('La evaluación no existe.');
        }
        $evaluacion = $respuesta[0];
        if ((int) $evaluacion['evaluacion_tipo_id'] !== self::TIPO_COMPETENCIAS || (int) $evaluacion['evaluacion_estado'] !== 1) {
            throw new WarningException('Solo se calibran evaluaciones de competencias activas.');
        }
        if ((int) $evaluacion['estado_evaluacion_id'] !== self::ESTADO_EVALUACION_FINALIZADA) {
            throw new WarningException('La evaluación debe estar finalizada (jefe y evaluador asignado) antes de calibrarla.');
        }
        if ((int) $evaluacion['periodo_estado'] !== 1) {
            throw new WarningException('Solo se calibran evaluaciones de un período abierto.');
        }
        return $evaluacion;
    }

    /** COMPETENCIAS_CALIBRACION_EVALUADOR: ASIGNADO (por defecto), JEFE o AMBOS. */
    private function evaluadorCalibracion()
    {
        $evaluador = strtoupper(trim((string) ParametroSistema::create()->obtenerValor(self::PARAMETRO_CALIBRACION_EVALUADOR, self::CALIBRACION_EVALUADOR_DEFECTO)));
        return isset(self::CALIBRACION_EVALUADORES[$evaluador]) ? $evaluador : self::CALIBRACION_EVALUADOR_DEFECTO;
    }

    /**
     * Respuestas de la evaluación que se pueden calibrar, con su calibración (evaluacion_asignada_detalle.id => fila):
     * las del jefe y las del evaluador asignado (las que registró usuario_asignado_id), con pregunta activa.
     */
    private function respuestasCalibracion($evaluacionId)
    {
        $respuestas = [];
        foreach ((array) AsignarEvaluacion::create()->listarDetalleCalibracion($evaluacionId) as $fila) {
            $respuestas[(int) $fila['id']] = $fila;
        }
        return $respuestas;
    }

    /** Las que se calibran según COMPETENCIAS_CALIBRACION_EVALUADOR. */
    private function respuestasCalibrables($evaluacionId)
    {
        $tipos = self::CALIBRACION_EVALUADORES[$this->evaluadorCalibracion()];
        return array_filter($this->respuestasCalibracion($evaluacionId), function ($fila) use ($tipos) {
            return in_array((int) $fila['evaluador_tipo'], $tipos, true);
        });
    }

    /**
     * Agrega a cada respuesta del jefe y del evaluador asignado su nivel calibrado y su sustento (null si no se calibró),
     * y devuelve el estado de la calibración: {calibrada, comentario, fecha, usuario, puede (lo decide
     * obtenerConfiguracionesCalibracion)}.
     */
    private function agregarCalibracion(array &$preguntasJefe, array &$preguntasAsignado, $evaluacionId)
    {
        $cabecera = AsignarEvaluacion::create()->obtenerCabeceraCalibracion($evaluacionId);
        $cabecera = ObjectUtil::isEmpty($cabecera) ? [] : $cabecera[0];
        $calibrada = isset($cabecera['calibracion_estado']) && $cabecera['calibracion_estado'] === self::CALIBRADA;
        $respuestas = $calibrada ? $this->respuestasCalibracion($evaluacionId) : [];
        $agregar = function (array &$preguntas) use ($respuestas) {
            foreach ($preguntas as $i => $pregunta) {
                $id = (int) $pregunta['id'];
                $preguntas[$i]['valor_calibrado'] = isset($respuestas[$id]) ? $respuestas[$id]['valor_calibrado'] : null;
                $preguntas[$i]['comentario_calibracion'] = isset($respuestas[$id]) ? $respuestas[$id]['comentario_calibracion'] : null;
            }
        };
        $agregar($preguntasJefe);
        $agregar($preguntasAsignado);
        return [
            'calibrada' => $calibrada,
            'comentario' => $calibrada ? $cabecera['calibracion_comentario'] : null,
            'fecha' => $calibrada ? $cabecera['fecha_calibracion'] : null,
            'usuario' => $calibrada ? ($cabecera['usuario_calibracion_nombre'] ?: $cabecera['usuario_calibracion']) : null,
            'puede' => false,
        ];
    }
}
