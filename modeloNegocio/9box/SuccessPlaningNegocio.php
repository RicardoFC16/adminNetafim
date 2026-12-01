<?php

require_once __DIR__ . '/../../modelo/9box/SuccessPlaning.php';
require_once __DIR__ . '/../../modelo/9box/Educacion.php';
require_once __DIR__ . '/../../modelo/9box/Proceso.php';
require_once __DIR__ . '/../../modelo/9box/Empresa.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

class SuccessPlaningNegocio extends ModeloNegocioBase {

    /**
     * 
     * @return SuccessPlaningNegocio
     */
    static function create() {
        return parent::create();
    }

    public function getAdminParticipantesPorAnio($anioId, $usuarioId) {
        $tableIds = array();
        $participantes = Proceso::create()->getAllParticipantes($anioId, 1);
        foreach ($participantes as $participante) {
            $tableIds[] = $participante["usuario_id"];
        }
        $usuarios = Usuario::create()->getAllParticipantes($usuarioId);
        $usuariosResponse = array();
        foreach ($usuarios as $usuario) {
            if (in_array($usuario["id"], $tableIds)) {
                array_push($usuariosResponse, $usuario);
            }
        }
//        $usuarios = Usuario::create()->getAllParticipantesPorAnio($anioId, $usuarioId);
        return $usuariosResponse;
    }

    public function getAdminUsuariosParticipantes($usuarioId) {
        $usuarios = Usuario::create()->getAllParticipantes($usuarioId);
        return $usuarios;
    }

