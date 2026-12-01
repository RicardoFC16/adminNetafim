<?php

require_once __DIR__ . '/../../modelo/9box/PRP.php';
require_once __DIR__ . '/../../modelo/9box/Participante.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modelo/9box/ConsultaSql.php';
require_once __DIR__ . '/../../modeloNegocio/9box/AsignarEvaluacionNegocio.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modelo/9box/EvaluacionFuncion.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';

class PRPNegocio extends ModeloNegocioBase {
    /**
     * 
     * @return PRPNegocio
     */
    static function create() {
        return parent::create();
    }
    
    public function getAll($prpId, $usuarioId) {
        return PRP::create()->getAll($prpId, $usuarioId);
    }

    public function obtenerConfiguracionesIniciales($usuarioId, $tipoEvaluacionId) {
        
        if ($tipoEvaluacionId != 3) {
            $respuesta->evaluacion = AsignarEvaluacion::create()->obtenerConfiguracionesIniciales($usuarioId, $tipoEvaluacionId);
            $respuesta->categoria = Categoria::create()->obtenerActivos();
            $respuesta->periodo = Periodo::create()->getAll();
        } else {
            $respuesta->periodo = Periodo::create()->getAll();
            $respuesta->evaluacion = AsignarEvaluacion::create()->obtenerConfiguracionesInicialesPeriodoPrueba($usuarioId, $tipoEvaluacionId);
        }
        return $respuesta;
    }

    public function obtenerConfiguracionesInicialesPeriodoPrueba($usuarioId, $tipoEvaluacionId) {
        return $respuesta = PeriodoNegocio::create()->obtenerPeriodosActivos();
    }

    public function guardarEvaluacionPeriodoPrueba($usuarioId, $tipoEvaluacionId) {
        $participantes = PRP::create()->ObtenerParticipantesPeriodoPrueba(); //obtener todos los datos de las persaonas en perioo de prueba desde nisira
        foreach ($participantes as $index => $participante) {
            $participanteId = $participante['id'];
            $respuestaEvaluacion = AsignarEvaluacionNegocio::create()->guardarEvaluacion($usuarioId, $participanteId, $tipoEvaluacionId);
        }
        $respuesta = PeriodoNegocio::create()->obtenerPeriodosActivos();
        return $respuesta;
    }

    public function guardarPRP($anioId, $usuarioId, $valor, $estado, $usuarioCreacion) {
        return PRP::create()->guardarPRP($anioId, $usuarioId, $valor, $estado, $usuarioCreacion);
    }

    public function delete($usuarioId) {
        return PRP::create()->delete($usuarioId);
    }

    public function getAllAnios() {
        return PRP::create()->getAllAnios();
    }

    public function importPRP($xml, $usuarioCreacion) {
        $array = $this->importaPRPXML($xml, $usuarioCreacion);
        return $array;
    }

    private function importaPRPXML($xml, $usuarioCreacion) {
        $filasImportadas = 0;
        $row = 3;
        $errors = array();
        $dom = new DOMDocument;
        $xml = "<root>" . $xml . "</root>";
        $xml = str_replace("datos prp", "datos_prp", $xml);
        $xml = str_replace("año", "anio", $xml);
        $dom->loadXML($xml);
        $prp = simplexml_import_dom($dom);
        for ($i = 0; $i < count($prp); $i++) {
            $p = $prp->prp[$i];
            $anio = trim((string) $p->anio);
            $usuario = trim((string) $p->usuario);
            $valor = trim((string) $p->valor);
            $v_anio = $this->isValid($anio, "anio");
            $v_usuario = $this->isValid($usuario, "usuario");
            $v_valor = $this->isValid($valor, "valor");
            if (!($v_anio && $v_usuario && $v_valor)) {
                $cause = $v_anio ? "" : "Año erroneo \n";
                $cause .= $v_usuario ? "" : "Usuario erroneo \n";
                $cause .= $v_valor ? "" : "Valor erroneo \n";
                $errors[] = array("row" => $row, "cause" => $cause);
            } else {
                // si todo esta bien tratamos de insertar
                $response = PRP::create()->saveImporta($anio, $usuario, $valor, $usuarioCreacion);
                if ($response[0]["vout_estado"] == 0) {
                    $cause = $response[0]["vout_mensaje"];
                    $errors[] = array("row" => $row, "cause" => $cause);
                } else {
                    $filasImportadas ++;
                }
            }
            $row++;
        }
        if ($row == $filasImportadas + 2) {
            $this->setMensajeEmergente("Importacion finalizada. Se procesaron $filasImportadas de " . ($row - 2) . " filas.");
        }

        return $errors;
    }

    public function isValid($value, $type) {
        $valid = true;
        switch ($type) {
            case "anio":
                if (strlen($value) != 4 || !is_numeric($value)) {
                    $valid = false;
                }
                break;
            case "usuario":
                if (strlen($value) == 0 || is_numeric($value)) {
                    $valid = false;
                }
                break;
            case "valor":
                if (strlen($value) != 1 || !is_numeric($value) || ($value < 1 || $value > 5)) {
                    $valid = false;
                }
                break;
        }
        return $valid;
    }

