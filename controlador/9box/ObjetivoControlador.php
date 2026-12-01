<?php

require_once __DIR__ . '/../../modeloNegocio/9box/ObjetivoNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/UsuarioNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../util/Util.php';
require_once __DIR__ . '/../core/ControladorBase.php';
require_once __DIR__ . '/../../modelo/9box/Empresa.php';
require_once __DIR__ . '/../../modelo/9box/Objetivo.php';

/**
 * Description of ObjetivosControlador
 *
 * @author imagina014
 */
class ObjetivoControlador extends ControladorBase
{

    //put your code here
    public function obtenerObjetivosAnioXPeriodo()
    {
        $periodoId = $this->getParametro('periodoId');
        return ObjetivoNegocio::create()->obtenerObjetivosAnioXPeriodo($periodoId);
    }

    public function obtenerObjetivosIndividuales()
    {
        //        $periodoId = $this->getParametro('periodoId');
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta = ObjetivoNegocio::create()->obtenerObjetivosIndividuales($usuario_id);

        return $respuesta;
    }

    public function obtenerIndicadorFinalXId()
    {
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->obtenerIndicadorFinalXId($id);
        return $respuesta;
    }

    public function obtenerIndicadorFinalXIdXAnio()
    {
        $id = null;
        $periodo_id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->obtenerIndicadorFinalXIdXAnio($id, $periodo_id);
        return $respuesta;
    }

    public function obtenerIndicadorFinalXIdXArea()
    {
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->obtenerIndicadorFinalXIdXArea($id);
        return $respuesta;
    }

    public function obtenerObjetivosXCriterios()
    {
        $periodo = $this->getParametro('periodo');
        $colaborador = $this->getParametro('colaborador');
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta = ObjetivoNegocio::create()->obtenerObjetivosXCriterios($periodo, $colaborador, $usuario_id);
        return $respuesta;
    }

    public function obtenerObjetivosAreaXArea()
    {
        $areaId = $this->getParametro('areaId');
        $periodo_id = $this->getParametro('periodoId');
        return ObjetivoNegocio::create()->obtenerObjetivosAreaXArea($areaId, $periodo_id);
    }

