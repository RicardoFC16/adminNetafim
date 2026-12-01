<?php

require_once __DIR__ . '/../../modelo/9box/EstructuraOrganizacional.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';

/**
 * Estructura organizacional (Configuración > Estructura organizacional).
 * El gerente del area y el jefe de la sub-area definen el lider directo de cada colaborador.
 * Estados de area y sub-area: 1 activo, 2 inactivo.
 */
class EstructuraOrganizacionalNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    const LARGO_NOMBRE = 200;
    const ESTADOS = [1, 2];

    /**
     * @return EstructuraOrganizacionalNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /** Areas, sub-areas y catalogos (empresas y personas activas) de la pantalla. */
    public function obtenerPanel()
    {
        return [
            'areas' => (array) EstructuraOrganizacional::create()->listarAreas(),
            'subAreas' => (array) EstructuraOrganizacional::create()->listarSubAreas(),
            'empresas' => (array) EstructuraOrganizacional::create()->listarEmpresas(),
            'personas' => (array) EstructuraOrganizacional::create()->listarPersonas(),
        ];
    }

    public function guardarArea($id, $descripcion, $empresaId, $gerenteId, $usuarioId, $gerenteManual = null)
    {
        $descripcion = $this->validarNombre($descripcion, 'Ingrese el nombre del área.');
        if (ObjectUtil::isEmpty($empresaId)) {
            throw new WarningException('Seleccione la empresa.');
        }
        return $this->validarRespuesta(EstructuraOrganizacional::create()->guardarArea(
            $this->idONulo($id), $descripcion, (int) $empresaId, $this->idONulo($gerenteId), $usuarioId, $this->marcaManual($gerenteManual)));
    }

    public function cambiarEstadoArea($id, $estado)
    {
        return $this->validarRespuesta(EstructuraOrganizacional::create()->cambiarEstadoArea((int) $id, $this->validarEstado($estado)));
    }

    public function guardarSubArea($id, $descripcion, $areaId, $jefeId, $usuarioId, $jefeManual = null)
    {
        $descripcion = $this->validarNombre($descripcion, 'Ingrese el nombre de la sub-área.');
        if (ObjectUtil::isEmpty($areaId)) {
            throw new WarningException('Seleccione el área.');
        }
        return $this->validarRespuesta(EstructuraOrganizacional::create()->guardarSubArea(
            $this->idONulo($id), $descripcion, (int) $areaId, $this->idONulo($jefeId), $usuarioId, $this->marcaManual($jefeManual)));
    }

    public function cambiarEstadoSubArea($id, $estado)
    {
        return $this->validarRespuesta(EstructuraOrganizacional::create()->cambiarEstadoSubArea((int) $id, $this->validarEstado($estado)));
    }

    private function validarNombre($valor, $mensaje)
    {
        $valor = $this->texto($valor);
        $this->validarRequerido($valor, $mensaje);
        $this->validarLargo($valor, self::LARGO_NOMBRE, 'El nombre');
        return $valor;
    }

    private function validarEstado($estado)
    {
        $estado = (int) $estado;
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new WarningException('Estado no válido.');
        }
        return $estado;
    }

    private function idONulo($id)
    {
        return ObjectUtil::isEmpty($id) ? null : (int) $id;
    }

    /** Gerente o jefe definido por Talento Humano: 1 / 0; null (sin dato) conserva la marca actual. */
    private function marcaManual($valor)
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        return in_array($valor, [true, 1, '1', 'true'], true) ? 1 : 0;
    }
}