    /**
     * Participantes del período con el estado de sus evaluaciones (estado_evaluaciones):
     *   ASIGNADAS: ya tiene sus evaluaciones; POR_GENERAR: le corresponden evaluaciones que aún no se generan;
     *   SOLO_FUNCIONES: no le corresponden (operario sin competencias ni objetivos en el período);
     *   FALTA_CONFIGURAR: falta su evaluación en Configuración > Evaluaciones (falta = cuál);
     *   SIN_EVALUACIONES: no tiene y no se generan (participación inactiva o período que no está abierto).
     */
    public function obtenerParticipantesXPeriodo($periodoId) {
        $participantes = PRP::create()->obtenerParticipantesXPeriodo($periodoId);
        $periodoActivo = Periodo::create()->obtenerPeriodoActivo();
        $abierto = !ObjectUtil::isEmpty($periodoActivo) && (int) $periodoActivo[0]['periodo_id'] === (int) $periodoId;
        foreach ((array) $participantes as $i => $participante) {
            $participantes[$i]['falta'] = null;
            if ((int) $participante['evaluaciones'] > 0) {
                $participantes[$i]['estado_evaluaciones'] = 'ASIGNADAS';
            } elseif (!$abierto || (int) $participante['estado'] !== 1 || ObjectUtil::isEmpty($participante['categoria_id'])) {
                $participantes[$i]['estado_evaluaciones'] = 'SIN_EVALUACIONES';
            } else {
                $evaluaciones = AsignarEvaluacionNegocio::create()->evaluacionesPorAsignar($participante['categoria_id'], $participante['cargo_id'], $periodoId);
                $participantes[$i]['falta'] = $evaluaciones['falta'];
                $participantes[$i]['estado_evaluaciones'] = $evaluaciones['falta'] !== null ? 'FALTA_CONFIGURAR'
                    : (empty($evaluaciones['asignar']) ? 'SOLO_FUNCIONES' : 'POR_GENERAR');
            }
        }
        return $participantes;
    }

    /** Evaluaciones que se asignan en el periodo segun la composicion de sus ejes (Configuración por período). */
    public function obtenerComposicionPeriodo($periodoId) {
        if (ObjectUtil::isEmpty($periodoId)) {
            return null;
        }
        $resultados = ResultadoEvaluacionNegocio::create();
        return [
            'desempenio' => $resultados->describirEje($periodoId, 'X'),
            'potencial' => $resultados->describirEje($periodoId, 'Y'),
            'objetivos' => $resultados->pesoComponente($periodoId, 'OBJETIVOS') > 0,
            'funciones' => $resultados->pesoComponente($periodoId, 'FUNCIONES') > 0,
        ];
    }

    public function obtenerParticipantesEnPeriodoPruebaXPeriodo($periodoId) {
        $respuesta = PRP::create()->obtenerParticipantesEnPeriodoPruebaXPeriodo($periodoId);
        return $respuesta;
    }

    public function obtenerNoRegistradosXPeriodo($periodoId) {
        $respuesta = PRP::create()->obtenerNoRegistradosXPeriodo($periodoId);
        return $respuesta;
    }

    public function activarUsuario($usuarioId, $periodoId, $participanteId) {
        $respuestaActivar = PRP::create()->activarUsuario($usuarioId, $periodoId, $participanteId);
//        if ($respuestaActivar[0]['vout_exito'] != 1) {
//            throw new WarningException('no se pudo activar');
//        }
        $respuesta = AsignarEvaluacionNegocio::create()->guardarEvaluacionIndividual($usuarioId, $participanteId);
        return $respuestaActivar;
    }

    /** $areaId / $subAreaId: registra solo a los del filtro de la pantalla (null = a todos). */
    public function activarTodosUsuarios($usuarioId, $periodoId, $areaId = null, $subAreaId = null) {
        // CHL
//        $listaColaboradores = $colaboradores->colaboradores;
//        foreach ($listaColaboradores as $item => $valor) {
//            $participanteId = $valor['id'];
            $respuestaActivar = PRP::create()->activarParticipanteTodos($periodoId, $usuarioId, $areaId, $subAreaId);
//        }
        return $respuestaActivar;
    }

    public function obtenerPendientesEvaluacion($periodoId) {
        return PRP::create()->obtenerPendientesEvaluacion($periodoId);
    }

    public function registrarEvaluaciones($usuarioId, $colaboradores) {
        $listaColaboradores = $colaboradores->colaboradores;
        $respuesta = AsignarEvaluacionNegocio::create()->guardarEvaluacion($usuarioId, $listaColaboradores);
        return $respuesta;
    }

    /** $usuarioAccionId: quien quita al participante (queda en la auditoria de su evaluacion de funciones). */
    public function eliminarUsuario($participanteId, $periodoId, $usuarioAccionId = null) {
        $respuestaUsuario = Participante::create()->obtenerUsuarioXParticipantePRP($participanteId);
        $usuarioId = $respuestaUsuario[0]['usuario_id'];
        $respuestaEvaluacion = Evaluacion::create()->eliminarEvaluacionAsignadaXParticipanteXPeriodo($usuarioId, $periodoId);
        if ($respuestaEvaluacion[0]['vout_exito'] != 1) {
            throw new WarningException('Ocurrió un error');
        }
        EvaluacionFuncion::create()->eliminarXUsuarioXPeriodo($usuarioId, $periodoId, $usuarioAccionId);
        $respuesta = PRP::create()->eliminarUsuario($participanteId);
        if ($respuesta[0]['vout_exito'] != 1) {
            throw new WarningException('Ocurrió un error');
        }
        return $respuesta;
    }

}