    public function obtenerConfiguracionesIniciales()
    {
        $usuario = $this->params;
        $respuesta = new stdClass();

        $usuarioId = $this->getUsuarioId();

        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        $respuesta->estado = ObjetivoNegocio::create()->obtenerObjetivosXEstado();
        $respuesta->colaboradores = Participante::create()->obtenerColaboradoresXsubordinado($usuarioId);
        $respuesta->area = ObjetivoNegocio::create()->obtenerAreas();

        $respuesta->perfil = Participante::create()->obtenerPerfilXUsuario($usuarioId);
        $respuesta->usua = UsuarioNegocio::create()->obtenerUsuarioXid($usuarioId);
        $respuesta->dataUsuario = Objetivo::create()->obtenerXIdUsuarioInformacionCargo((int)$usuarioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesInicialesArea()
    {
        $respuesta = new stdClass();

        $respuesta->area = ObjetivoNegocio::create()->obtenerAreas();
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        return $respuesta;
    }

    public function editarObjetivoArea()
    {
        $respuesta = new stdClass();

        $id = $this->getParametro('id');
        $usuario = $this->params;
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        $respuesta->area = ObjetivoNegocio::create()->obtenerAreas();
        $respuesta->estado = ObjetivoNegocio::create()->obtenerObjetivosXEstado();
        $respuesta->propietario = Participante::create()->obtenerPropietarios();
        $respuesta->objetivo = Objetivo::create()->obtenerObjetivoAreaXId($id);
        return $respuesta;
    }

    public function obtenerConfiguracionesObjetivoOrganzacional()
    {
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->obtenerConfiguracionesObjetivoOrganzacional($id);
        return $respuesta;
    }

    public function editarObjetivoOrganizacional()
    {
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->editarObjetivoOrganizacional($id);
        return $respuesta;
    }

    public function obtenerConfiguracionesObjetivoIndividual()
    {
        $respuesta = new stdClass();
        $id = $this->getParametro('id');
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta = ObjetivoNegocio::create()->obtenerConfiguracionesObjetivoIndividual($id);
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodoActivo();
        $respuesta->estado = ObjetivoNegocio::create()->obtenerObjetivosXEstado();
        $respuesta->colaboradores = Participante::create()->obtenerColaboradoresXsubordinado($usuario_id);
        return $respuesta;
    }

    public function seguimientoObjetivoIndividual()
    {
        $respuesta = new stdClass();

        $id = $this->getParametro('id');
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        $respuesta->estado = ObjetivoNegocio::create()->obtenerObjetivosXEstado();
        $respuesta->colaboradores = Participante::create()->obtenerColaboradoresXsubordinado($usuario_id);
        $respuesta->objetivo = ObjetivoNegocio::create()->obtenerObjetivoIndividualXId($id);
        return $respuesta;
    }

    public function obtenerConfiguracionesObjetivoArea()
    {
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->obtenerConfiguracionesObjetivoArea($id);
        return $respuesta;
    }

    public function guardar()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        $empresaId = $this->getParametro('empresaId');
        $colaborador = $this->getParametro('propietarioId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $exito = $this->getParametro('exito');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $logro = $this->getParametro('logro');
        $respuesta = ObjetivoNegocio::create()->guardar($id, $usuarioId, $colaborador, $estadoId, $objetivo, $accion, $comentario, $periodoId, $exito, $peso, $meta, $logro);
        return $respuesta;
    }

    public function editarObjetivos()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        //        $empresaId = $this->getParametro('empresaId');
        $colaborador = $this->getParametro('propietarioId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $exito = $this->getParametro('exito');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $logro = $this->getParametro('logro');
        $respuesta = ObjetivoNegocio::create()->guardar($id, $usuarioId, $colaborador, $estadoId, $objetivo, $accion, $comentario, $periodoId, $exito, $peso, $meta, $logro);
        return $respuesta;
    }

    public function obtenerObjetivoAnioXPropietario()
    {
        $propietario = $this->getParametro('propietario');
        $respuesta = ObjetivoNegocio::create()->obtenerObjetivoAnioXPropietario($propietario);
        return $respuesta;
    }

    public function guardarObjetivoIndividual()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        $colaborador = $this->getParametro('colaboradorId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $logro = $this->getParametro('logro');
        $respuesta = ObjetivoNegocio::create()->guardarObjetivoIndividual($id, $usuarioId, $colaborador, $estadoId, $objetivo, $accion, $comentario, $periodoId, $logro, $peso, $meta, null);
        return $respuesta;
    }

    public function guardarContinuarObjetivoIndividual()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        $colaborador = $this->getParametro('colaboradorId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $logro = $this->getParametro('logro');
        $exito = $this->getParametro('exito');
        $respuesta = ObjetivoNegocio::create()->guardarObjetivoIndividual($id, $usuarioId, $colaborador, $estadoId, $objetivo, $accion, $comentario, $periodoId, $logro, $peso, $meta, $exito);
        return $respuesta;
    }



    public function guardarSeguimientoObjetivoIndividual()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        $colaborador = $this->getParametro('colaboradorId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $logro = $this->getParametro('logro');
        $exito = $this->getParametro('exito');
        $respuesta = ObjetivoNegocio::create()->guardarObjetivoIndividual($id, $usuarioId, $colaborador, $estadoId, $objetivo, $accion, $comentario, $periodoId, $logro, $peso, $meta, $exito);
        return $respuesta;
    }

    public function guardarObjetivoArea()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        $areaId = $this->getParametro('areaId');
        $propietarioId = $this->getParametro('propietarioId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $exito = $this->getParametro('exito');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $objetivoAnioId = $this->getParametro('objetivoAnioId');
        $logro = $this->getParametro('logro');
        $respuesta = ObjetivoNegocio::create()->guardarObjetivoArea($id, $usuarioId, $areaId, $periodoId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $exito, $peso, $meta, $logro, $objetivoAnioId);

        return $respuesta;
    }

    public function editarObjetivosArea()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $usuarioId = $this->getUsuarioId();
        $areaId = $this->getParametro('areaId');
        $propietarioId = $this->getParametro('propietarioId');
        $estadoId = $this->getParametro('estadoId');
        $objetivo = $this->getParametro('objetivo');
        $accion = $this->getParametro('accion');
        $comentario = $this->getParametro('comentario');
        $periodoId = $this->getParametro('periodoId');
        $exito = $this->getParametro('exito');
        $peso = $this->getParametro('peso');
        $meta = $this->getParametro('meta');
        $objetivoAnioId = $this->getParametro('objetivoAnioId');
        $logro = $this->getParametro('logro');
        $respuesta = ObjetivoNegocio::create()->guardarObjetivoArea($id, $usuarioId, $areaId, $periodoId, $propietarioId, $estadoId, $objetivo, $accion, $comentario, $exito, $peso, $meta, $logro, $objetivoAnioId);

        return $respuesta;
    }

    public function eliminarObjetivo()
    {
        $id = $this->getParametro('id');
        $tipo = $this->getParametro('tipo');
        $respuesta = ObjetivoNegocio::create()->eliminarObjetivo($id, $tipo);
        return $respuesta;
    }

    public function eliminarObjetivoIndividual()
    {
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->eliminarObjetivoIndividual($id);
        return $respuesta;
    }

    public function visualizarObjetivo()
    {
        $respuesta = new stdClass();

        $id = $this->getParametro('id');
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        $respuesta->estado = ObjetivoNegocio::create()->obtenerObjetivosXEstado();
        $respuesta->colaboradores = Participante::create()->obtenerColaboradoresXsubordinado($usuario_id);
        $respuesta->objetivo = ObjetivoNegocio::create()->obtenerObjetivoIndividualXIdXestado($id);
        return $respuesta;
    }

    public function agregarPesoAcumulado()
    {
        $colaboradorId = $this->getParametro('colaboradorId');
        $periodo = $this->getParametro('periodo');
        $respuesta = ObjetivoNegocio::create()->agregarPesoAcumulado($colaboradorId, $periodo);
        return $respuesta;
    }

    public function agregarPesoAcumuladoPorAnio()
    {
        $colaboradorId = $this->getParametro('colaboradorId');
        $periodo = $this->getParametro('periodo');
        $respuesta = ObjetivoNegocio::create()->agregarPesoAcumuladoPorAnio($colaboradorId, $periodo);
        return $respuesta;
    }

    public function agregarPesoAcumuladoPorArea()
    {
        $colaboradorId = $this->getParametro('colaboradorId');
        $periodo = $this->getParametro('periodo');
        $respuesta = ObjetivoNegocio::create()->agregarPesoAcumuladoPorArea($colaboradorId, $periodo);
        return $respuesta;
    }


    public function obtenerConfiguracionesInicialesEvaluacionObjetivoDetalle()
    {
        $respuesta = new stdClass();
        $usuarioId = $this->getUsuarioId();
        $personaId = Objetivo::create()->obtenerIdPersonaXUsuarioId((int)$usuarioId);

        $idEvaluacionObjetivo = $this->getParametro('idEvaluacionObjetivo');
        $respuesta->estados = Objetivo::create()->obtenerEstadosEvaluacionObjetivoDetalle();

        $respuesta->evaluacionOjetivo = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoCabecera($idEvaluacionObjetivo);
        $respuesta->dataUsuario = Objetivo::create()->obtenerXIdPersonaInformacionCargo((int)$personaId[0]['persona_id']);

        $respuesta->evaluacion_objetivo_detalles = ObjetivoNegocio::create()->obtenerEvaluacionObjetivoDetalle($idEvaluacionObjetivo);
        $respuesta->estadosLog = Objetivo::create()->obtenerEstadosLogXIdEvaluacionObjetivo($idEvaluacionObjetivo);





        return $respuesta;
    }

    public function guardarEvaluacionObjetivoIndividual()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();
        // id del detalle del objetivo
        $id_evaluacion_objetivo_detalle = $this->getParametro('id_evaluacion_objetivo_detalle');
        // id de la cabecera
        $id = $this->getParametro('id');

        $txtObjetivo = $this->getParametro('txtObjetivo');
        $txtPeso = $this->getParametro('txtPeso');
        $txtIndicador = $this->getParametro('txtIndicador');
        $txtIndicadorFormula = $this->getParametro('txtIndicadorFormula');
        $txtMeta = $this->getParametro('txtMeta');
        $txtFechaVencimiento2 = $this->getParametro('txtFechaVencimiento');
        $cbo_progreso = $this->getParametro('cbo_progreso');
        $orden = $this->getParametro('orden');
        $txtMetaLograda = $this->getParametro('txtMetaLograda');
        $txtPuntaje = $this->getParametro('txtPuntaje');
        $txtComentarioRevision = $this->getParametro('txtComentarioRevision');



        if ($txtFechaVencimiento2 !== null) {
            $fecha = DateTime::createFromFormat('d/m/Y', $txtFechaVencimiento2);
            if ($fecha !== false) {
                $txtFechaVencimiento = $fecha->format('Y-m-d');
            } else {
                throw new WarningException('Error en el formato de la fecha.');
            }
        } else {
            throw new WarningException('La fecha original es nula');
        }

        $respuesta = ObjetivoNegocio::create()->guardarEvaluacionObjetivoIndividualDetalle($id, $txtObjetivo, $txtPeso, $txtIndicador, $txtIndicadorFormula, $txtMeta, $txtFechaVencimiento, $usuarioId, $cbo_progreso, $id_evaluacion_objetivo_detalle, $orden, $txtPuntaje, $txtMetaLograda, $txtComentarioRevision);

        // Guardar el estado en la tabla secundaria
        if ($respuesta[0]["vout_exito"] == 1 ) {
            $idEvaluacionObjetivo = $respuesta[0]['objetivo_detalle_id'];
            $estadoEvaluacionObjetivo = 1;
            $estadoRespuesta = ObjetivoNegocio::create()->guardarEvaluacionObjetivoDetalleEstado($idEvaluacionObjetivo, $estadoEvaluacionObjetivo, $usuarioId);

            if (!$estadoRespuesta) {
                // Manejar el error si no se pudo guardar el estado
                throw new WarningException('Error al agregar el estado de su detalle.');
            }
        }else{
            return $respuesta;
        }

        return $estadoRespuesta;
    }


