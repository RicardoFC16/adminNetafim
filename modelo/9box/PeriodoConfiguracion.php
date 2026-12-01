<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Configuracion de un periodo: ejes y cuadrantes del 9Box, componentes de cada eje con su peso,
 * reglas habilitadas, publicacion e historial de cambios.
 */
class PeriodoConfiguracion extends ModeloBase
{

    /**
     * @return PeriodoConfiguracion
     */
    static function create()
    {
        return parent::create();
    }

    /** Completa la configuracion que falte copiando la del periodo origen (o los valores por defecto). */
    public function inicializar($periodoId, $origenId)
    {
        $this->commandPrepare("sp_periodo_configuracion_inicializar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_origen_id", $origenId);
        return $this->commandGetData();
    }

    public function obtenerEjes($periodoId)
    {
        $this->commandPrepare("sp_periodo_configuracion_obtener");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function obtenerCuadrantes($periodoId)
    {
        $this->commandPrepare("sp_periodo_cuadrante_obtener");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function obtenerReglas($periodoId)
    {
        $this->commandPrepare("sp_periodo_regla_obtener");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function guardarEje($periodoId, $eje, $nombre, $descripcion, $limiteMedio, $limiteAlto, $maximo)
    {
        $this->commandPrepare("sp_periodo_eje_guardar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_eje", $eje);
        $this->commandAddParameter(":vin_nombre", $nombre);
        $this->commandAddParameter(":vin_descripcion", $descripcion);
        $this->commandAddParameter(":vin_limite_medio", $limiteMedio);
        $this->commandAddParameter(":vin_limite_alto", $limiteAlto);
        $this->commandAddParameter(":vin_maximo", $maximo);
        return $this->commandGetData();
    }

    /** Componentes que ofrece el modelo del periodo, con su peso y obligatoriedad. */
    public function obtenerComponentes($periodoId)
    {
        $this->commandPrepare("sp_periodo_componente_obtener");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        return $this->commandGetData();
    }

    public function guardarComponente($periodoId, $componenteId, $peso, $obligatorio)
    {
        $this->commandPrepare("sp_periodo_componente_guardar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_componente_id", $componenteId);
        $this->commandAddParameter(":vin_peso", $peso);
        $this->commandAddParameter(":vin_obligatorio", $obligatorio);
        return $this->commandGetData();
    }

    /**
     * Completa los componentes del periodo: copia los del origen si tiene el mismo modelo y lo que falte lo toma
     * del modelo. $reemplazar borra antes los actuales (al cambiar el modelo del periodo).
     */
    public function inicializarComponentes($periodoId, $origenId, $reemplazar)
    {
        $this->commandPrepare("sp_periodo_componente_inicializar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_origen_id", $origenId);
        $this->commandAddParameter(":vin_reemplazar", $reemplazar ? 1 : 0);
        return $this->commandGetData();
    }

    public function guardarCuadrante($periodoId, $codigo, $titulo, $recomendacion, $color)
    {
        $this->commandPrepare("sp_periodo_cuadrante_guardar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_codigo", $codigo);
        $this->commandAddParameter(":vin_titulo", $titulo);
        $this->commandAddParameter(":vin_recomendacion", $recomendacion);
        $this->commandAddParameter(":vin_color", $color);
        return $this->commandGetData();
    }

    public function guardarConteoCuadrante($periodoId, $codigo, $total)
    {
        $this->commandPrepare("sp_periodo_cuadrante_guardarConteo");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_codigo", $codigo);
        $this->commandAddParameter(":vin_total", $total);
        return $this->commandGetData();
    }

    /** Eje de la matriz que va en vertical: 'X' desempeño (matriz de Talento Humano) o 'Y' potencial (original). */
    public function guardarOrientacion($periodoId, $ejeVertical)
    {
        $this->commandPrepare("sp_periodo_matriz_orientacion_guardar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_eje_vertical", $ejeVertical);
        return $this->commandGetData();
    }

    /**
     * Inactiva ($activo = 0) o reactiva las evaluaciones de competencias de una categoria en el periodo por una regla
     * ($motivo). Devuelve vout_cambiadas y vout_con_asignaciones (las que siguen activas por tener evaluaciones asignadas).
     */
    public function aplicarCompetenciasCategoria($periodoId, $categoriaId, $activo, $motivo)
    {
        $this->commandPrepare("sp_evaluacion_competencias_categoria_aplicar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_categoria_id", $categoriaId);
        $this->commandAddParameter(":vin_activo", $activo);
        $this->commandAddParameter(":vin_motivo", $motivo);
        return $this->commandGetData();
    }

    public function guardarRegla($periodoId, $reglaId, $activo)
    {
        $this->commandPrepare("sp_periodo_regla_guardar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_regla_id", $reglaId);
        $this->commandAddParameter(":vin_activo", $activo);
        return $this->commandGetData();
    }

    public function publicar($periodoId, $usuarioId)
    {
        $this->commandPrepare("sp_periodo_publicar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function registrarHistorial($periodoId, $accion, $detalle, $usuarioId)
    {
        $this->commandPrepare("sp_periodo_historial_registrar");
        $this->commandAddParameter(":vin_periodo_id", $periodoId);
        $this->commandAddParameter(":vin_accion", $accion);
        $this->commandAddParameter(":vin_detalle", $detalle);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }

    public function listarHistorial($limite)
    {
        $this->commandPrepare("sp_periodo_historial_listar");
        $this->commandAddParameter(":vin_limite", $limite);
        return $this->commandGetData();
    }
}
