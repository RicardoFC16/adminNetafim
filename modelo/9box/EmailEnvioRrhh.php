<?php

require_once __DIR__ . '/../core/ModeloBase.php';
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/**

 */
class EmailEnvioRrhh extends ModeloBase {

    /**
     * 
     * @return EmailEnvioRrhh
     */
    static function create() {
        return parent::create();
    }

    public function obtenerPendientesEvaluacion($diasNotificacion) {
        $this->commandPrepare("sp_asignar_evaluacion_obtenerPendientes_Ev_P_Prueba");
        $this->commandAddParameter(":vin_dias", $diasNotificacion);
        return $this->commandGetData();
    }

    public function obtenerEmailPendientes() {
        $this->commandPrepare("sp_email_envio_obtener_pendientes");
        return $this->commandGetData();
    }
    public function obtenerResultados() {
        $this->commandPrepare("sp_asignar_evaluacion_obtenerResultados");
        return $this->commandGetData();
    }

    public function obtenerCorreosElectronicosRrhh() {
        $this->commandPrepare("sp_usuario_perfil_obtenerCorreosElectronicosRrhh");
        return $this->commandGetData();
    }
    
    public function obtenerPendientesEvaluacionDesempenioPotencial() {
        $this->commandPrepare("sp_evaluacion_asignada_obtenerPersonasEvaluacionPendiente");
        return $this->commandGetData();
    }
    public function sincronizarPersonas(){
        $this->commandPrepare("sincronizarPersonas");
        return $this->commandGetData();
    }
}