    public function guardarEvaluacionObjetivo()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $id = $this->getParametro('id');

        $periodoId = $this->getParametro('periodoId');
        $usua = UsuarioNegocio::create()->obtenerUsuarioXid($usuarioId);
        $cargoId = $usua[0]['cargo_id'];
        $cargoDesc = $usua[0]['excel_cargo'];
        $nombreUsuario = $usua[0]['nombres'];


        // enviar periodo y usuario 

        $response = Objetivo::create()->obtenerXUsuarioIdPeriodoId_evaluacionAsignada($periodoId, $usuarioId);
        $bandera = $response[0]['bandera_evaluacion_asignada'];

        if ($bandera == 0) {
            // throw new WarningException('Aún no tiene una evaluación asignada a este periodo');
            throw new WarningException('Usted no se encuentra en el registro de participantes para este periodo');
        }


        $respuesta = ObjetivoNegocio::create()->guardarEvaluacionObjetivo($id, $usuarioId, $cargoId, $periodoId, $nombreUsuario, $cargoDesc);

        if ($respuesta[0]['vout_exito'] == 0) {
            // throw new WarningException('Aún no tiene una evaluación asignada a este periodo');
            throw new WarningException($respuesta[0]['vout_exito']);
        }    



        // Guardar el estado en la tabla secundaria
        if ($respuesta) {
            $idEvaluacionObjetivoDetalle = $respuesta[0]['evaluacion_id'];
            $estadoEvaluacionObjetivoDetalle = 1;
            $estadoRespuesta = ObjetivoNegocio::create()->guardarEvaluacionObjetivoEstado($idEvaluacionObjetivoDetalle, $estadoEvaluacionObjetivoDetalle, $usuarioId);

            if (!$estadoRespuesta) {
                // Manejar el error si no se pudo guardar el estado
                throw new WarningException('Error al agregar el estado de su evaluacion.');
            }
        }
        return $respuesta;
    }

    public function obtenerEvaluacionIndividualObjetivoXCriterios()
    {



        $periodo = $this->getParametro('periodo');
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta = new stdClass();

        $personaId = Objetivo::create()->obtenerIdPersonaXUsuarioId((int)$usuario_id);
        $empresaId = Empresa::create()->obtenerEmpresaXUsuario((int)$usuario_id);
        $empresa_id = $empresaId[0]['empresa_id'];
        $respuesta->dataUsuario = Objetivo::create()->obtenerXIdPersonaInformacionCargo((int)$personaId[0]['persona_id']);



        $respuesta->evaluacion_objetivo = ObjetivoNegocio::create()->obtenerEvaluacionObjetivosXCriterios($periodo, $usuario_id);

        return $respuesta;
    }

    public function obtenerAprobacionesEvaluacionObjetivosXCriterios()
    {

        $periodo = $this->getParametro('periodo');
        $area = $this->getParametro('area');
        $colaboradorIdPersona = $this->getParametro('colaborador');
        $colaboradorbusqueda = Objetivo::create()->obtenerUsuarioIdXIdPersona((int)$colaboradorIdPersona);
        $usuario = $this->params;
        $usuario_id = $usuario['usuario_id'];
        $respuesta = new stdClass();

        $personaId = Objetivo::create()->obtenerIdPersonaXUsuarioId((int)$usuario_id);
        $empresaId = Empresa::create()->obtenerEmpresaXUsuario((int)$usuario_id);
        $empresa_id = $empresaId[0]['empresa_id'];



        // usuario loegado permisos si es rrhh
        $respuesta->dataUsuario = Objetivo::create()->obtenerXIdPersonaInformacionCargo((int)$personaId[0]['persona_id']);


        if (empty($colaboradorbusqueda) || $colaboradorbusqueda == null) {
            // $colaboradoresACargo = Objetivo::create()->obtenerColaboradoresACargo((int)$personaId[0]['persona_id'], $empresa_id);
            $colaboradoresACargo = Participante::create()->obtenerColaboradoresXsubordinado($usuario_id);
            // se almacenaran los ids de los colaboradores!
            $usuarioIds = [];
            foreach ($colaboradoresACargo as $colaborador) {
                // Extraer el usuario_id_colaborador y añadirlo al array $usuarioIds
                if (isset($colaborador['usuario_id_colaborador'])) {
                    $usuarioIds[] = $colaborador['usuario_id_colaborador'];
                }
            }
        } else {
            $usuarioIds = is_array($colaboradorbusqueda) ? [$colaboradorbusqueda[0]['usuario_id_colaborador']] : [$colaboradorbusqueda[0]['usuario_id_colaborador']];
        }


        if ($respuesta->dataUsuario[0]["bandera_RRHH"] != 1) {
            // $usuarioIdsCadena = Util::convertirArrayXCadena($usuarioIds);
            $usuarioIdsCadena = count($usuarioIds) > 1 ? Util::convertirArrayXCadena($usuarioIds) : $usuarioIds[0];
            // $usuarioIdsCadena = count($usuarioIds) > 1 ? Util::convertirArrayXCadena($usuarioIds) : $usuarioIds[0];

            $evaluacion_objetivo_colaboradores = ObjetivoNegocio::create()->obtenerEvaluacionObjetivosXCriteriosEstado2($periodo, $usuarioIdsCadena);
            $evaluacion_objetivo_colaboradores = is_array($evaluacion_objetivo_colaboradores) ? $evaluacion_objetivo_colaboradores : [];
            $respuesta->evaluacion_objetivo = $evaluacion_objetivo_colaboradores;
        } else {
            // trae a todos los colaborados apartir de rechazo 
            if(count($usuarioIds) > 1 ){
                $usuarioIds= NULL;
            }else{
                $usuarioIds= $usuarioIds[0];
            }

            $evaluacion_objetivo_colaboradores_RRHH = ObjetivoNegocio::create()->obtenerEvaluacionObjetivosXCriteriosEstado5($periodo, $area, $usuarioIds);
            $evaluacion_objetivo_colaboradores_RRHH = is_array($evaluacion_objetivo_colaboradores_RRHH) ? $evaluacion_objetivo_colaboradores_RRHH : [];
            $respuesta->evaluacion_objetivo = $evaluacion_objetivo_colaboradores_RRHH;
        }



        return $respuesta;
    }

    public function obtenerDetalleEvaluacionDetalleXid()
    {
        $respuesta = new stdClass();

        $idEvaluacionObjetivoDetalle = $this->getParametro('idEvaluacionObjetivoDetalle');
        $respuesta->periodo = ObjetivoNegocio::create()->obtenerPeriodos();
        $respuesta->evaluacion_detalle_edit = ObjetivoNegocio::create()->obtenerDetalleEvaluacionDetalleXid($idEvaluacionObjetivoDetalle);
        return $respuesta;
    }
    public function eliminarEvaluacionObjetivoIndividual()
    {
        $this->setTransaction();
        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->eliminarEvaluacionObjetivoIndividual($id);
        return $respuesta;
    }

    public function actualizarOrdenObjetivoDetalle()
    {
        $this->setTransaction();



        $id = $this->getParametro('id');
        $orden = $this->getParametro('orden');

        $respuesta = ObjetivoNegocio::create()->actualizarOrdenObjetivoDetalle($id, $orden);
        return $respuesta;
    }
    public function eliminarEvaluacionObjetivoIndividualDetalle()
    {

        $this->setTransaction();

        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->eliminarEvaluacionObjetivoIndividualDetalle($id);
        return $respuesta;
    }

    public function enviarNotificacionEmailAJefe()
    {
        $this->setTransaction();

        $dataObjCabecera = $this->getParametro('dataObjCabecera');
        $respuesta = ObjetivoNegocio::create()->notificarAJefe($dataObjCabecera);
        return $respuesta;
    }

    public function actualizarEstado2EvaluacionObjetivo()
    {

        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $id = $this->getParametro('id');
        $respuesta = ObjetivoNegocio::create()->actualizarEstado2EvaluacionObjetivo($id, $usuarioId);
        return $respuesta;
    }
    public function enviarNotificacionEmailRechazoAColaborador()
    {
        $this->setTransaction();
        $IdObjCabecera = $this->getParametro('IdObjCabecera');

        $dataObjCabecera = $this->getParametro('dataObjCabecera');
        $motivo = $this->getParametro('motivo');
        $usuarioIdModificador = $this->getUsuarioId();


        $respuesta = ObjetivoNegocio::create()->notificarEmailRechazoAColaborador($dataObjCabecera, $motivo, $usuarioIdModificador);
        if ($respuesta[0]["vout_exito"] == 1) {
            $response = ObjetivoNegocio::create()->actualizarEstado3EvaluacionObjetivo($IdObjCabecera, $usuarioIdModificador, $motivo);
        } else {
            throw new WarningException('No se realiza la desaprobacion correctamente');
        }
        return $response;
    }



    public function enviarCorreoAprobacionARRHH()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $IdObjCabecera = $this->getParametro('IdObjCabecera');

        $dataObjCabecera = $this->getParametro('dataObjCabecera');

        $respuesta = ObjetivoNegocio::create()->notificarEmailAprobaciionARRHH($dataObjCabecera);
        if ($respuesta[0]["vout_exito"] == 1) {
            $response = ObjetivoNegocio::create()->actualizarEstado5EvaluacionObjetivo($IdObjCabecera, $usuarioId);
        } else {
            throw new WarningException('No se realiza la desaprobacion correctamente');
        }
        return $response;
    }


    public function enviarNotificacionEmailRechazoAColaboradorPorRRHH()
    {
        $this->setTransaction();
        $IdObjCabecera = $this->getParametro('IdObjCabecera');
        $usuarioId = $this->getUsuarioId();
        $dataObjCabecera = $this->getParametro('dataObjCabecera');
        $motivo = $this->getParametro('motivo');

        $respuesta = ObjetivoNegocio::create()->notificarEmailRechazoAColaboradorporRRHH($dataObjCabecera, $motivo, $usuarioId);
        if ($respuesta[0]["vout_exito"] == 1) {
            $response = ObjetivoNegocio::create()->actualizarEstado3EvaluacionObjetivo($IdObjCabecera, $usuarioId, $motivo);
        } else {
            throw new WarningException('No se realiza la desaprobacion correctamente');
        }
        return $response;
    }



    public function enviarCorreoAprobacionAColaboradorPorRRHH()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $IdObjCabecera = $this->getParametro('IdObjCabecera');

        $dataObjCabecera = $this->getParametro('dataObjCabecera');

        $respuesta = ObjetivoNegocio::create()->notificarEmailAprobacionAColaboradorPorRRHH($dataObjCabecera);
        if ($respuesta[0]["vout_exito"] == 1) {
            $response = ObjetivoNegocio::create()->actualizarEstado6EvaluacionObjetivo($IdObjCabecera, $usuarioId);
            if ($respuesta[0]["vout_exito"] == 1) {
                $response = ObjetivoNegocio::create()->actualizarEstado2EvaluacionObjetivo_detalle($IdObjCabecera);
            } else {
                throw new WarningException('No se realiza la aprobación correctamente');
            }
        } else {
            throw new WarningException('No se envio el correo de aprobación ');
        }
        return $response;
    }


    public function actualizarEstadoObjetivoDetalle()
    {
        $this->setTransaction();

        $idDetalle = $this->getParametro('idDetalle');
        $posicionTablero = $this->getParametro('posicionTablero');
        $response = ObjetivoNegocio::create()->actualizarEstadoEvaluacionObjetivoDetalle($idDetalle, $posicionTablero);

        return $response;
    }

    public function guardarEvidencia()
    {
        $this->setTransaction();

        $usuarioId = $this->getUsuarioId();

        $fileData = $this->getParametro('fileData');
        $comentario = $this->getParametro('comentario');
        $idEvaluacionObjetivoDetalle = $this->getParametro('idEvaluacionObjetivoDetalle');
        $isChecked = $this->getParametro('isChecked');


        $respuesta = Objetivo::create()->guardarComentario($idEvaluacionObjetivoDetalle, $comentario, $isChecked, $usuarioId);

        if ($respuesta[0]["vout_exito"] == 1) {
            if ($fileData != null) {
                $idComentario = $respuesta[0]['id_comentario'];
                $response = ObjetivoNegocio::create()->guardarEvidencia($fileData, $idComentario, $usuarioId);
                if ($response[0]["vout_exito"] == 1) {
                } else {
                    throw new WarningException('No se cargo correctamente sus evidencias');
                }
            }
        } else {
            throw new WarningException('No se guardo correctamente el comentario de sus evidencias ');
        }
        $response[0]['dataComentariosActualizados'] = ObjetivoNegocio::create()->obtenerComentariosEvidencias($idEvaluacionObjetivoDetalle);

        return $response;
    }

    public function eliminarEvidencia()
    {
        $this->setTransaction();
        $idEvaluacionObjetivoDetalle = $this->getParametro('idEvaluacionObjetivoDetalle');

        $id = $this->getParametro('id');
        $response = ObjetivoNegocio::create()->eliminarEvidenciaXId($id);
        $response[0]['dataComentariosActualizados'] = ObjetivoNegocio::create()->obtenerComentariosEvidencias($idEvaluacionObjetivoDetalle);

        return $response;
    }



    public function enviarCorreoEvaluacionColaboradorARRHH()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $IdObjCabecera = $this->getParametro('IdObjCabecera');

        $dataObjCabecera = $this->getParametro('dataObjCabecera');

        $respuesta = ObjetivoNegocio::create()->notificarEmailColaboradorARRHH($dataObjCabecera);

        if ($respuesta[0]["vout_exito"] == 1) {
            $response = ObjetivoNegocio::create()->actualizarEstado7EvaluacionObjetivo($IdObjCabecera, $usuarioId);
        } else {
            throw new WarningException('No se envio correctamente el correo a talento humano ');
        }
        return $response;
    }

    public function enviarCorreoEvaluacionFinalizadaAColaboradorPorRRHH()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $IdObjCabecera = $this->getParametro('IdObjCabecera');

        $dataObjCabecera = $this->getParametro('dataObjCabecera');

        $respuesta = ObjetivoNegocio::create()->notificarEmailEvaluacionFinalizadaPorRRHHAColaborador($dataObjCabecera);

        if ($respuesta[0]["vout_exito"] == 1) {
            $response = ObjetivoNegocio::create()->actualizarEstado8EvaluacionObjetivo($IdObjCabecera, $usuarioId);
        } else {
            throw new WarningException('No se envio correctamente el correo al colaborador ');
        }
        return $response;
    }

    public function exportarExcelObjetivosPlanificados()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $id = $this->getParametro('id');

        return ObjetivoNegocio::create()->exportarExcelObjetivosPlanificados($id);
    }

    public function exportarExcelObjetivosRevisionAnual()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $id = $this->getParametro('id');

        return ObjetivoNegocio::create()->exportarExcelObjetivosRevisionAnual($id);
    }

    public function exportarPDFRevisionAnual()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $id = $this->getParametro('id');

        return ObjetivoNegocio::create()->exportarPDFObjetivoRevisionAnual($id);
    }

    public function exportarPDFPlanificado()
    {
        $this->setTransaction();
        $usuarioId = $this->getUsuarioId();

        $id = $this->getParametro('id');

        return ObjetivoNegocio::create()->exportarPDFPlanificado($id);
    }

    public function eliminarPDF()
    {
        /** @var string */
        $pdf = $this->getParametro("pdf");
        $url = __DIR__ . '/../../vistas/com/Objetivos/documentosPDF/'.$pdf;

        // Verificar si el archivo existe
        if (file_exists($url)) {
            // Intentar eliminar el archivo
            if (unlink($url)) {
                
            } else {
                throw new WarningException('No se eliminó correctamente el archivo ');
            }
        } 

        return 1;
    }
}