    public function agregarParticipantes($anioId, $participantes, $usuarioCreacion) {
        parse_str(urldecode($participantes), $participantes);
        Proceso::create()->limpiarParticipantes($anioId, 1);
        foreach ($participantes["participante"] as $usuario) {
            $response = Proceso::create()->insertParticipantes($anioId, $usuario, 1, $usuarioCreacion);
            if ($response[0]["vout_estado"] == 0) {
                throw new WarningException($response[0]["vout_mensaje"]);
            }
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function agregarParticipante($usuarioId, $participanteId, $periodoId) {
//        Proceso::create()->limpiarParticipantes($anioId, 1);
        $existe = Proceso::create()->obtenerParticipanteXId($participanteId);
        $id = $existe[0]['id'];
        if (ObjectUtil::isEmpty($id)) {
            $response = Proceso::create()->agregarParticipante($usuarioId, $participanteId, $periodoId);
        } else {
            throw new WarningException('El usuario ya está registrado');
        }
        if ($response[0]["vout_estado"] == 0) {
            throw new WarningException($response[0]["vout_mensaje"]);
        }
//        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
//        $response = $this->getAdminParticipantesPorAnio($anioId, $usuarioCreacion);
        return $response;
    }

    public function guardar($anioId, $main, $cargos, $potencial, $personal, $nomination, $risk, $successors, $comments, $usu_creacion) {
        parse_str(urldecode($personal), $personal);
        parse_str(urldecode($potencial), $potencial);
        parse_str(urldecode($nomination), $nomination);
        parse_str(urldecode($risk), $risk);
        parse_str(urldecode($successors), $successors);
        parse_str(urldecode($comments), $comments);
        foreach ($main as $i => $usuario) {

            $educacion = $personal["educacion"][$i];
            $tenencia = $personal["tenencia"][$i];
            $cargo = strlen(trim($cargos[$i])) == 0 ? null : $cargos[$i];
            Educacion::create()->saveEducacion($educacion, $usuario, $usu_creacion);

            $prp = $potencial["prp"][$i];
            $rendimiento = $potencial["rendimiento"][$i];
            $potencialid = $potencial["potencial"][$i];
            $key_talent = $potencial["keytalent"][$i];
            $key_employe = $potencial["keyemployee"][$i];

            $nominacion1 = $nomination["nomination1"][$i];
            $preparacion1 = $nomination["preparacion1"][$i];
            $nominacion2 = $nomination["nomination2"][$i];
            $preparacion2 = $nomination["preparacion2"][$i];

            $riesgo_retiro = $risk["riesgo"][$i];
            $razon_retiro = $risk["razon"][$i];
            $posicion_critica = $risk["critica"][$i];

            $sucesor1 = $successors["successor1"][$i];
            $prepsucesor1 = $successors["spreparacion1"][$i];
            $sucesor2 = $successors["successor2"][$i];
            $prepsucesor2 = $successors["spreparacion2"][$i];

            $comentario = $comments["comments"][$i];
            $response = SuccessPlaning::create()->insert($anioId, $usuario, $rendimiento, $potencialid, $key_talent, $key_employe, $nominacion1, $preparacion1, $nominacion2, $preparacion2, $riesgo_retiro, $posicion_critica, $sucesor1, $prepsucesor1, $sucesor2, $prepsucesor2, $comentario, $usu_creacion, $prp, $razon_retiro, $educacion, $cargo, $tenencia);
            if ($response[0]["vout_estado"] == 0) {
                throw new WarningException($response[0]["vout_mensaje"]);
            }
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

    public function getAllParticipantes($anioId, $usuarioId) {
        $usuarios = SuccessPlaning::create()->getAllParticipantes($anioId, $usuarioId);

        /* $excluidos = SuccessPlaning::create()->getAllExcluidos($anioId, $usuarioId);
          $response = array();
          foreach($excluidos as $excluido){
          $usuarios[] = $excluido;
          } */

//        foreach($usuarios as $k => $usuario){
//            //DATOS DEL JEFE
//            $jefe_cod  = $usuario["jefe_cod_ad"];
//            $jname= explode(".", $jefe_cod);
//            $usuarios[$k]["jefe"]["name"] = ucfirst(strtolower($jname[1])).", ".ucfirst(strtolower($jname[0]));
//            $usuarios[$k]["jefe"]["job_name"] = $usuarios[$k]["jefe_cargo"];
//            
//            //DATOS GENERALES DEL usuario
//            $usuarios[$k]["dni"] = Nisira::create()->getDNI($usuario["cod_ad"]);
////            $info = Nisira::create()->getDatosGenerales('00217629'); //00217629
//            $info = Nisira::create()->getDatosGenerales($usuarios[$k]["dni"]); //00217629
//            //$usuarios[$k]["first_name"] = strpos($info["NOMBRES"]," ")!== false ? array_shift(explode(" ",$info["NOMBRES"])) : $info["NOMBRES"];
//            //$usuarios[$k]["last_name"]  = $info["A_PATERNO"];
//            $cod_ad = $usuario["cod_ad"];
//            $fullname= explode(".", $cod_ad);
//            $usuarios[$k]["first_name"] = ucfirst(strtolower($fullname[0]));
//            $usuarios[$k]["last_name"]  = ucfirst(strtolower($fullname[1]));
//            $usuarios[$k]["gender"]     = $info["SEXO"];
//            //DATOS LABORALES DEL usuario
//            $labor = Nisira::create()->getDatosLaborales($usuarios[$k]["dni"]);
//            $usuarios[$k]["hire_date"] = $labor["FECHA_INGRESO"];
//            //FORMATEO DE DATOS
//            $usuarios[$k]["hire_date"]     = date("d/m/Y",  strtotime($usuarios[$k]["hire_date"]));
//            $usuarios[$k]["first_name"]    = ucfirst(strtolower($usuarios[$k]["first_name"]));
//            $usuarios[$k]["last_name"]     = ucfirst(strtolower($usuarios[$k]["last_name"]));
//            $usuarios[$k]["division"]      = ucfirst(strtolower($usuarios[$k]["division"]));
//            $usuarios[$k]["business_unit"] = ucfirst(str_replace("netafim ", "",strtolower($usuarios[$k]["org_nombre"])));
//            $usuarios[$k]["country"]       = ucfirst(str_replace("netafim ", "",strtolower($usuarios[$k]["org_nombre"])));
//            
//            $response[]= $usuarios[$k];
//        }
        // Obtener una lista de columnas
//        foreach ($usuarios as $clave => $fila) {
//            $firstName[$clave] = $fila['first_name'];
//            $lastName[$clave] = $fila['last_name'];
//        }
        // Ordenar los datos con volumen descendiente, edición ascendiente
        // Agregar $datos como el último parámetro, para ordenar por la clave común
//        array_multisort($firstName, SORT_ASC, $lastName, SORT_ASC, $usuarios);

        return $usuarios; //descomentar foreach y cambiar $usuario por $response
    }

    public function delete($id) {
        return Proceso::create()->delete($id);
    }

    //nuevas functions

    public function obtenerParticipantesXPeriodo($periodoId) {
        $respuesta = SuccessPlaning::create()->obtenerParticipantesXPeriodo($periodoId);
        return $respuesta;
    }

    public function obtenerUuariosXEmpresa($empresaId) {
        $respuesta = SuccessPlaning::create()->obtenerUuariosXEmpresa($empresaId);
        return $respuesta;
    }

    public function obtenerConfiguracionesParticipante() {
        $respuesta->empresa = Empresa::create()->obtenerEmpresaActivos();
        return $respuesta;
    }

    public function guardarParticipante($usuarioId, $participanteId, $periodoId) {
        $respuesta = SuccessPlaning::create()->guardarParticipante($usuarioId, $participanteId, $periodoId);
        return $respuesta;
    }

    public function obtenerConfiguracionesIniciales() {
        $respuesta = Periodo::create()->obtenerPeriodos();
        return $respuesta;
    }

    public function obtenerParticipantesPlanSucesionXPeriodo($periodo) {
        $respuesta = SuccessPlaning::create()->obtenerParticipantesPlanSucesionXPeriodo($periodo);

        foreach ($respuesta as $index => $item) {
            $usuarioId = $item['usuario_id'];
            $resultadoPotencial = SuccessPlaning::create()->obtenerValorPotencialXUsuario($periodo, $usuarioId);
            $resultadoDesempenio = SuccessPlaning::create()->obtenerValorDesempenioXUsuario($periodo, $usuarioId);
            $resultadoPotencialAnterior = SuccessPlaning::create()->obtenerPotencialAnteriorXUsuario($periodo, $usuarioId);
            $potencialAnterior = $resultadoPotencialAnterior[0]['var_resultado_potencial_anterior'];
            $potencial = $resultadoPotencial[0]['var_resultado_potencial'];
            $desempenio = $resultadoDesempenio[0]['var_resultado_desempenio'];
            $respuesta[$index]['potencial'] = $potencial;
            $respuesta[$index]['desempenio'] = $desempenio;
            $respuesta[$index]['potencial_anterior'] = $potencialAnterior;
        }
        return $respuesta;
    }

    public function guardarParticipantes($periodoId, $main, $cargos, $potencial, $personal, $nomination, $risk, $successors, $comments, $usu_creacion) {
        parse_str(urldecode($personal), $personal);
        parse_str(urldecode($potencial), $potencial);
        parse_str(urldecode($nomination), $nomination);
        parse_str(urldecode($risk), $risk);
        parse_str(urldecode($successors), $successors);
        parse_str(urldecode($comments), $comments);
        foreach ($main as $i => $usuario) {

            $educacion = $personal["educacion"][$i];
            $tenencia = $personal["tenencia"][$i];
            $cargo = strlen(trim($cargos[$i])) == 0 ? null : $cargos[$i];
//            Educacion::create()->saveEducacion($educacion, $usuario, $usu_creacion);

            $prp = $potencial["prp"][$i];
            $rendimiento = $potencial["rendimiento"][$i];
            $potencialid = $potencial["potencial"][$i];
            $key_talent = $potencial["keytalent"][$i];
            $key_employe = $potencial["keyemployee"][$i];

            $nominacion1 = $nomination["nomination1"][$i];
            $preparacion1 = $nomination["preparacion1"][$i];
            $nominacion2 = $nomination["nomination2"][$i];
            $preparacion2 = $nomination["preparacion2"][$i];

            $riesgo_retiro = $risk["riesgo"][$i];
            $razon_retiro = $risk["razon"][$i];
            $posicion_critica = $risk["critica"][$i];

            $sucesor1 = $successors["successor1"][$i];
            $prepsucesor1 = $successors["spreparacion1"][$i];
            $sucesor2 = $successors["successor2"][$i];
            $prepsucesor2 = $successors["spreparacion2"][$i];

            $comentario = $comments["comments"][$i];
            $response = SuccessPlaning::create()->insertarParticipante($periodoId, $usuario, $rendimiento, $potencialid, $key_talent, $key_employe, $nominacion1, $preparacion1, $nominacion2, $preparacion2, $riesgo_retiro, $posicion_critica, $sucesor1, $prepsucesor1, $sucesor2, $prepsucesor2, $comentario, $usu_creacion, $prp, $razon_retiro, $educacion, $cargo, $tenencia);
            if ($response[0]["vout_estado"] == 0) {
                throw new WarningException($response[0]["vout_mensaje"]);
            }
        }
        $this->setMensajeEmergente($response[0]["vout_mensaje"]);
        return $response;
    }

//    public function obtenerMatrizPotencialXPeriodo($periodoId) {
//        $usuarios = SuccessPlaning::create()->obtenerParticipantesPlanSucesionXPeriodo($periodoId);
//        return $usuarios;
//    }

}
