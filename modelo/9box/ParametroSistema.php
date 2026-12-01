<?php

require_once __DIR__ . "/../core/ModeloBase.php";

/**
 * Parametros configurables del sistema (tabla parametro_sistema).
 */
class ParametroSistema extends ModeloBase
{
    const FUNCIONES_MAX_POR_PUESTO = 'FUNCIONES_MAX_POR_PUESTO';
    const FEEDBACK_PERFILES_ADMINISTRACION = 'FEEDBACK_PERFILES_ADMINISTRACION';
    const FEEDBACK_AVISO_LECTURA_LIDER = 'FEEDBACK_AVISO_LECTURA_LIDER';
    const EVALUACION_PERFILES_ADMINISTRACION = 'EVALUACION_PERFILES_ADMINISTRACION';
    const OBJETIVOS_PUNTAJE_MAXIMO = 'OBJETIVOS_PUNTAJE_MAXIMO';
    const PDI_PERFILES_ADMINISTRACION = 'PDI_PERFILES_ADMINISTRACION';
    const PDI_TAMANO_MAXIMO_MB = 'PDI_TAMANO_MAXIMO_MB';
    const PDI_AVANCE_SOLO_AUMENTA = 'PDI_AVANCE_SOLO_AUMENTA';
    const PDI_CORREOS_TALENTO_HUMANO = 'PDI_CORREOS_TALENTO_HUMANO';
    const PDI_FLUJO = 'PDI_FLUJO';
    const INDICADORES_PERFILES_ACCESO = 'INDICADORES_PERFILES_ACCESO';
    // Ambiente de pruebas (QAS): todos los correos van a estos correos; vacio = a sus destinatarios (EmailEnvioUtil)
    const CORREO_DESVIAR_A = 'CORREO_DESVIAR_A';
    const CORREO_COPIA = 'CORREO_COPIA';
    const MI_EVALUACION_ESTADOS_FEEDBACK = 'MI_EVALUACION_ESTADOS_FEEDBACK';
    // Perfiles que marcan las posiciones estrategicas y usan su filtro (PosicionEstrategicaNegocio)
    const POSICIONES_ESTRATEGICAS_PERFILES = 'POSICIONES_ESTRATEGICAS_PERFILES';

    /**
     * @return ParametroSistema
     */
    static function create()
    {
        return parent::create();
    }

    /** Valor del parametro, o $porDefecto si no existe. */
    public function obtenerValor($codigo, $porDefecto = null)
    {
        $this->commandPrepare("sp_parametro_obtener");
        $this->commandAddParameter(":vin_codigo", $codigo);
        $respuesta = $this->commandGetData();
        return empty($respuesta) ? $porDefecto : $respuesta[0]['valor'];
    }

    public function guardarValor($codigo, $valor, $usuarioId)
    {
        $this->commandPrepare("sp_parametro_guardar");
        $this->commandAddParameter(":vin_codigo", $codigo);
        $this->commandAddParameter(":vin_valor", $valor);
        $this->commandAddParameter(":vin_usuario_id", $usuarioId);
        return $this->commandGetData();
    }
}
