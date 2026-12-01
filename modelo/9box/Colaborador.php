<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Mantenedor de colaboradores (persona + usuario de acceso).
 */
class Colaborador extends ModeloBase
{

    /**
     * @return Colaborador
     */
    static function create()
    {
        return parent::create();
    }

    public function listar()
    {
        $this->commandPrepare("sp_colaborador_listar");
        return $this->commandGetData();
    }

    public function obtenerXId($id)
    {
        $this->commandPrepare("sp_colaborador_obtenerXId");
        $this->commandAddParameter(":vin_id", $id);
        return $this->commandGetData();
    }

    public function guardar($id, $tipoDocumento, $documento, $nombres, $codigoSap, $sexo, $fechaIngreso, $correo,
                            $celular, $empresaId, $areaId, $subAreaId, $cargoId, $usuario, $usuarioCreacion)
    {
        $this->commandPrepare("sp_colaborador_guardar");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_tipo_documento", $tipoDocumento);
        $this->commandAddParameter(":vin_documento", $documento);
        $this->commandAddParameter(":vin_nombres", $nombres);
        $this->commandAddParameter(":vin_codigo_sap", $codigoSap);
        $this->commandAddParameter(":vin_sexo", $sexo);
        $this->commandAddParameter(":vin_fecha_ingreso", $fechaIngreso);
        $this->commandAddParameter(":vin_correo", $correo);
        $this->commandAddParameter(":vin_celular", $celular);
        $this->commandAddParameter(":vin_empresa_id", $empresaId);
        $this->commandAddParameter(":vin_area_id", $areaId);
        $this->commandAddParameter(":vin_sub_area_id", $subAreaId);
        $this->commandAddParameter(":vin_cargo_id", $cargoId);
        $this->commandAddParameter(":vin_usuario", $usuario);
        $this->commandAddParameter(":vin_usuario_creacion", $usuarioCreacion);
        return $this->commandGetData();
    }

    /**
     * Guarda (o quita, con $evaluadorId null) el segundo evaluador (N+1) del colaborador y lo aplica a su evaluación de
     * competencias del período abierto mientras el N+1 no haya calificado. No lo marca como registro manual.
     */
    public function guardarSegundoEvaluador($personaId, $evaluadorId, $usuarioId)
    {
        $this->commandPrepare("sp_colaborador_segundo_evaluador_guardar");
        $this->commandAddParameter(":vin_persona_id", $personaId);
        $this->commandAddParameter(":vin_evaluador_id", $evaluadorId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function cambiarEstado($id, $estado, $usuarioId)
    {
        $this->commandPrepare("sp_colaborador_cambiarEstado");
        $this->commandAddParameter(":vin_id", $id);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function obtenerEmpresas()
    {
        $this->commandPrepare("sp_colaborador_obtenerEmpresas");
        return $this->commandGetData();
    }

    public function obtenerAreas()
    {
        $this->commandPrepare("sp_colaborador_obtenerAreas");
        return $this->commandGetData();
    }

    public function obtenerSubAreas()
    {
        $this->commandPrepare("sp_colaborador_obtenerSubAreas");
        return $this->commandGetData();
    }

    public function obtenerCargos()
    {
        $this->commandPrepare("sp_colaborador_obtenerCargos");
        return $this->commandGetData();
    }

    public function obtenerResumen()
    {
        $this->commandPrepare("sp_colaborador_resumen");
        return $this->commandGetData();
    }

    public function obtenerNiveles()
    {
        $this->commandPrepare("sp_competencia_nivel_listar");
        return $this->commandGetData();
    }

    public function obtenerEstadoSincronizacion()
    {
        $this->commandPrepare("sp_sincronizacion_sap_estado");
        return $this->commandGetData();
    }

    public function obtenerHistorialSincronizacion($limite)
    {
        $this->commandPrepare("sp_sincronizacion_sap_historial");
        $this->commandAddParameter(":vin_limite", $limite);
        return $this->commandGetData();
    }

    /** Página del historial de sincronización (más reciente primero); cada fila trae el total que cumple los filtros. */
    public function listarHistorialSincronizacion($desde, $hasta, $estado, $origen, $soloCambios, $inicio, $cantidad)
    {
        $this->commandPrepare("sp_sincronizacion_sap_historial_listar");
        $this->commandAddParameter(":vin_desde", $desde);
        $this->commandAddParameter(":vin_hasta", $hasta);
        $this->commandAddParameter(":vin_estado", $estado);
        $this->commandAddParameter(":vin_origen", $origen);
        $this->commandAddParameter(":vin_solo_cambios", $soloCambios);
        $this->commandAddParameter(":vin_inicio", $inicio);
        $this->commandAddParameter(":vin_cantidad", $cantidad);
        return $this->commandGetData();
    }

    public function sincronizarSap($origen, $usuarioId)
    {
        $this->commandPrepare("sp_sincronizacion_sap_ejecutar");
        $this->commandAddParameter(":vin_origen", $origen);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
}
