<?php

require_once __DIR__ . "/../core/ModeloBase.php";
require_once __DIR__ . "/../enumeraciones/EstadoGenerico.php";

/**
 * Description of AsignarRevisor
 *
 * @author imagina014
 */
class AsignarRevisor extends ModeloBase {

    /**
     * 
     * @return AsignarRevisor
     */
    static function create() {
        return parent::create();
    }

    public function obtenerConfiguracionesIniciales(){
        $this->commandPrepare('sp_asignar_revisor_obtenerUsuarios');
        return $this->commandGetData();
    }
    
    public function obtenerUsuarios(){
        $this->commandPrepare('sp_asignar_revisor_obtenerUsuariosNoAsignados');
        return $this->commandGetData();
    }
    
    public function obtenerUsuarioXId($usuarioId){
        $this->commandPrepare('sp_asignar_revisor_obtenerUsuarioXId');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        return $this->commandGetData();
    }
    
    public function guardarUsuario($usuarioId,$jefeId,$gerenteId,$usuarioCreacion,$id){
        $this->commandPrepare('sp_asignar_revisor_guardar');
        $this->commandAddParameter(':vin_usuario_id', $usuarioId);
        $this->commandAddParameter(':vin_jefe_id', $jefeId);
        $this->commandAddParameter(':vin_gerente_id', $gerenteId);
        $this->commandAddParameter(':vin_usuario_creacion_id', $usuarioCreacion);
        $this->commandAddParameter(':vin_id', $id);
        return $this->commandGetData();
    }
    
    public function eliminarUsuario($id){
        $this->commandPrepare('sp_asignar_revision_eliminarUsuario');
        $this->commandAddParameter('vin_id', $id);
        return $this->commandGetData();
    }
}

