<?php

require_once __DIR__ . '/../../modelo/9box/Pdi.php';
require_once __DIR__ . '/../../modelo/9box/Feedback.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/9box/Competencia.php';
require_once __DIR__ . '/../../modelo/9box/EvaluacionFuncion.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';
require_once __DIR__ . '/../../util/PlantillaCorreoUtil.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/NineBoxNegocio.php';
require_once __DIR__ . '/EvaluacionFuncionNegocio.php';

/**
 * Plan de desarrollo individual (PDI 70-20-10).
 *
 * Elegibilidad (Configuración PDI, por periodo): CUADRANTE = resultado del 9Box en los cuadrantes marcados;
 * FUNCION = nivel de la evaluacion de funciones finalizada en los niveles marcados de la escala. El nivel de una
 * evaluacion es el mas alto de la escala cuyo porcentaje no supera el porcentaje obtenido.
 * Alcance: los perfiles de PDI_PERFILES_ADMINISTRACION (Talento Humano) ven y revisan todos los planes; el lider
 * directo, los de su equipo; el colaborador, el suyo.
 * Flujo (parametro PDI_FLUJO):
 *   JEFE (por defecto, acta del 03/11/2026): el lider arma el plan (BORRADOR) y lo envia a Talento Humano
 *     (EN_REVISION_TH), que lo aprueba (VIGENTE: el colaborador lo inicia) o lo rechaza (OBSERVADO, "Rechazado": vuelve
 *     al lider para corregirlo). El colaborador no lo registra ni lo aprueba, y lo ve desde que Talento Humano lo aprueba.
 *   CONSENSUADO (el anterior): lider y colaborador arman el plan (BORRADOR) y lo registran (PENDIENTE_APROBACION); ambos
 *     lo aprueban y pasa a Talento Humano (EN_REVISION_TH), que lo aprueba (VIGENTE) o lo rechaza (vuelve a editarse).
 * En VIGENTE se registran seguimientos con el avance de cada actividad y sus evidencias; Talento Humano lo cierra
 * (CERRADO). Seguimiento pendiente: pasaron mas de los dias configurados en el periodo desde el ultimo seguimiento
 * (o desde la aprobacion de Talento Humano).
 * Secuencia: con la regla PDI_FEEDBACK del periodo activa (y el feedback habilitado), el plan de un colaborador elegible se
 * registra cuando su feedback ya fue enviado.
 * Avisos por correo, con las acciones, responsables y plazos. Flujo JEFE: cuando el lider envia el plan, a Talento Humano
 * para que lo revise (PDI_CORREOS_TALENTO_HUMANO o los perfiles de PDI_PERFILES_ADMINISTRACION, en un solo correo); cuando
 * Talento Humano lo aprueba, al colaborador para que lo inicie, con copia al lider; cuando lo rechaza, al lider con la
 * observacion. Flujo CONSENSUADO: cuando el lider o el colaborador registra o aprueba el plan, al otro si le falta
 * aprobarlo; con las dos aprobaciones, a Talento Humano; cuando Talento Humano lo aprueba, al jefe con copia al
 * colaborador. En ambos: cuando un seguimiento deja todas las acciones completadas, a Talento Humano para que lo cierre;
 * cuando lo cierra, al jefe con copia al colaborador.
 * El resultado del aviso queda en el historial del plan.
 * Perdida de clasificacion: colaborador con plan aprobado (vigente o cerrado) en el periodo anterior cuyo resultado en
 * el periodo actual ya no esta entre los elegibles; se lista con su alerta aunque no tenga plan en el periodo.
 * Historial: cada accion sobre el plan (creacion, guardado, registro, aprobaciones, revision, reapertura, seguimientos,
 * evidencias y cierre) queda en pdi_historial con quien, cuando y el estado antes y despues.
 */
class PdiNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    /**
     * Opcion del menu "PDI 70-20-10" (opcion.url): solo se muestra a quien realiza el PDI (puedeMostrarMenu). El menu
     * guarda la respuesta en la sesion por MENU_VIGENCIA_SEGUNDOS (calcularla toma ~0,3 s: el resultado del periodo).
     */
    const OPCION_MENU = 'Pdi/pdi.php';
    const MENU_VIGENCIA_SEGUNDOS = 600;
    const CRITERIOS = ['CUADRANTE', 'FUNCION'];
    const ESTADOS_PLAN = ['SIN_PLAN', 'BORRADOR', 'PENDIENTE_APROBACION', 'EN_REVISION_TH', 'OBSERVADO', 'VIGENTE', 'CERRADO'];
    const ESTADOS_EDITABLES = ['BORRADOR', 'OBSERVADO'];
    // Flujo JEFE: el lider tambien edita y envia un plan registrado con el flujo anterior (PENDIENTE_APROBACION)
    const ESTADOS_EDITABLES_JEFE = ['BORRADOR', 'OBSERVADO', 'PENDIENTE_APROBACION'];
    const ESTADOS_PLAN_APROBADO = ['VIGENTE', 'CERRADO'];
    const FLUJO_JEFE = 'JEFE';
    const FLUJO_CONSENSUADO = 'CONSENSUADO';
    const ESTADOS_FEEDBACK_ENVIADO = ['ENVIADO', 'VISTO', 'CONFIRMADO'];
    const REGLA_FEEDBACK = 'PDI_FEEDBACK';
    const ESTADOS_ACTIVIDAD = ['PLANIFICADO', 'SIN_INICIAR', 'EN_PROGRESO', 'COMPLETADO'];
    const ESTADOS_PERIODO_ACTIVO = [1, 4];
    const LARGOS = ['competencia' => 150, 'lineamiento' => 500, 'actividad' => 500, 'indicador' => 300];
    const LARGO_COMENTARIO = 1000;
    const LARGO_DESCRIPCION_DIMENSION = 600;
    const DIAS_SEGUIMIENTO_DEFECTO = 90;
    const DIAS_SEGUIMIENTO_MAXIMO = 365;
    const LARGO_DETALLE_HISTORIAL = 1000;
    const ACCIONES_HISTORIAL = [
        'CREADO' => 'Plan creado', 'GUARDADO' => 'Plan guardado', 'REGISTRADO' => 'Plan registrado para aprobación',
        'ENVIADO_TH' => 'Plan enviado a Talento Humano',
        'APROBADO_COLABORADOR' => 'Aprobado por el colaborador', 'APROBADO_LIDER' => 'Aprobado por el líder',
        'REABIERTO' => 'Plan reabierto', 'APROBADO_TH' => 'Aprobado por Talento Humano', 'OBSERVADO_TH' => 'Rechazado por Talento Humano',
        'SEGUIMIENTO' => 'Seguimiento registrado', 'EVIDENCIA' => 'Evidencias cargadas', 'EVIDENCIA_ELIMINADA' => 'Evidencia eliminada',
        'CERRADO' => 'Plan cerrado',
    ];
    const CARPETA_ARCHIVOS = '/../../util/archivos/pdi/';
    const EXTENSIONES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'txt', 'zip'];

    /** Flujo del PDI (PDI_FLUJO), leido una vez. */
    private $flujo = null;

    /**
     * @return PdiNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /* PDI 70-20-10 -------------------------------------------------------------------------------- */

    /** Periodos, configuracion, colaboradores elegibles a cargo del usuario e indicadores. */
    public function obtenerPanel($usuarioId, $periodoId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodos = $this->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);
        if ($periodo === null) {
            return ['administracion' => $contexto['administracion'], 'flujo' => $this->flujo(), 'periodos' => [], 'periodoId' => null, 'colaboradores' => []];
        }
        $configuracion = $this->configuracionPeriodo($periodo['id']);
        $colaboradores = $this->colaboradores($contexto, $periodo['id'], $configuracion, true);
        return [
            'administracion' => $contexto['administracion'],
            'personaId' => $contexto['personaId'],
            'flujo' => $this->flujo(),
            'periodos' => $periodos,
            'periodoId' => (int) $periodo['id'],
            'configuracion' => $configuracion,
            'dimensiones' => (array) Pdi::create()->listarDimensiones($periodo['id']),
            'competencias' => (array) Competencia::create()->listarParaPdi($periodo['id']),
            'colaboradores' => $colaboradores,
            'resumen' => $this->resumir($colaboradores),
        ];
    }

    /** Plan con actividades, seguimientos, evidencias, historial, documentos, recordatorios y lo que el usuario puede hacer. */
    public function obtenerDetalle($usuarioId, $pdiId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        $periodoId = (int) $pdi['periodo_id'];
        $actividades = (array) Pdi::create()->listarActividades($pdi['id']);
        $seguimientos = (array) Pdi::create()->listarSeguimientos($pdi['id']);
        $evidencias = (array) Pdi::create()->listarEvidencias($pdi['id']);
        $configuracion = $this->configuracionPeriodo($periodoId);
        $rol = $this->rol($contexto, $pdi);
        $plazo = $this->plazoSeguimiento($pdi, $seguimientos, $configuracion['diasSeguimiento']);

        return [
            'pdi' => $pdi,
            'rol' => $rol,
            'flujo' => $this->flujo(),
            'permisos' => $this->permisos($rol, $pdi),
            'resultado' => $this->resultadoTexto($configuracion, $pdi['usuario_id'], $periodoId),
            'dimensiones' => (array) Pdi::create()->listarDimensiones($periodoId),
            'actividades' => $actividades,
            'avance' => $this->avance($actividades),
            'seguimientos' => $this->seguimientosConDetalle($pdi['id'], $seguimientos, $evidencias),
            'evidenciasSueltas' => $this->evidenciasSueltas($evidencias),
            'plazoSeguimiento' => $plazo,
            'diasSeguimiento' => $configuracion['diasSeguimiento'],
            // Seguimiento: una actividad completada no se modifica; con el parametro, el avance tampoco baja
            'avanceSoloAumenta' => $this->avanceSoloAumenta(),
            'historial' => $this->historial($pdi['id']),
            'evidencias' => $evidencias,
            'documentos' => (array) Pdi::create()->listarDocumentos($periodoId),
            'recordatorios' => $this->recordatorios($pdi, $actividades, $evidencias, $plazo, $configuracion['diasSeguimiento']),
        ];
    }

    /** Crea el plan (o devuelve el existente) de un colaborador elegible a cargo del usuario, o el propio. */
    public function iniciar($usuarioId, $periodoId, $personaId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodo = $this->buscarPeriodo($periodoId);
        $configuracion = $this->configuracionPeriodo($periodo['id']);
        if (!$configuracion['habilitado']) {
            throw new WarningException('El PDI no está habilitado en el período ' . $periodo['periodo'] . '. Actívelo en Configuración PDI.');
        }
        if (!in_array((int) $periodo['estado'], self::ESTADOS_PERIODO_ACTIVO, true)) {
            throw new WarningException('Solo se registran PDI en el período abierto o en uno programado.');
        }
        $colaborador = null;
        foreach ($this->colaboradores($contexto, $periodo['id'], $configuracion, true) as $c) {
            if ((int) $c['persona_id'] === (int) $personaId) {
                $colaborador = $c;
            }
        }
        if ($colaborador === null) {
            throw new WarningException('El colaborador no está en el registro de participantes del período o no está a su cargo.');
        }
        if (!empty($colaborador['pdi_id'])) {
            return $this->obtenerDetalle($usuarioId, $colaborador['pdi_id']);
        }
        if ($this->flujoJefe() && $colaborador['rol'] !== 'LIDER') {
            throw new WarningException($colaborador['rol'] === 'COLABORADOR'
                ? 'Su PDI lo registra su líder directo. Podrá verlo e iniciarlo cuando Talento Humano lo apruebe.'
                : 'El PDI lo registra el líder directo del colaborador; Talento Humano lo revisa.');
        }
        if (!$colaborador['elegible']) {
            throw new WarningException($colaborador['nombres'] . ' no es elegible para PDI en este período (' . $configuracion['texto'] . ').');
        }
        if ($colaborador['requiere_feedback']) {
            throw new WarningException('El PDI de ' . $colaborador['nombres'] . ' se registra después de enviar su feedback del período (Feedback > Proceso de feedback).');
        }
        if ($contexto['administracion'] && $colaborador['rol'] === 'ADMIN') {
            throw new WarningException('El PDI lo registran el líder y el colaborador; Talento Humano lo revisa.');
        }
        $respuesta = $this->validarRespuesta(Pdi::create()->crear($periodo['id'], (int) $personaId, $colaborador['lider_id'], $usuarioId));
        $this->registrarHistorial(['id' => $respuesta[0]['vout_id'], 'estado' => null], 'CREADO', null, $usuarioId);
        return $this->obtenerDetalle($usuarioId, $respuesta[0]['vout_id']);
    }

    /**
     * Guarda las actividades del plan y, si $registrar, valida pesos y datos y lo pasa a aprobacion.
     *
     * @param array $actividades [['id', 'dimension', 'competenciaId', 'competencia', 'lineamiento', 'actividad',
     *                            'indicador', 'peso', 'fecha' (dd/mm/aaaa)], ...]
     */
    public function guardar($usuarioId, $pdiId, $actividades, $registrar)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        $permisos = $this->permisos($this->rol($contexto, $pdi), $pdi);
        if (!$permisos['editar']) {
            throw new WarningException('El plan no se puede modificar en su estado actual.');
        }
        $dimensiones = [];
        foreach ((array) Pdi::create()->listarDimensiones($pdi['periodo_id']) as $d) {
            $dimensiones[(int) $d['id']] = $d;
        }
        $existentes = [];
        foreach ((array) Pdi::create()->listarActividades($pdi['id']) as $a) {
            $existentes[(int) $a['id']] = $a;
        }

        $limpias = [];
        foreach (array_values((array) $actividades) as $i => $a) {
            $limpias[] = $this->validarActividad((array) $a, $i + 1, $dimensiones, $existentes, $registrar);
        }
        if ($registrar) {
            $this->validarPesos($limpias, $dimensiones);
        }

        $ids = [];
        foreach ($limpias as $orden => $a) {
            $a['orden'] = $orden + 1;
            $respuesta = Pdi::create()->guardarActividad($a['id'], $pdi['id'], $a);
            $ids[] = (int) $respuesta[0]['vout_id'];
        }
        Pdi::create()->depurarActividades($pdi['id'], implode(',', $ids));
        $aviso = null;
        $accion = 'GUARDADO';
        if ($registrar && $this->flujoJefe()) {
            // El lider envia el plan a Talento Humano, que lo aprueba o rechaza: se le avisa para que lo revise
            $this->validarRespuesta(Pdi::create()->flujo($pdi['id'], 'ENVIAR_TH', null, $usuarioId));
            $aviso = $this->notificar($pdi['id'], 'TALENTO_HUMANO', 'ENVIADO', $usuarioId);
            $accion = 'ENVIADO_TH';
        } elseif ($registrar) {
            $this->validarRespuesta(Pdi::create()->flujo($pdi['id'], 'REGISTRAR', null, $usuarioId));
            // El plan se elabora entre el lider y el colaborador: se avisa al otro para que lo revise y apruebe
            $aviso = $this->notificar($pdi['id'], $this->contraparte($this->rol($contexto, $pdi)), 'REGISTRADO', $usuarioId);
            $accion = 'REGISTRADO';
        }
        $this->registrarHistorial($pdi, $accion, count($ids) . ' actividad(es)'
            . ($aviso === null ? '' : ' · ' . $aviso['texto']), $usuarioId);
        return $this->conAviso($this->obtenerDetalle($usuarioId, $pdi['id']), $aviso);
    }

    /** Aprueba el plan como colaborador o como lider, segun quien sea el usuario. */
    public function aprobar($usuarioId, $pdiId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        $rol = $this->rol($contexto, $pdi);
        if (!$this->permisos($rol, $pdi)['aprobar']) {
            throw new WarningException('No le corresponde aprobar el plan en su estado actual.');
        }
        $this->validarRespuesta(Pdi::create()->flujo($pdi['id'], $rol === 'COLABORADOR' ? 'APROBAR_COLABORADOR' : 'APROBAR_LIDER', null, $usuarioId));
        // Si falta la aprobacion del otro, se le avisa; con ambas el plan pasa a Talento Humano y se le avisa para revisarlo
        $enRevision = Pdi::create()->obtener($pdi['id'])[0]['estado'] === 'EN_REVISION_TH';
        $aviso = $this->notificar($pdi['id'], $enRevision ? 'TALENTO_HUMANO' : $this->contraparte($rol), 'APROBADO', $usuarioId);
        $this->registrarHistorial($pdi, $rol === 'COLABORADOR' ? 'APROBADO_COLABORADOR' : 'APROBADO_LIDER', $aviso['texto'], $usuarioId);
        return $this->conAviso($this->obtenerDetalle($usuarioId, $pdi['id']), $aviso);
    }

    /** Vuelve el plan a borrador para corregirlo (antes de la aprobacion de Talento Humano). */
    public function reabrir($usuarioId, $pdiId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['reabrir']) {
            throw new WarningException('El plan no se puede reabrir en su estado actual.');
        }
        $this->validarRespuesta(Pdi::create()->flujo($pdi['id'], 'REABRIR', null, $usuarioId));
        $this->registrarHistorial($pdi, 'REABIERTO', null, $usuarioId);
        return $this->obtenerDetalle($usuarioId, $pdi['id']);
    }

    /** Talento Humano aprueba el plan (queda vigente) o lo rechaza (vuelve a editarse con la observacion). */
    public function revisar($usuarioId, $pdiId, $aprobar, $observacion)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['revisar']) {
            throw new WarningException('Solo Talento Humano revisa los planes enviados.');
        }
        $jefe = $this->flujoJefe();
        $observacion = $this->textoLargo($observacion);
        $this->validarLargo($observacion, self::LARGO_COMENTARIO, 'La observación');
        if (!$aprobar) {
            $this->validarRequerido($observacion, 'Escriba el motivo del rechazo para el líder' . ($jefe ? '.' : ' y el colaborador.'));
        }
        $this->validarRespuesta(Pdi::create()->flujo($pdi['id'], $aprobar ? 'APROBAR_TH' : 'OBSERVAR_TH', $observacion === '' ? null : $observacion, $usuarioId));
        // Flujo JEFE: aprobado, se avisa al colaborador para que lo inicie (con copia al lider); rechazado, al lider con la
        // observacion para que lo corrija. Flujo CONSENSUADO: aprobado, al jefe (lider del plan) con copia al colaborador.
        if ($jefe) {
            $aviso = $this->notificar($pdi['id'], $aprobar ? 'INICIO' : 'RECHAZADO', null, $usuarioId);
        } else {
            $aviso = $aprobar ? $this->notificar($pdi['id'], 'VIGENTE', null, $usuarioId) : null;
        }
        $this->registrarHistorial($pdi, $aprobar ? 'APROBADO_TH' : 'OBSERVADO_TH',
            implode(' · ', array_filter([$observacion, $aviso === null ? '' : $aviso['texto']])), $usuarioId);
        return $this->conAviso($this->obtenerDetalle($usuarioId, $pdi['id']), $aviso);
    }

    public function cerrar($usuarioId, $pdiId, $comentario)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['cerrar']) {
            throw new WarningException('Solo Talento Humano cierra los planes vigentes.');
        }
        $comentario = $this->textoLargo($comentario);
        $this->validarLargo($comentario, self::LARGO_COMENTARIO, 'El comentario');
        $this->validarRespuesta(Pdi::create()->flujo($pdi['id'], 'CERRAR', $comentario === '' ? null : $comentario, $usuarioId));
        // Plan cerrado por Talento Humano: se avisa al jefe (lider del plan) con copia al colaborador
        $aviso = $this->notificar($pdi['id'], 'CERRADO', null, $usuarioId);
        $this->registrarHistorial($pdi, 'CERRADO', implode(' · ', array_filter([$comentario, $aviso['texto']])), $usuarioId);
        return $this->conAviso($this->obtenerDetalle($usuarioId, $pdi['id']), $aviso);
    }

    public function eliminarBorrador($usuarioId, $pdiId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['eliminar']) {
            throw new WarningException('Solo se elimina un plan en borrador.');
        }
        foreach ((array) Pdi::create()->listarEvidencias($pdi['id']) as $e) {
            $this->borrarArchivo(Pdi::create()->obtenerEvidencia($e['id'])[0]['archivo']);
        }
        return $this->validarRespuesta(Pdi::create()->eliminar($pdi['id']));
    }

    /**
     * Registra un seguimiento del plan vigente: estado y avance de cada actividad, comentario y evidencias.
     *
     * @param array $detalles [['actividadId', 'estado', 'avance' (0-100), 'comentario'], ...]
     * @param array $archivos [['actividadId', 'name', 'base64'], ...]
     */
    public function registrarSeguimiento($usuarioId, $pdiId, $fecha, $comentario, $detalles, $archivos)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['seguimiento']) {
            throw new WarningException('El seguimiento lo registran el líder y el colaborador de un plan vigente.');
        }
        $fechaIso = $this->fechaIso($fecha, 'la fecha del seguimiento');
        $this->validarRequerido($fechaIso, 'Ingrese la fecha del seguimiento.');
        $comentario = $this->textoLargo($comentario);
        $this->validarLargo($comentario, self::LARGO_COMENTARIO, 'El comentario');
        $actividades = [];
        foreach ((array) Pdi::create()->listarActividades($pdi['id']) as $a) {
            $actividades[(int) $a['id']] = $a;
        }
        $soloAumenta = $this->avanceSoloAumenta();
        $limpios = [];
        foreach ((array) $detalles as $d) {
            $id = isset($d['actividadId']) ? (int) $d['actividadId'] : 0;
            if (!isset($actividades[$id])) {
                throw new WarningException('Las actividades del plan cambiaron. Vuelva a abrir el plan.');
            }
            $estado = isset($d['estado']) ? (string) $d['estado'] : '';
            if (!in_array($estado, self::ESTADOS_ACTIVIDAD, true)) {
                throw new WarningException('Seleccione el estado de cada actividad.');
            }
            $avance = isset($d['avance']) && is_numeric($d['avance']) ? (int) round($d['avance']) : -1;
            if ($avance < 0 || $avance > 100) {
                throw new WarningException('El avance de cada actividad debe estar entre 0 y 100.');
            }
            // Estado y avance coherentes: completada = 100%; 100% = completada; sin iniciar = 0%
            if ($estado === 'COMPLETADO' || $avance === 100) {
                $estado = 'COMPLETADO';
                $avance = 100;
            } elseif ($estado === 'SIN_INICIAR' || $estado === 'PLANIFICADO') {
                $avance = 0;
            }
            $this->validarRetroceso($actividades[$id], $estado, $avance, $soloAumenta);
            $nota = $this->textoLargo(isset($d['comentario']) ? $d['comentario'] : '');
            $this->validarLargo($nota, 500, 'El comentario de la actividad');
            $limpios[$id] = ['estado' => $estado, 'avance' => $avance, 'comentario' => $nota === '' ? null : $nota];
        }
        if (empty($limpios)) {
            throw new WarningException('Registre el avance de al menos una actividad.');
        }
        $archivos = $this->validarArchivos((array) $archivos, $actividades);

        $respuesta = Pdi::create()->crearSeguimiento($pdi['id'], $fechaIso, $comentario === '' ? null : $comentario, $usuarioId);
        $seguimientoId = (int) $respuesta[0]['vout_id'];
        foreach ($limpios as $actividadId => $d) {
            Pdi::create()->guardarSeguimientoDetalle($seguimientoId, $actividadId, $d['estado'], $d['avance'], $d['comentario']);
        }
        Pdi::create()->cerrarSeguimiento($seguimientoId);
        $this->guardarArchivosEvidencia($pdi['id'], $seguimientoId, $archivos, $usuarioId);
        // Con este seguimiento todas las acciones quedaron completadas: se avisa a Talento Humano para que cierre el plan
        $aviso = !$this->completado($actividades) && $this->completado(array_replace($actividades, $limpios))
            ? $this->notificar($pdi['id'], 'TALENTO_HUMANO', 'COMPLETADO', $usuarioId) : null;
        $this->registrarHistorial($pdi, 'SEGUIMIENTO', 'Seguimiento del ' . $this->fechaTexto($fechaIso) . ': ' . count($limpios) . ' actividad(es)'
            . (empty($archivos) ? '' : ', ' . count($archivos) . ' evidencia(s)') . ($comentario === '' ? '.' : '. ' . $comentario)
            . ($aviso === null ? '' : ' · Plan completado. ' . $aviso['texto']), $usuarioId);
        return $this->conAviso($this->obtenerDetalle($usuarioId, $pdi['id']), $aviso);
    }

    /** Evidencias sueltas de un plan vigente (sin registrar un seguimiento). */
    public function subirEvidencias($usuarioId, $pdiId, $archivos)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $pdiId);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['seguimiento']) {
            throw new WarningException('Las evidencias las cargan el líder y el colaborador de un plan vigente.');
        }
        $actividades = [];
        foreach ((array) Pdi::create()->listarActividades($pdi['id']) as $a) {
            $actividades[(int) $a['id']] = $a;
        }
        $archivos = $this->validarArchivos((array) $archivos, $actividades);
        if (empty($archivos)) {
            throw new WarningException('Seleccione al menos un archivo.');
        }
        $this->guardarArchivosEvidencia($pdi['id'], null, $archivos, $usuarioId);
        $this->registrarHistorial($pdi, 'EVIDENCIA', implode(', ', array_column($archivos, 'nombre')), $usuarioId);
        return $this->obtenerDetalle($usuarioId, $pdi['id']);
    }

    /** Archivo de una evidencia para descargar: ['nombre', 'base64']. */
    public function descargarEvidencia($usuarioId, $evidenciaId)
    {
        $evidencia = Pdi::create()->obtenerEvidencia((int) $evidenciaId);
        if (ObjectUtil::isEmpty($evidencia)) {
            throw new WarningException('La evidencia no existe.');
        }
        $this->obtenerConAcceso($this->obtenerContexto($usuarioId), $evidencia[0]['pdi_id']);
        return $this->leerArchivo($evidencia[0]['archivo'], $evidencia[0]['nombre']);
    }

    public function eliminarEvidencia($usuarioId, $evidenciaId)
    {
        $evidencia = Pdi::create()->obtenerEvidencia((int) $evidenciaId);
        if (ObjectUtil::isEmpty($evidencia)) {
            throw new WarningException('La evidencia no existe.');
        }
        $contexto = $this->obtenerContexto($usuarioId);
        $pdi = $this->obtenerConAcceso($contexto, $evidencia[0]['pdi_id']);
        if (!$this->permisos($this->rol($contexto, $pdi), $pdi)['seguimiento']) {
            throw new WarningException('Solo se quitan evidencias de un plan vigente.');
        }
        Pdi::create()->eliminarEvidencia($evidencia[0]['id']);
        $this->borrarArchivo($evidencia[0]['archivo']);
        $this->registrarHistorial($pdi, 'EVIDENCIA_ELIMINADA', $evidencia[0]['nombre'], $usuarioId);
        return $this->obtenerDetalle($usuarioId, $pdi['id']);
    }

    /** Documento del PDI (plantillas y guias) para descargar. */
    public function descargarDocumento($documentoId)
    {
        $documento = Pdi::create()->obtenerDocumento((int) $documentoId);
        if (ObjectUtil::isEmpty($documento)) {
            throw new WarningException('El documento no existe.');
        }
        return $this->leerArchivo($documento[0]['archivo'], $documento[0]['nombre']);
    }

    /* Seguimiento PDI (informativo) ------------------------------------------------------------------ */

    /**
     * Seguimientos registrados de un plan (avance de cada actividad y evidencias) para consultarlos desde el
     * Seguimiento PDI. El acceso es el mismo del plan: Talento Humano, el lider o el colaborador.
     */
    public function obtenerSeguimientosPlan($usuarioId, $pdiId)
    {
        $pdi = $this->obtenerConAcceso($this->obtenerContexto($usuarioId), $pdiId);
        $evidencias = (array) Pdi::create()->listarEvidencias($pdi['id']);
        return [
            'pdi' => ['id' => (int) $pdi['id'], 'nombres' => $pdi['nombres'], 'estado' => $pdi['estado']],
            'seguimientos' => $this->seguimientosConDetalle($pdi['id'], (array) Pdi::create()->listarSeguimientos($pdi['id']), $evidencias),
            'evidenciasSueltas' => $this->evidenciasSueltas($evidencias),
        ];
    }

    /** Colaboradores elegibles o con plan, a cargo del usuario (Talento Humano: todos), con el estado de su PDI. */
    public function obtenerSeguimiento($usuarioId, $periodoId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodos = $this->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);
        if ($periodo === null) {
            return ['administracion' => $contexto['administracion'], 'flujo' => $this->flujo(), 'periodos' => [], 'periodoId' => null, 'colaboradores' => []];
        }
        $configuracion = $this->configuracionPeriodo($periodo['id']);
        $colaboradores = array_values(array_filter($this->colaboradores($contexto, $periodo['id'], $configuracion, false), function ($c) {
            return $c['elegible'] || !empty($c['pdi_id']) || $c['perdio_clasificacion'];
        }));
        return [
            'administracion' => $contexto['administracion'],
            'flujo' => $this->flujo(),
            'periodos' => $periodos,
            'periodoId' => (int) $periodo['id'],
            'configuracion' => $configuracion,
            'colaboradores' => $colaboradores,
            'resumen' => $this->resumir($colaboradores),
        ];
    }

    /**
     * Excel del seguimiento PDI del periodo. $usuarios (opcional): solo esos colaboradores (usuario_id), p. ej. los
     * filtrados en el tablero de indicadores; null = todos los del alcance del usuario.
     */
    public function exportarSeguimiento($usuarioId, $periodoId, $usuarios = null)
    {
        $datos = $this->obtenerSeguimiento($usuarioId, $periodoId);
        $incluidos = $usuarios === null ? null : array_flip(array_map('intval', (array) $usuarios));
        $nombrePeriodo = '';
        foreach ($datos['periodos'] as $p) {
            $nombrePeriodo = (int) $p['id'] === (int) $datos['periodoId'] ? $p['periodo'] : $nombrePeriodo;
        }
        // Aprobaciones segun el flujo: JEFE, envio del lider y aprobacion de Talento Humano; CONSENSUADO, ademas la del colaborador
        $jefe = $datos['flujo'] === self::FLUJO_JEFE;
        $columnasAprobacion = $jefe ? ['Envío del líder a TH', 'Aprobación de Talento Humano']
            : ['Aprobación colaborador', 'Aprobación líder', 'Aprobación de Talento Humano'];
        $filas = [];
        foreach ($datos['colaboradores'] as $c) {
            if ($incluidos !== null && !isset($incluidos[(int) $c['usuario_id']])) {
                continue;
            }
            $aprobaciones = array_merge($jefe ? [] : [(string) $c['fecha_aprobacion_colaborador']],
                [(string) $c['fecha_aprobacion_lider'], (string) $c['fecha_aprobacion_th']]);
            $filas[] = array_merge([$c['documento_numero'], $c['nombres'], (string) $c['puesto'], (string) $c['area'], (string) $c['lider'],
                (string) $c['resultado'], $this->nombreEstado($c['estado_pdi']), $c['avance'] === null ? '' : (float) $c['avance']],
                $aprobaciones, [(string) $c['ultimo_seguimiento'], $c['seguimientos'], $c['proximo_seguimiento'],
                $c['seguimiento_pendiente'] ? 'Sí' : 'No', $c['perdio_clasificacion'] ? 'Sí (PDI ' . $c['pdi_anterior']['periodo'] . ')' : 'No']);
        }
        $libro = ExcelArchivoUtil::crearLibro('Seguimiento PDI', array_merge(['Documento', 'Colaborador', 'Puesto', 'Área', 'Líder directo',
            'Resultado', 'Estado del PDI', 'Avance (%)'], $columnasAprobacion, ['Último seguimiento', 'Seguimientos',
            'Próximo seguimiento (antes del)', 'Seguimiento pendiente', 'Perdió clasificación']), $filas,
            array_merge([12, 36, 30, 26, 32, 26, 22, 12], array_fill(0, count($columnasAprobacion), 18), [16, 14, 18, 14, 18]));
        $sufijoPeriodo = trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $nombrePeriodo), '_');
        return ExcelArchivoUtil::libroABase64($libro, 'seguimiento_pdi_' . ($sufijoPeriodo === '' ? '' : $sufijoPeriodo . '_') . date('Ymd_His') . '.xlsx');
    }

    /* Configuración PDI ------------------------------------------------------------------------------- */

    /** Configuracion del periodo con los catalogos para elegir: cuadrantes del 9Box y escala de funciones. */
    public function obtenerConfiguracionPeriodo($periodoId)
    {
        $periodos = $this->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);
        if ($periodo === null) {
            return ['periodos' => [], 'periodoId' => null];
        }
        $cuadrantes = [];
        try {
            $cuadrantes = array_values(NineBoxNegocio::create()->obtenerConfiguracion($periodo['id'])['cuadrantes']);
            usort($cuadrantes, function ($a, $b) {
                return strcmp($a['codigo'], $b['codigo']);
            });
        } catch (Exception $e) {
            // Periodo sin 9Box configurado: no se puede elegir por cuadrante
        }
        return [
            'periodos' => $periodos,
            'periodoId' => (int) $periodo['id'],
            'configuracion' => $this->configuracionPeriodo($periodo['id']),
            'cuadrantes' => $cuadrantes,
            'escalaFunciones' => (array) EvaluacionFuncion::create()->listarEscala(),
            'dimensiones' => (array) Pdi::create()->listarDimensiones($periodo['id']),
            'diasSeguimientoMaximo' => self::DIAS_SEGUIMIENTO_MAXIMO,
            'documentos' => (array) Pdi::create()->listarDocumentos($periodo['id']),
            'tamanoMaximoMb' => $this->tamanoMaximoMb(),
        ];
    }

    /**
     * @param array $valores codigos de cuadrante o valores de la escala de funciones elegibles
     * @param array $dimensiones [['id', 'nombre', 'descripcion', 'peso'], ...] (los pesos suman 100)
     * @param int $diasSeguimiento dias maximos entre seguimientos de un plan vigente
     *
     * Guarda toda la configuracion del periodo de una vez.
     */
    public function guardarConfiguracion($usuarioId, $periodoId, $habilitado, $criterio, $valores, $dimensiones, $diasSeguimiento)
    {
        $periodo = $this->buscarPeriodo($periodoId);
        $dias = is_numeric($diasSeguimiento) ? (int) $diasSeguimiento : 0;
        if ($dias < 1 || $dias > self::DIAS_SEGUIMIENTO_MAXIMO || (float) $diasSeguimiento != $dias) {
            throw new WarningException('Los días entre seguimientos deben ser un número entero de 1 a ' . self::DIAS_SEGUIMIENTO_MAXIMO . '.');
        }
        if (!in_array($criterio, self::CRITERIOS, true)) {
            throw new WarningException('Seleccione el criterio de elegibilidad.');
        }
        $valores = array_values(array_unique(array_filter(array_map('trim', array_map('strval', (array) $valores)), 'strlen')));
        $permitidos = $this->valoresPermitidos($periodo['id'], $criterio);
        foreach ($valores as $valor) {
            if (!in_array($valor, $permitidos, true)) {
                throw new WarningException('Uno de los valores elegibles no existe en el período.');
            }
        }
        if ($habilitado && empty($valores)) {
            throw new WarningException('Marque al menos un ' . ($criterio === 'CUADRANTE' ? 'cuadrante' : 'nivel de la escala') . ' elegible.');
        }
        $catalogo = [];
        foreach ((array) Pdi::create()->listarDimensiones($periodo['id']) as $d) {
            $catalogo[(int) $d['id']] = $d;
        }
        $total = 0.0;
        $limpias = [];
        foreach ((array) $dimensiones as $d) {
            $id = isset($d['id']) ? (int) $d['id'] : 0;
            if (!isset($catalogo[$id])) {
                throw new WarningException('Una de las dimensiones no existe.');
            }
            $nombre = $this->texto(isset($d['nombre']) ? $d['nombre'] : '');
            $this->validarRequerido($nombre, 'Ingrese el nombre de cada dimensión.');
            $this->validarLargo($nombre, 80, 'El nombre de la dimensión');
            $descripcion = $this->texto(isset($d['descripcion']) ? $d['descripcion'] : '');
            $this->validarLargo($descripcion, self::LARGO_DESCRIPCION_DIMENSION, 'La descripción de la dimensión');
            $peso = isset($d['peso']) && is_numeric($d['peso']) ? round((float) $d['peso'], 2) : -1;
            if ($peso < 0 || $peso > 100) {
                throw new WarningException('El peso de cada dimensión debe estar entre 0 y 100.');
            }
            $total += $peso;
            $limpias[] = [$id, $nombre, $descripcion, $peso];
        }
        if (count($limpias) !== count($catalogo) || abs($total - 100) > 0.01) {
            throw new WarningException('Los pesos de las dimensiones deben sumar 100% (suman ' . round($total, 2) . '%).');
        }

        Pdi::create()->guardarConfiguracion($periodo['id'], $habilitado ? 1 : 0, $criterio, $dias, $usuarioId);
        Pdi::create()->reemplazarElegibilidad($periodo['id'], $criterio, implode(',', $valores));
        foreach ($limpias as $d) {
            Pdi::create()->guardarDimension($periodo['id'], $d[0], $d[1], $d[2], $d[3]);
        }
        return $this->obtenerConfiguracionPeriodo($periodo['id']);
    }

    /** @param array $archivo ['name', 'base64']; $todos: disponible en todos los periodos */
    public function subirDocumento($usuarioId, $periodoId, $archivo, $todos)
    {
        $periodo = $this->buscarPeriodo($periodoId);
        $limpios = $this->validarArchivos([array_merge((array) $archivo, ['actividadId' => null])], []);
        if (empty($limpios)) {
            throw new WarningException('Seleccione el archivo.');
        }
        $guardado = $this->escribirArchivo($limpios[0]);
        Pdi::create()->guardarDocumento($todos ? null : $periodo['id'], $limpios[0]['nombre'], $guardado, $limpios[0]['tamano'], $usuarioId);
        return $this->obtenerConfiguracionPeriodo($periodo['id']);
    }

    public function eliminarDocumento($periodoId, $documentoId)
    {
        Pdi::create()->eliminarDocumento((int) $documentoId);
        return $this->obtenerConfiguracionPeriodo($periodoId);
    }

    /* Apoyo: contexto, periodos y alcance ------------------------------------------------------------------- */

    private function obtenerContexto($usuarioId)
    {
        $fila = Pdi::create()->obtenerContextoUsuario($usuarioId);
        if (ObjectUtil::isEmpty($fila) || empty($fila[0]['persona_id'])) {
            throw new WarningException('Su usuario no está asociado a un colaborador.');
        }
        $perfilesUsuario = array_map('trim', array_filter(explode(',', (string) $fila[0]['perfiles'])));
        $perfilesAdministracion = array_map('trim', explode(',',
            (string) ParametroSistema::create()->obtenerValor(ParametroSistema::PDI_PERFILES_ADMINISTRACION, '')));
        return [
            'personaId' => (int) $fila[0]['persona_id'],
            'administracion' => count(array_intersect($perfilesUsuario, $perfilesAdministracion)) > 0,
        ];
    }

    /**
     * Si el menu muestra la opcion "PDI 70-20-10" al usuario: a Talento Humano (PDI_PERFILES_ADMINISTRACION) siempre;
     * al jefe (lider directo de un participante del periodo que abre la pantalla), siempre: es quien registra el PDI de
     * su equipo, aunque aun no haya elegibles (03/11/2026); y a quien lidera un plan en otro periodo.
     * Al colaborador (26/11/2026, como "Mi evaluación" con el feedback): con el flujo JEFE, recien cuando Talento Humano
     * aprueba su plan (vigente o cerrado, en cualquier periodo): antes el jefe lo registra y Talento Humano lo revisa, y
     * no ve la opcion. Con el flujo CONSENSUADO, como antes: si es elegible, ya tiene plan o perdio la clasificacion.
     */
    public function puedeMostrarMenu($usuarioId)
    {
        try {
            $contexto = $this->obtenerContexto($usuarioId);
        } catch (WarningException $e) {
            return false; // Sin colaborador asociado: no tiene PDI
        }
        try {
            if ($contexto['administracion']) {
                return true;
            }
            $periodos = $this->listarPeriodos();
            $periodo = $this->elegirPeriodo($periodos, null);
            if ($periodo !== null) {
                // Jefe: lider directo de algun participante; colaborador: su plan ya aprobado (consultas simples)
                foreach ((array) Pdi::create()->listarParticipantes($periodo['id']) as $c) {
                    if ((int) $c['lider_id'] === $contexto['personaId'] || $this->planPropioVisible($contexto, $c)) {
                        return true;
                    }
                }
                // Flujo CONSENSUADO: el colaborador elegible arma su plan con el lider
                if (!$this->flujoJefe()
                    && !empty($this->colaboradores($contexto, $periodo['id'], $this->configuracionPeriodo($periodo['id']), true))) {
                    return true;
                }
            }
            foreach ($periodos as $p) {
                if ($periodo !== null && $p['id'] === $periodo['id']) {
                    continue;
                }
                foreach ((array) Pdi::create()->listarParticipantes($p['id']) as $c) {
                    $lidera = (int) $c['lider_id'] === $contexto['personaId'];
                    if (!empty($c['pdi_id']) && ($lidera || $this->planPropioVisible($contexto, $c))) {
                        return true;
                    }
                }
            }
            return false;
        } catch (Exception $e) {
            return true; // Ante un error inesperado se muestra, como antes de esta regla
        }
    }

    /** Periodos abiertos, cerrados o programados, con su configuracion del PDI. */
    private function listarPeriodos()
    {
        $periodos = [];
        foreach ((array) Periodo::create()->obtenerPeriodos() as $p) {
            if (in_array((int) $p['estado'], [1, 3, 4], true)) {
                $configuracion = Pdi::create()->obtenerConfiguracion($p['id']);
                $periodos[] = ['id' => (int) $p['id'], 'periodo' => $p['periodo'], 'estado' => (int) $p['estado'],
                    'estado_periodo' => $p['estado_periodo'], 'fecha_inicio' => $p['fecha_inicio'], 'fecha_fin' => $p['fecha_fin'],
                    'habilitado' => !ObjectUtil::isEmpty($configuracion) && (int) $configuracion[0]['habilitado'] === 1];
            }
        }
        return $periodos;
    }

    /** Periodo pedido o, si no se indica: el abierto con PDI habilitado, el abierto o el mas reciente. */
    private function elegirPeriodo(array $periodos, $periodoId)
    {
        foreach ($periodos as $p) {
            if (!ObjectUtil::isEmpty($periodoId) && $p['id'] === (int) $periodoId) {
                return $p;
            }
        }
        foreach ([function ($p) { return $p['estado'] === 1 && $p['habilitado']; }, function ($p) { return $p['estado'] === 1; }] as $condicion) {
            foreach ($periodos as $p) {
                if ($condicion($p)) {
                    return $p;
                }
            }
        }
        return empty($periodos) ? null : $periodos[0];
    }

    private function buscarPeriodo($periodoId)
    {
        foreach ($this->listarPeriodos() as $p) {
            if ($p['id'] === (int) $periodoId) {
                return $p;
            }
        }
        throw new WarningException('Seleccione un período válido.');
    }

    /** Habilitado, criterio, valores elegibles y el texto "Excede expectativas / Excelencia". */
    private function configuracionPeriodo($periodoId)
    {
        $fila = Pdi::create()->obtenerConfiguracion($periodoId);
        $criterio = ObjectUtil::isEmpty($fila) ? 'CUADRANTE' : $fila[0]['criterio'];
        $valores = [];
        foreach ((array) Pdi::create()->listarElegibilidad($periodoId) as $e) {
            if ($e['criterio'] === $criterio) {
                $valores[] = (string) $e['valor'];
            }
        }
        $nombres = $this->nombresValores($periodoId, $criterio);
        return [
            'habilitado' => !ObjectUtil::isEmpty($fila) && (int) $fila[0]['habilitado'] === 1,
            'criterio' => $criterio,
            'diasSeguimiento' => ObjectUtil::isEmpty($fila) ? self::DIAS_SEGUIMIENTO_DEFECTO : (int) $fila[0]['dias_seguimiento'],
            'valores' => $valores,
            'texto' => empty($valores) ? 'Sin resultados elegibles configurados' : implode(' / ', array_map(function ($v) use ($nombres) {
                return isset($nombres[$v]) ? $nombres[$v] : $v;
            }, $valores)),
            'fecha_actualizacion' => ObjectUtil::isEmpty($fila) ? null : $fila[0]['fecha_actualizacion'],
        ];
    }

    /** valor => nombre de los cuadrantes del periodo o de la escala de funciones. */
    private function nombresValores($periodoId, $criterio)
    {
        $nombres = [];
        if ($criterio === 'FUNCION') {
            foreach ((array) EvaluacionFuncion::create()->listarEscala() as $n) {
                $nombres[(string) $n['valor']] = $n['nombre'];
            }
            return $nombres;
        }
        try {
            foreach (NineBoxNegocio::create()->obtenerConfiguracion($periodoId)['cuadrantes'] as $c) {
                $nombres[$c['codigo']] = $c['codigo'] . ' ' . $c['titulo'];
            }
        } catch (Exception $e) {
            // Periodo sin 9Box configurado
        }
        return $nombres;
    }

    private function valoresPermitidos($periodoId, $criterio)
    {
        return array_map('strval', array_keys($this->nombresValores($periodoId, $criterio)));
    }

    /**
     * Participantes del periodo con su elegibilidad, resultado y rol del usuario sobre cada uno, filtrados por alcance.
     * $incluirPropio: el colaborador tambien se ve a si mismo (pantalla del plan; no en el seguimiento).
     */
    private function colaboradores(array $contexto, $periodoId, array $configuracion, $incluirPropio)
    {
        $escala = (array) EvaluacionFuncion::create()->listarEscala();
        $anteriores = $this->planesPeriodoAnterior($periodoId);
        $feedbacks = $this->feedbacksEnviados($periodoId);
        $lista = [];
        foreach ((array) Pdi::create()->listarParticipantes($periodoId) as $c) {
            $propio = (int) $c['persona_id'] === $contexto['personaId'];
            $lider = (int) $c['lider_id'] === $contexto['personaId'];
            // Flujo JEFE: nadie ve su propio plan (ni que se lo preparan) hasta que Talento Humano lo aprueba; un jefe
            // ve el menú por su equipo, pero su propia fila aparece recién con el plan VIGENTE o CERRADO
            if ($propio && $this->flujoJefe() && !$this->planPropioVisible($contexto, $c)) {
                continue;
            }
            if (!$contexto['administracion'] && !$lider && !($propio && $incluirPropio)) {
                continue;
            }
            $resultado = $this->evaluarResultado($configuracion, $c, $periodoId, $escala);
            $c['resultado'] = $resultado['texto'];
            $c['resultado_valor'] = $resultado['valor'];
            $c['resultado_color'] = $resultado['color'];
            $c['elegible'] = $configuracion['habilitado'] && $resultado['valor'] !== null && in_array((string) $resultado['valor'], $configuracion['valores'], true);
            $c['rol'] = $propio ? 'COLABORADOR' : ($lider ? 'LIDER' : 'ADMIN');
            // Flujo JEFE: el colaborador abre su plan desde que Talento Humano lo aprueba
            $c['puede_abrir'] = !empty($c['pdi_id']) && (!$propio || $this->visibleParaColaborador($c['estado_pdi']));
            $c['avance'] = $c['avance'] === null ? null : (float) $c['avance'];
            $c['seguimientos'] = (int) $c['seguimientos'];
            $plazo = $c['estado_pdi'] === 'VIGENTE' && !empty($c['base_seguimiento'])
                ? $this->proximoSeguimiento(substr($c['base_seguimiento'], 0, 10), $configuracion['diasSeguimiento']) : null;
            $c['proximo_seguimiento'] = $plazo === null ? '' : $plazo['fecha'];
            $c['seguimiento_pendiente'] = $plazo !== null && $plazo['pendiente'];
            unset($c['base_seguimiento']);
            // Regla del periodo: el plan se registra despues de enviar el feedback
            $c['feedback_enviado'] = $feedbacks === null || isset($feedbacks[(int) $c['persona_id']]);
            $c['requiere_feedback'] = empty($c['pdi_id']) && !$c['feedback_enviado'];
            // Tenia plan aprobado en el periodo anterior y con el resultado actual ya no es elegible
            $c['pdi_anterior'] = isset($anteriores[(int) $c['persona_id']]) ? $anteriores[(int) $c['persona_id']] : null;
            $c['perdio_clasificacion'] = $c['pdi_anterior'] !== null && $configuracion['habilitado'] && $resultado['valor'] !== null && !$c['elegible'];
            // Se listan los elegibles, quienes ya tienen plan y quienes perdieron la clasificacion
            if ($c['elegible'] || !empty($c['pdi_id']) || $c['perdio_clasificacion']) {
                $lista[] = $c;
            }
        }
        return $lista;
    }

    /**
     * Personas con feedback enviado en el periodo (persona_id => estado), o null si el PDI no depende del feedback
     * (regla PDI_FEEDBACK inactiva o feedback no habilitado en el periodo).
     */
    private function feedbacksEnviados($periodoId)
    {
        $resultados = ResultadoEvaluacionNegocio::create();
        if (!$resultados->reglaActiva($periodoId, self::REGLA_FEEDBACK) || !$resultados->reglaActiva($periodoId, 'FEEDBACK')) {
            return null;
        }
        $enviados = [];
        foreach ((array) Feedback::create()->listarColaboradores($periodoId, null) as $f) {
            if (in_array($f['estado_feedback'], self::ESTADOS_FEEDBACK_ENVIADO, true)) {
                $enviados[(int) $f['persona_id']] = $f['estado_feedback'];
            }
        }
        return $enviados;
    }

    /**
     * Planes aprobados (vigentes o cerrados) del periodo anterior: el de fecha de fin mas reciente antes del inicio del
     * periodo. persona_id => ['periodo', 'estado'].
     */
    private function planesPeriodoAnterior($periodoId)
    {
        $periodos = $this->listarPeriodos();
        $actual = null;
        foreach ($periodos as $p) {
            if ($p['id'] === (int) $periodoId) {
                $actual = $p;
            }
        }
        $anterior = null;
        foreach ($actual === null ? [] : $periodos as $p) {
            if ($p['fecha_fin'] < $actual['fecha_inicio'] && ($anterior === null || $p['fecha_fin'] > $anterior['fecha_fin'])) {
                $anterior = $p;
            }
        }
        $planes = [];
        foreach ($anterior === null ? [] : (array) Pdi::create()->listarParticipantes($anterior['id']) as $c) {
            if (in_array($c['estado_pdi'], self::ESTADOS_PLAN_APROBADO, true)) {
                $planes[(int) $c['persona_id']] = ['periodo' => $anterior['periodo'], 'estado' => $c['estado_pdi']];
            }
        }
        return $planes;
    }

    /** Resultado del colaborador segun el criterio: cuadrante del 9Box o nivel de su evaluacion de funciones. */
    private function evaluarResultado(array $configuracion, array $c, $periodoId, array $escala)
    {
        $vacio = ['valor' => null, 'texto' => 'Pendiente', 'color' => null];
        if ($configuracion['criterio'] === 'FUNCION') {
            if ($c['funcion_estado'] !== 'FINALIZADA' || $c['funcion_porcentaje'] === null) {
                return $vacio;
            }
            // Mismo nivel que se muestra en la evaluación de funciones: el rango de la escala que alcanza el promedio
            $nivel = EvaluacionFuncionNegocio::create()->nivelDe($c['funcion_porcentaje'], $escala);
            return $nivel === null ? $vacio : ['valor' => (string) $nivel['valor'], 'texto' => $nivel['nombre'], 'color' => $nivel['color']];
        }
        try {
            $resultado = ResultadoEvaluacionNegocio::create()->obtenerResultado($c['usuario_id'], $periodoId);
            if ($resultado === null || !$resultado['resultado_completo']) {
                return $vacio;
            }
            $cuadrante = NineBoxNegocio::create()->clasificar($resultado['valor_desempenio'], $resultado['valor_potencial'], $periodoId);
            return ['valor' => $cuadrante->codigo, 'texto' => $cuadrante->codigo . ' ' . $cuadrante->titulo, 'color' => $cuadrante->color];
        } catch (Exception $e) {
            return $vacio;
        }
    }

    /** Resultado que se muestra en el detalle del plan. */
    private function resultadoTexto(array $configuracion, $usuarioId, $periodoId)
    {
        $participante = null;
        foreach ((array) Pdi::create()->listarParticipantes($periodoId) as $c) {
            if ((int) $c['usuario_id'] === (int) $usuarioId) {
                $participante = $c;
            }
        }
        return $participante === null ? ['valor' => null, 'texto' => 'Pendiente', 'color' => null]
            : $this->evaluarResultado($configuracion, $participante, $periodoId, (array) EvaluacionFuncion::create()->listarEscala());
    }

    private function obtenerConAcceso(array $contexto, $pdiId)
    {
        $pdi = ObjectUtil::isEmpty($pdiId) ? null : Pdi::create()->obtener((int) $pdiId);
        if (ObjectUtil::isEmpty($pdi)) {
            throw new WarningException('El PDI no existe.');
        }
        $rol = $this->rol($contexto, $pdi[0]);
        if ($rol === null) {
            throw new WarningException('El PDI no corresponde a un colaborador a su cargo.');
        }
        if ($rol === 'COLABORADOR' && !$this->visibleParaColaborador($pdi[0]['estado'])) {
            throw new WarningException('Su líder está elaborando su PDI. Podrá verlo e iniciarlo cuando Talento Humano lo apruebe.');
        }
        return $pdi[0];
    }

    /** Si el participante es el propio usuario y ya puede ver su plan (visibleParaColaborador). */
    private function planPropioVisible(array $contexto, array $participante)
    {
        return (int) $participante['persona_id'] === $contexto['personaId'] && !empty($participante['pdi_id'])
            && $this->visibleParaColaborador($participante['estado_pdi']);
    }

    /** Flujo JEFE: el colaborador ve su plan desde que Talento Humano lo aprueba (lo inicia); en el otro flujo, siempre. */
    private function visibleParaColaborador($estado)
    {
        return !$this->flujoJefe() || in_array($estado, self::ESTADOS_PLAN_APROBADO, true);
    }

    /** Flujo del PDI (PDI_FLUJO): JEFE (por defecto, y ante un valor desconocido) o CONSENSUADO (el anterior). */
    private function flujo()
    {
        if ($this->flujo === null) {
            $valor = strtoupper(trim((string) ParametroSistema::create()->obtenerValor(ParametroSistema::PDI_FLUJO, self::FLUJO_JEFE)));
            $this->flujo = $valor === self::FLUJO_CONSENSUADO ? self::FLUJO_CONSENSUADO : self::FLUJO_JEFE;
        }
        return $this->flujo;
    }

    private function flujoJefe()
    {
        return $this->flujo() === self::FLUJO_JEFE;
    }

    /** COLABORADOR (su plan), LIDER (lider del plan), ADMIN (Talento Humano) o null (sin acceso). */
    private function rol(array $contexto, array $pdi)
    {
        if ((int) $pdi['persona_id'] === $contexto['personaId']) {
            return 'COLABORADOR';
        }
        if ((int) $pdi['lider_persona_id'] === $contexto['personaId']) {
            return 'LIDER';
        }
        return $contexto['administracion'] ? 'ADMIN' : null;
    }

    /** Acciones del usuario sobre el plan segun su rol, el estado y el flujo (PDI_FLUJO). */
    private function permisos($rol, array $pdi)
    {
        $equipo = in_array($rol, ['COLABORADOR', 'LIDER'], true);
        $estado = $pdi['estado'];
        $periodoActivo = in_array((int) $pdi['estado_periodo'], self::ESTADOS_PERIODO_ACTIVO, true);
        // Iguales en ambos flujos: Talento Humano revisa y cierra; el lider y el colaborador registran el seguimiento
        $comunes = [
            'revisar' => $rol === 'ADMIN' && $estado === 'EN_REVISION_TH',
            'seguimiento' => $equipo && $estado === 'VIGENTE',
            'cerrar' => $rol === 'ADMIN' && $estado === 'VIGENTE',
        ];
        if ($this->flujoJefe()) {
            // Solo el lider arma, envia y retira el plan (mientras Talento Humano no lo revise); el colaborador no lo aprueba
            $lider = $rol === 'LIDER';
            return array_merge([
                'editar' => $lider && $periodoActivo && in_array($estado, self::ESTADOS_EDITABLES_JEFE, true),
                'eliminar' => $lider && $estado === 'BORRADOR',
                'aprobar' => false,
                'reabrir' => $lider && $periodoActivo && $estado === 'EN_REVISION_TH',
            ], $comunes);
        }
        $yaAprobo = $rol === 'COLABORADOR' ? !empty($pdi['fecha_aprobacion_colaborador']) : !empty($pdi['fecha_aprobacion_lider']);
        return array_merge([
            'editar' => $equipo && $periodoActivo && in_array($estado, self::ESTADOS_EDITABLES, true),
            'eliminar' => $equipo && $estado === 'BORRADOR',
            'aprobar' => $equipo && $estado === 'PENDIENTE_APROBACION' && !$yaAprobo,
            'reabrir' => $equipo && $estado === 'PENDIENTE_APROBACION',
        ], $comunes);
    }

    /* Apoyo: calculos ---------------------------------------------------------------------------------------- */

    /**
     * Seguimiento sin retrocesos: una actividad completada (100%) queda cerrada, no vuelve a otro estado ni baja su
     * avance; con PDI_AVANCE_SOLO_AUMENTA = 1 (por defecto) ninguna actividad baja del ultimo avance registrado.
     */
    private function validarRetroceso(array $actual, $estado, $avance, $soloAumenta)
    {
        $nombre = '«' . $this->recortar($actual['actividad'], 80) . '»';
        if ($actual['estado'] === 'COMPLETADO' && ($estado !== 'COMPLETADO' || $avance < 100)) {
            throw new WarningException('La actividad ' . $nombre . ' ya está completada (100%): no se puede cambiar su estado ni disminuir su avance.');
        }
        if ($soloAumenta && $avance < (int) $actual['avance']) {
            throw new WarningException('El avance de la actividad ' . $nombre . ' no puede ser menor al último registrado ('
                . (int) $actual['avance'] . '%).');
        }
    }

    /** Plan terminado: todas sus actividades completadas (cada una con su 'estado'). */
    private function completado(array $actividades)
    {
        foreach ($actividades as $a) {
            if ($a['estado'] !== 'COMPLETADO') {
                return false;
            }
        }
        return !empty($actividades);
    }

    private function avanceSoloAumenta()
    {
        return trim((string) ParametroSistema::create()->obtenerValor(ParametroSistema::PDI_AVANCE_SOLO_AUMENTA, '1')) !== '0';
    }

    /** Avance general (suma de peso x avance de cada actividad / 100) y actividades por estado. */
    private function avance(array $actividades)
    {
        $peso = 0.0;
        $acumulado = 0.0;
        $estados = ['COMPLETADO' => 0, 'EN_PROGRESO' => 0, 'PENDIENTE' => 0];
        foreach ($actividades as $a) {
            $peso += (float) $a['peso'];
            $acumulado += (float) $a['peso'] * (int) $a['avance'];
            $clave = in_array($a['estado'], ['COMPLETADO', 'EN_PROGRESO'], true) ? $a['estado'] : 'PENDIENTE';
            $estados[$clave]++;
        }
        return ['general' => $peso > 0 ? round($acumulado / $peso, 2) : 0, 'peso' => round($peso, 2), 'estados' => $estados, 'total' => count($actividades)];
    }

    private function fechaTexto($fechaIso)
    {
        return (new DateTime($fechaIso))->format('d/m/Y');
    }

    /** Fecha limite del siguiente seguimiento (base Y-m-d + dias) y si ya paso: ['fecha' (d/m/Y), 'fecha_iso', 'pendiente']. */
    private function proximoSeguimiento($baseIso, $dias)
    {
        $fecha = (new DateTime($baseIso))->modify('+' . (int) $dias . ' days')->format('Y-m-d');
        return ['fecha' => $this->fechaTexto($fecha), 'fecha_iso' => $fecha, 'pendiente' => $fecha < date('Y-m-d')];
    }

    /**
     * Plazo del siguiente seguimiento de un plan vigente: corre desde el ultimo seguimiento o, si aun no tiene, desde la
     * aprobacion de Talento Humano. Null si el plan no esta vigente.
     */
    private function plazoSeguimiento(array $pdi, array $seguimientos, $dias)
    {
        $base = empty($seguimientos) ? (string) $pdi['fecha_revision_th'] : (string) $seguimientos[0]['fecha'];
        if ($pdi['estado'] !== 'VIGENTE' || $base === '') {
            return null;
        }
        $baseIso = DateTime::createFromFormat('d/m/Y', substr($base, 0, 10))->format('Y-m-d');
        return array_merge($this->proximoSeguimiento($baseIso, $dias), ['desde' => $this->fechaTexto($baseIso),
            'conSeguimientos' => !empty($seguimientos)]);
    }

    /** Cada seguimiento con el avance de sus actividades (actividades) y las evidencias que se cargaron con el (evidencias). */
    private function seguimientosConDetalle($pdiId, array $seguimientos, array $evidencias)
    {
        $detalles = [];
        foreach ((array) Pdi::create()->listarSeguimientoDetalles($pdiId) as $d) {
            $detalles[(int) $d['pdi_seguimiento_id']][] = $d;
        }
        $porSeguimiento = [];
        foreach ($evidencias as $e) {
            if ($e['pdi_seguimiento_id'] !== null) {
                $porSeguimiento[(int) $e['pdi_seguimiento_id']][] = $e;
            }
        }
        foreach ($seguimientos as $i => $s) {
            $seguimientos[$i]['actividades'] = isset($detalles[(int) $s['id']]) ? $detalles[(int) $s['id']] : [];
            $seguimientos[$i]['evidencias'] = isset($porSeguimiento[(int) $s['id']]) ? $porSeguimiento[(int) $s['id']] : [];
        }
        return $seguimientos;
    }

    /** Evidencias cargadas sin registrar un seguimiento (con el clip de la actividad). */
    private function evidenciasSueltas(array $evidencias)
    {
        return array_values(array_filter($evidencias, function ($e) {
            return $e['pdi_seguimiento_id'] === null;
        }));
    }

    /** Historial del plan (lo mas reciente primero) con los nombres de la accion y de los estados. */
    private function historial($pdiId)
    {
        return array_map(function ($h) {
            $h['accion_nombre'] = isset(self::ACCIONES_HISTORIAL[$h['accion']]) ? self::ACCIONES_HISTORIAL[$h['accion']] : $h['accion'];
            $h['estado_anterior_nombre'] = $h['estado_anterior'] === null ? null : $this->nombreEstado($h['estado_anterior']);
            $h['estado_nuevo_nombre'] = $h['estado_nuevo'] === null ? null : $this->nombreEstado($h['estado_nuevo']);
            $h['avance'] = $h['avance'] === null ? null : (float) $h['avance'];
            return $h;
        }, (array) Pdi::create()->listarHistorial($pdiId));
    }

    /** Deja la accion en el historial; $pdi es el plan antes de la accion (su estado queda como estado anterior). */
    private function registrarHistorial(array $pdi, $accion, $detalle, $usuarioId)
    {
        $detalle = trim((string) $detalle);
        if (mb_strlen($detalle, 'UTF-8') > self::LARGO_DETALLE_HISTORIAL) {
            $detalle = mb_substr($detalle, 0, self::LARGO_DETALLE_HISTORIAL - 3, 'UTF-8') . '...';
        }
        Pdi::create()->registrarHistorial($pdi['id'], $accion, $detalle === '' ? null : $detalle, $pdi['estado'], $usuarioId);
    }

    /* Apoyo: avisos por correo -------------------------------------------------------------------------------- */

    /**
     * Encola el aviso del plan (con sus acciones, responsables y plazos). $tipo:
     *   COLABORADOR / LIDER: el otro registro ($motivo REGISTRADO) o aprobo (APROBADO) el plan; le falta su aprobacion.
     *   TALENTO_HUMANO: el lider lo envio (ENVIADO, flujo JEFE) o el colaborador y el lider lo aprobaron (APROBADO) y
     *     Talento Humano lo revisa, o todas sus acciones quedaron completadas con un seguimiento (COMPLETADO) y Talento
     *     Humano lo cierra. Un solo correo para todo el equipo.
     *   INICIO (flujo JEFE): Talento Humano lo aprobo; al colaborador, que lo inicia, con copia al lider.
     *   RECHAZADO (flujo JEFE): Talento Humano lo rechazo; al lider, con la observacion, para que lo corrija.
     *   VIGENTE / CERRADO: Talento Humano lo aprobo o lo cerro; al jefe (lider del plan) con copia al colaborador.
     * Devuelve ['enviado', 'destinatario', 'texto'] para el historial y la vista. El aviso no impide la accion: sin
     * correo valido o si no se puede encolar, se informa y el plan sigue.
     */
    private function notificar($pdiId, $tipo, $motivo, $usuarioId)
    {
        $pdi = Pdi::create()->obtener((int) $pdiId)[0];
        $pdi['nombres'] = $this->nombre($pdi['nombres']);
        $pdi['lider'] = $this->nombre($pdi['lider']);
        $destinatarios = $tipo === 'TALENTO_HUMANO' ? $this->destinatariosTalentoHumano($pdi) : $this->destinatariosPlan($pdi, $tipo);
        if (isset($destinatarios['error'])) {
            return ['enviado' => false, 'destinatario' => $destinatarios['quien'], 'texto' => 'Sin aviso por correo: ' . $destinatarios['error']];
        }
        $mensaje = $this->mensajeAviso($pdi, $tipo, $motivo);
        try {
            foreach ($destinatarios['envios'] as $envio) {
                Feedback::create()->encolarCorreo($envio['correo'], $mensaje['asunto'] . ' - Período ' . $pdi['periodo'],
                    $this->cuerpoAviso($pdi, $mensaje, $envio['saludo']), $usuarioId, $envio['copia']);
            }
        } catch (Exception $e) {
            return ['enviado' => false, 'destinatario' => $destinatarios['quien'],
                'texto' => 'No se pudo enviar el aviso por correo a ' . $destinatarios['quien']];
        }
        return ['enviado' => true, 'destinatario' => $destinatarios['quien'], 'texto' => 'Aviso por correo a ' . $destinatarios['detalle']];
    }

    /** Quien falta aprobar cuando registra o aprueba el otro: el lider si fue el colaborador y viceversa. */
    private function contraparte($rol)
    {
        return $rol === 'COLABORADOR' ? 'LIDER' : 'COLABORADOR';
    }

    /**
     * Colaborador o lider del plan; en VIGENTE y CERRADO, el lider con copia al colaborador; en INICIO, el colaborador con
     * copia al lider (si el destinatario no tiene correo, el aviso le llega al de la copia). ['envios' => [['correo',
     * 'copia', 'saludo']], 'quien' (vista), 'detalle' (historial)] o ['error', 'quien'].
     */
    private function destinatariosPlan(array $pdi, $tipo)
    {
        $colaborador = ['rol' => 'el colaborador', 'nombre' => $pdi['nombres'], 'correo' => trim((string) $pdi['correo_electronico'])];
        $lider = ['rol' => 'el líder', 'nombre' => $pdi['lider'], 'correo' => trim((string) $pdi['lider_correo'])];
        $para = in_array($tipo, ['COLABORADOR', 'INICIO'], true) ? $colaborador : $lider;
        $copia = in_array($tipo, ['VIGENTE', 'CERRADO'], true) ? $colaborador : ($tipo === 'INICIO' ? $lider : null);
        if ($copia !== null && !$this->correoValido($para) && $this->correoValido($copia)) {
            list($para, $copia) = [$copia, null];
        }
        if (!$this->correoValido($para)) {
            return ['error' => $para['rol'] . ($para['nombre'] === '' ? ' no está registrado' : ' no tiene un correo válido'), 'quien' => $para['nombre']];
        }
        $copia = $copia !== null && $this->correoValido($copia) ? $copia : null;
        return [
            'envios' => [['correo' => $para['correo'], 'copia' => $copia === null ? null : $copia['correo'],
                'saludo' => 'Estimado(a) ' . $para['nombre'] . ':']],
            'quien' => $para['nombre'] . ($copia === null ? '' : ', con copia a ' . $copia['nombre']),
            'detalle' => $para['nombre'] . ' (' . $para['correo'] . ')'
                . ($copia === null ? '' : ' con copia a ' . $copia['nombre'] . ' (' . $copia['correo'] . ')'),
        ];
    }

    /**
     * Talento Humano: los correos de PDI_CORREOS_TALENTO_HUMANO o, si esta vacio, los usuarios activos con un perfil de
     * PDI_PERFILES_ADMINISTRACION (los que revisan los planes), salvo el colaborador y su lider (no revisan su propio plan).
     * Un solo correo para todos (todos como destinatarios).
     */
    private function destinatariosTalentoHumano(array $pdi)
    {
        $personas = [];
        $configurados = trim((string) ParametroSistema::create()->obtenerValor(ParametroSistema::PDI_CORREOS_TALENTO_HUMANO, ''));
        if ($configurados !== '') {
            foreach (preg_split('/[;,\s]+/', $configurados, -1, PREG_SPLIT_NO_EMPTY) as $correo) {
                if (filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $personas[strtolower($correo)] = ['correo' => $correo, 'nombre' => $correo];
                }
            }
        } else {
            $perfiles = (string) ParametroSistema::create()->obtenerValor(ParametroSistema::PDI_PERFILES_ADMINISTRACION, '');
            foreach ((array) Pdi::create()->listarRevisores($perfiles) as $r) {
                $correo = trim((string) $r['correo_electronico']);
                $propio = in_array((int) $r['persona_id'], [(int) $pdi['persona_id'], (int) $pdi['lider_persona_id']], true);
                if (!$propio && filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                    $personas[strtolower($correo)] = ['correo' => $correo, 'nombre' => $this->nombre($r['nombres'])];
                }
            }
        }
        if (empty($personas)) {
            return ['error' => 'Talento Humano no tiene correos configurados (PDI_CORREOS_TALENTO_HUMANO) ni usuarios con correo '
                . 'en los perfiles que revisan el PDI', 'quien' => 'Talento Humano'];
        }
        return [
            'envios' => [['correo' => implode(';', array_column($personas, 'correo')), 'copia' => null, 'saludo' => 'Equipo de Talento Humano:']],
            'quien' => 'Talento Humano (' . implode(', ', array_column($personas, 'nombre')) . ')',
            'detalle' => 'Talento Humano: ' . implode(', ', array_map(function ($p) {
                return $p['nombre'] === $p['correo'] ? $p['correo'] : $p['nombre'] . ' (' . $p['correo'] . ')';
            }, $personas)),
        ];
    }

    private function correoValido(array $contacto)
    {
        return $contacto['nombre'] !== '' && filter_var($contacto['correo'], FILTER_VALIDATE_EMAIL);
    }

    /** Los nombres que llegan de SAP traen espacios repetidos o al final. */
    private function nombre($texto)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    /** Asunto (sin el periodo), titulo, mensaje, cierre y boton del aviso segun a quien va y por que. */
    private function mensajeAviso(array $pdi, $tipo, $motivo)
    {
        $e = 'PlantillaCorreoUtil::e';
        $plan = 'Plan de Desarrollo Individual (70-20-10) del período <b>' . $e($pdi['periodo']) . '</b>';
        $lider = $pdi['lider'] ?: 'su líder directo';
        $aprobado = $motivo === 'APROBADO';
        $paraAprobar = 'Revise las acciones y apruebe el plan en PDI > PDI 70-20-10. Con la aprobación de ambos pasa a revisión de Talento Humano.';
        switch ($tipo) {
            case 'COLABORADOR':
                return ['asunto' => 'Su Plan de Desarrollo Individual está listo para su aprobación',
                    'titulo' => 'Su PDI está listo para su aprobación', 'boton' => 'Revisar y aprobar mi plan', 'cierre' => $paraAprobar,
                    'texto' => 'Su líder <b>' . $e($lider) . '</b> ' . ($aprobado ? 'aprobó su ' . $plan . '. <b>Falta su aprobación.</b>'
                        : 'registró con usted su ' . $plan . '.')];
            case 'LIDER':
                return ['asunto' => 'PDI de ' . $pdi['nombres'] . ' pendiente de su aprobación',
                    'titulo' => 'PDI pendiente de su aprobación', 'boton' => 'Revisar y aprobar el plan', 'cierre' => $paraAprobar,
                    'texto' => '<b>' . $e($pdi['nombres']) . '</b> ' . ($aprobado ? 'aprobó su ' . $plan . '. <b>Falta su aprobación como líder.</b>'
                        : 'registró su ' . $plan . '.')];
            case 'TALENTO_HUMANO':
                $puesto = implode(' · ', array_filter([trim((string) $pdi['puesto']), trim((string) $pdi['area'])]));
                $colaborador = '<b>' . $e($pdi['nombres']) . '</b>' . ($puesto === '' ? '' : ' (' . $e($puesto) . ')');
                if ($motivo === 'COMPLETADO') {
                    return ['asunto' => 'PDI de ' . $pdi['nombres'] . ' completado: listo para cerrar',
                        'titulo' => 'PDI completado', 'boton' => 'Ver el plan',
                        'texto' => 'Todas las acciones del ' . $plan . ' de ' . $colaborador . ' quedaron <b>completadas (100%)</b> con el '
                            . 'último seguimiento. Su líder es <b>' . $e($lider) . '</b>.',
                        'cierre' => 'Revise el plan y sus evidencias en PDI > PDI 70-20-10 y ciérrelo con "Cerrar PDI".'];
                }
                if ($motivo === 'ENVIADO') {
                    return ['asunto' => 'PDI de ' . $pdi['nombres'] . ' listo para revisión de Talento Humano',
                        'titulo' => 'PDI listo para su revisión', 'boton' => 'Revisar el plan',
                        'texto' => 'El líder <b>' . $e($lider) . '</b> registró el ' . $plan . ' de ' . $colaborador
                            . ' y lo envió para su revisión el ' . $e($pdi['fecha_envio_th']) . '.',
                        'cierre' => 'Revíselo en PDI > PDI 70-20-10 con "Revisar y aprobar plan": al aprobarlo queda vigente y se avisa al '
                            . 'colaborador para que lo inicie, con copia al líder; si lo rechaza, vuelve al líder con su observación para corregirlo.'];
                }
                return ['asunto' => 'PDI de ' . $pdi['nombres'] . ' listo para revisión de Talento Humano',
                    'titulo' => 'PDI listo para su revisión', 'boton' => 'Revisar el plan',
                    'texto' => 'El ' . $plan . ' de ' . $colaborador . ' fue aprobado por el colaborador el ' . $e($pdi['fecha_aprobacion_colaborador']) . ' y por su líder <b>'
                        . $e($lider) . '</b> el ' . $e($pdi['fecha_aprobacion_lider']) . '.',
                    'cierre' => 'Revíselo en PDI > PDI 70-20-10 con "Revisar y aprobar plan": al aprobarlo queda vigente y se avisa al líder '
                        . 'con copia al colaborador; si lo rechaza, vuelve a ellos para corregirlo.'];
            case 'INICIO':
                $dias = $this->configuracionPeriodo($pdi['periodo_id'])['diasSeguimiento'];
                return ['asunto' => 'Su PDI fue aprobado: ya puede iniciarlo', 'titulo' => 'Su PDI fue aprobado por Talento Humano',
                    'boton' => 'Ver mi plan',
                    'texto' => 'Talento Humano aprobó su ' . $plan . ', registrado por su líder <b>' . $e($lider) . '</b>. '
                        . 'El plan queda <b>vigente</b>: ya puede iniciar sus acciones.',
                    'cierre' => 'Registre el avance de cada acción y sus evidencias en PDI > PDI 70-20-10, al menos cada ' . (int) $dias
                        . ' días. Su líder lo acompaña en el seguimiento.'];
            case 'RECHAZADO':
                return ['asunto' => 'PDI de ' . $pdi['nombres'] . ' rechazado por Talento Humano', 'titulo' => 'PDI rechazado por Talento Humano',
                    'boton' => 'Corregir el plan',
                    'texto' => 'Talento Humano rechazó el ' . $plan . ' de <b>' . $e($pdi['nombres']) . '</b>.'
                        . (trim((string) $pdi['observacion_th']) === '' ? '' : '<br><b>Motivo:</b> ' . $e($pdi['observacion_th'])),
                    'cierre' => 'Corrija el plan en PDI > PDI 70-20-10 y vuelva a enviarlo con "Enviar a Talento Humano".'];
            case 'CERRADO':
                $avance = $this->avance((array) Pdi::create()->listarActividades($pdi['id']))['general'];
                return ['asunto' => 'PDI cerrado de ' . $pdi['nombres'], 'titulo' => 'PDI cerrado por Talento Humano', 'boton' => 'Ver el plan',
                    'texto' => 'Talento Humano cerró el ' . $plan . ' de <b>' . $e($pdi['nombres']) . '</b> con un avance de <b>'
                        . $this->porcentajeTexto($avance) . '</b>.'
                        . (trim((string) $pdi['comentario_cierre']) === '' ? '' : '<br><b>Comentario de cierre:</b> ' . $e($pdi['comentario_cierre'])),
                    'cierre' => 'El plan, sus seguimientos y evidencias quedan disponibles para consulta en PDI > PDI 70-20-10.'];
            default:
                $dias = $this->configuracionPeriodo($pdi['periodo_id'])['diasSeguimiento'];
                return ['asunto' => 'PDI aprobado de ' . $pdi['nombres'], 'titulo' => 'PDI aprobado por Talento Humano', 'boton' => 'Ver el plan',
                    'texto' => 'Talento Humano aprobó el ' . $plan . ' de <b>' . $e($pdi['nombres']) . '</b>. El plan queda <b>vigente</b>.',
                    'cierre' => 'El líder y el colaborador registran el avance de cada acción y sus evidencias en PDI > PDI 70-20-10, al menos cada '
                        . (int) $dias . ' días.'];
        }
    }

    /** Detalle del plan con el resultado del aviso por correo (si hubo) para mostrarlo en la vista. */
    private function conAviso(array $detalle, $aviso)
    {
        $detalle['aviso'] = $aviso;
        return $detalle;
    }

    /** Correo del aviso con la plantilla comun de los correos del 9Box: mensaje, acciones con su plazo y responsables. */
    private function cuerpoAviso(array $pdi, array $mensaje, $saludo)
    {
        $e = 'PlantillaCorreoUtil::e';
        $nombresDimension = [];
        foreach ((array) Pdi::create()->listarDimensiones($pdi['periodo_id']) as $d) {
            $nombresDimension[(int) $d['id']] = $d['nombre'] . ' (' . $this->porcentajeTexto($d['peso']) . ')';
        }
        $acciones = [];
        foreach ((array) Pdi::create()->listarActividades($pdi['id']) as $a) {
            // Sin el indicador: es texto libre con formulas y simbolos; el detalle completo se ve en el plan
            $acciones[] = [$this->recortar($a['actividad'], 180),
                $a['competencia'] ? 'Competencia: ' . $a['competencia'] : '',
                (isset($nombresDimension[(int) $a['pdi_dimension_id']]) ? $nombresDimension[(int) $a['pdi_dimension_id']] . ' · ' : '')
                . 'Peso ' . $this->porcentajeTexto($a['peso']) . ' · Plazo ' . ($a['fecha_cumplimiento'] ?: 'por definir')];
        }
        $lider = $pdi['lider'] ?: 'su líder directo';
        $responsables = [
            ['Ejecución de las acciones', $pdi['nombres'] . ' (colaborador)'],
            ['Acompañamiento y seguimiento', $lider . ' (líder directo)'],
            ['Validación del plan', 'Talento Humano'],
        ];
        $contenido = PlantillaCorreoUtil::parrafo('<b>' . $e($saludo) . '</b>')
            . PlantillaCorreoUtil::parrafo($mensaje['texto'])
            . PlantillaCorreoUtil::tarjeta('Acciones y plazos', $acciones ?: [['Sin acciones registradas']])
            . PlantillaCorreoUtil::tarjeta('Responsables', $responsables)
            . PlantillaCorreoUtil::parrafo($mensaje['cierre'], true);
        return PlantillaCorreoUtil::armar($pdi['empresa_id'] ?: 1, 'PDI 70-20-10 · PERÍODO ' . $pdi['periodo'],
            $mensaje['titulo'], $contenido, $mensaje['boton'], PlantillaCorreoUtil::urlSistema());
    }

    private function porcentajeTexto($valor)
    {
        return rtrim(rtrim(number_format((float) $valor, 2, '.', ''), '0'), '.') . '%';
    }

    private function recortar($texto, $largo)
    {
        $texto = trim((string) $texto);
        return mb_strlen($texto, 'UTF-8') > $largo ? mb_substr($texto, 0, $largo - 1, 'UTF-8') . '…' : $texto;
    }

    /** Recordatorios del plan: aprobaciones pendientes, siguiente seguimiento, evidencias y actividades vencidas. */
    private function recordatorios(array $pdi, array $actividades, array $evidencias, $plazo, $dias)
    {
        $lista = [];
        $jefe = $this->flujoJefe();
        if ($pdi['estado'] === 'PENDIENTE_APROBACION' && $jefe) {
            $lista[] = ['tipo' => 'aprobacion', 'titulo' => 'Envío a Talento Humano', 'detalle' => 'Plan registrado con el flujo anterior: el líder lo revisa y lo envía a Talento Humano.', 'fecha' => null, 'vencido' => false];
        } elseif ($pdi['estado'] === 'PENDIENTE_APROBACION') {
            if (empty($pdi['fecha_aprobacion_colaborador'])) {
                $lista[] = ['tipo' => 'aprobacion', 'titulo' => 'Aprobación del colaborador', 'detalle' => 'El colaborador debe aprobar el plan.', 'fecha' => null, 'vencido' => false];
            }
            if (empty($pdi['fecha_aprobacion_lider'])) {
                $lista[] = ['tipo' => 'aprobacion', 'titulo' => 'Aprobación del líder', 'detalle' => 'El líder debe aprobar el plan.', 'fecha' => null, 'vencido' => false];
            }
        }
        if ($pdi['estado'] === 'EN_REVISION_TH') {
            $lista[] = ['tipo' => 'revision', 'titulo' => 'Revisión de Talento Humano', 'detalle' => ($jefe ? 'Plan enviado por el líder'
                : 'Plan aprobado por líder y colaborador') . '; falta la revisión de Talento Humano.', 'fecha' => $pdi['fecha_envio_th'], 'vencido' => false];
        }
        if ($pdi['estado'] === 'OBSERVADO') {
            $lista[] = ['tipo' => 'observacion', 'titulo' => 'Plan rechazado por Talento Humano', 'detalle' => (string) $pdi['observacion_th'], 'fecha' => $pdi['fecha_revision_th'], 'vencido' => true];
        }
        if ($pdi['estado'] !== 'VIGENTE') {
            return $lista;
        }
        $hoy = date('Y-m-d');
        if ($plazo !== null) {
            $desde = ($plazo['conSeguimientos'] ? 'el último seguimiento' : 'la aprobación') . ' (' . $plazo['desde'] . ')';
            $lista[] = $plazo['pendiente']
                ? ['tipo' => 'seguimiento', 'titulo' => 'Seguimiento pendiente', 'detalle' => 'Pasaron más de ' . $dias . ' días desde ' . $desde . '. Registre el avance de las actividades.',
                    'fecha' => $plazo['fecha'], 'vencido' => true]
                : ['tipo' => 'seguimiento', 'titulo' => 'Próximo seguimiento', 'detalle' => 'Regístrelo antes del ' . $plazo['fecha'] . '. Plazo: ' . $dias . ' días desde ' . $desde . '.',
                    'fecha' => $plazo['fecha'], 'vencido' => false];
        }
        $conEvidencia = array_map('intval', array_column($evidencias, 'pdi_actividad_id'));
        $sinEvidencia = array_filter($actividades, function ($a) use ($conEvidencia) {
            return $a['estado'] === 'COMPLETADO' && !in_array((int) $a['id'], $conEvidencia, true);
        });
        if (!empty($sinEvidencia)) {
            $lista[] = ['tipo' => 'evidencia', 'titulo' => 'Entrega de evidencias', 'detalle' => count($sinEvidencia) . ' actividad(es) completada(s) sin evidencia.', 'fecha' => null, 'vencido' => false];
        }
        foreach ($actividades as $a) {
            if ($a['estado'] !== 'COMPLETADO' && !empty($a['fecha_cumplimiento'])) {
                $fecha = DateTime::createFromFormat('d/m/Y', $a['fecha_cumplimiento'])->format('Y-m-d');
                if ($fecha < $hoy) {
                    $lista[] = ['tipo' => 'actividad', 'titulo' => 'Actividad vencida', 'detalle' => $a['actividad'], 'fecha' => $a['fecha_cumplimiento'], 'vencido' => true];
                }
            }
        }
        return $lista;
    }

    /** Indicadores: elegibles, planes activos, por estado, seguimiento pendiente y cumplimiento promedio. */
    private function resumir(array $colaboradores)
    {
        $resumen = array_fill_keys(self::ESTADOS_PLAN, 0);
        $elegibles = 0;
        $suma = 0.0;
        $conAvance = 0;
        $pendienteSeguimiento = 0;
        $perdieron = 0;
        foreach ($colaboradores as $c) {
            $perdieron += $c['perdio_clasificacion'] ? 1 : 0;
            $resumen[$c['estado_pdi']] = isset($resumen[$c['estado_pdi']]) ? $resumen[$c['estado_pdi']] + 1 : 1;
            $elegibles += $c['elegible'] ? 1 : 0;
            if (in_array($c['estado_pdi'], ['VIGENTE', 'CERRADO'], true)) {
                $suma += (float) $c['avance'];
                $conAvance++;
                $pendienteSeguimiento += $c['seguimiento_pendiente'] ? 1 : 0;
            }
        }
        $resumen['elegibles'] = $elegibles;
        $resumen['total'] = count($colaboradores);
        $resumen['activos'] = $resumen['VIGENTE'];
        $resumen['seguimientoPendiente'] = $pendienteSeguimiento;
        $resumen['perdieronClasificacion'] = $perdieron;
        $resumen['cumplimiento'] = $conAvance > 0 ? round($suma / $conAvance, 2) : null;
        return $resumen;
    }

    /* Apoyo: validaciones del plan ------------------------------------------------------------------------- */

    private function validarActividad(array $a, $numero, array $dimensiones, array $existentes, $registrar)
    {
        $id = !empty($a['id']) ? (int) $a['id'] : null;
        if ($id !== null && !isset($existentes[$id])) {
            throw new WarningException('Las actividades del plan cambiaron. Vuelva a abrir el plan.');
        }
        $dimension = isset($a['dimension']) ? (int) $a['dimension'] : 0;
        if (!isset($dimensiones[$dimension])) {
            throw new WarningException('La actividad ' . $numero . ' no tiene una dimensión válida.');
        }
        // Los lineamientos ya no se editan en la pantalla: las actividades registradas conservan el suyo
        if (!array_key_exists('lineamiento', $a)) {
            $a['lineamiento'] = $id === null ? '' : (string) $existentes[$id]['lineamiento'];
        }
        $textos = [];
        foreach (self::LARGOS as $campo => $largo) {
            $textos[$campo] = $this->texto(isset($a[$campo]) ? $a[$campo] : '');
            $this->validarLargo($textos[$campo], $largo, 'El campo ' . $campo . ' de la actividad ' . $numero);
        }
        $this->validarRequerido($textos['actividad'], 'Describa la actividad ' . $numero . '.');
        $this->validarRequerido($textos['competencia'], 'Indique la competencia a desarrollar de la actividad ' . $numero . '.');
        $peso = isset($a['peso']) && is_numeric($a['peso']) ? round((float) $a['peso'], 2) : 0.0;
        if ($peso < 0 || $peso > 100) {
            throw new WarningException('El peso de la actividad ' . $numero . ' debe estar entre 0 y 100.');
        }
        $fecha = $this->fechaIso(isset($a['fecha']) ? $a['fecha'] : '', 'la fecha de cumplimiento de la actividad ' . $numero);
        if ($registrar) {
            $this->validarRequerido($fecha, 'Ingrese la fecha de cumplimiento de la actividad ' . $numero . '.');
            $this->validarRequerido($textos['indicador'], 'Indique el indicador o fórmula de la actividad ' . $numero . '.');
            if ($peso <= 0) {
                throw new WarningException('Asigne un peso a la actividad ' . $numero . '.');
            }
        }
        $competenciaId = !empty($a['competenciaId']) && is_numeric($a['competenciaId']) ? (int) $a['competenciaId'] : null;
        return array_merge($textos, ['id' => $id, 'dimension' => $dimension, 'competenciaId' => $competenciaId,
            'lineamiento' => $textos['lineamiento'] === '' ? null : $textos['lineamiento'],
            'indicador' => $textos['indicador'] === '' ? null : $textos['indicador'], 'peso' => $peso, 'fecha' => $fecha]);
    }

    /** Las actividades de cada dimension suman su peso del periodo y el plan suma 100%. */
    private function validarPesos(array $actividades, array $dimensiones)
    {
        if (empty($actividades)) {
            throw new WarningException('Agregue las actividades del plan.');
        }
        $porDimension = array_fill_keys(array_keys($dimensiones), 0.0);
        foreach ($actividades as $a) {
            $porDimension[$a['dimension']] += $a['peso'];
        }
        foreach ($dimensiones as $id => $d) {
            if (abs($porDimension[$id] - (float) $d['peso']) > 0.01) {
                throw new WarningException('Las actividades de ' . $d['nombre'] . ' deben sumar ' . (float) $d['peso'] . '% (suman ' . round($porDimension[$id], 2) . '%).');
            }
        }
    }

    /* Apoyo: archivos ------------------------------------------------------------------------------------------- */

    private function tamanoMaximoMb()
    {
        $valor = ParametroSistema::create()->obtenerValor(ParametroSistema::PDI_TAMANO_MAXIMO_MB, 5);
        return is_numeric($valor) && $valor > 0 ? (float) $valor : 5.0;
    }

    /** Valida nombre, extension, tamaño y actividad de cada archivo; devuelve [['actividadId', 'nombre', 'contenido', 'tamano']]. */
    private function validarArchivos(array $archivos, array $actividades)
    {
        $maximo = $this->tamanoMaximoMb() * 1024 * 1024;
        $limpios = [];
        foreach ($archivos as $archivo) {
            $nombre = $this->texto(isset($archivo['name']) ? basename((string) $archivo['name']) : '');
            $base64 = isset($archivo['base64']) ? (string) $archivo['base64'] : '';
            if ($nombre === '' || $base64 === '') {
                continue;
            }
            $this->validarLargo($nombre, 200, 'El nombre del archivo');
            $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
            if (!in_array($extension, self::EXTENSIONES, true)) {
                throw new WarningException('El tipo de archivo de ' . $nombre . ' no está permitido (' . implode(', ', self::EXTENSIONES) . ').');
            }
            $contenido = base64_decode(strpos($base64, ';base64,') !== false ? explode(';base64,', $base64, 2)[1] : $base64, true);
            if ($contenido === false || $contenido === '') {
                throw new WarningException('No se pudo leer el archivo ' . $nombre . '.');
            }
            if (strlen($contenido) > $maximo) {
                throw new WarningException($nombre . ' supera el tamaño máximo de ' . $this->tamanoMaximoMb() . ' MB.');
            }
            $actividadId = !empty($archivo['actividadId']) ? (int) $archivo['actividadId'] : null;
            if ($actividadId !== null && !isset($actividades[$actividadId])) {
                throw new WarningException('La evidencia ' . $nombre . ' no corresponde a una actividad del plan.');
            }
            $limpios[] = ['actividadId' => $actividadId, 'nombre' => $nombre, 'contenido' => $contenido, 'tamano' => strlen($contenido)];
        }
        return $limpios;
    }

    private function guardarArchivosEvidencia($pdiId, $seguimientoId, array $archivos, $usuarioId)
    {
        foreach ($archivos as $archivo) {
            $guardado = $this->escribirArchivo($archivo);
            Pdi::create()->guardarEvidencia($pdiId, $archivo['actividadId'], $seguimientoId, $archivo['nombre'], $guardado, $archivo['tamano'], $usuarioId);
        }
    }

    /** Guarda el archivo con un nombre unico en la carpeta privada del PDI y devuelve ese nombre. */
    private function escribirArchivo(array $archivo)
    {
        $carpeta = __DIR__ . self::CARPETA_ARCHIVOS;
        if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
            throw new WarningException('No se pudo preparar la carpeta de archivos del PDI.');
        }
        $nombre = bin2hex(random_bytes(12)) . '.' . strtolower(pathinfo($archivo['nombre'], PATHINFO_EXTENSION));
        if (file_put_contents($carpeta . $nombre, $archivo['contenido']) === false) {
            throw new WarningException('No se pudo guardar el archivo ' . $archivo['nombre'] . '.');
        }
        return $nombre;
    }

    private function leerArchivo($guardado, $nombre)
    {
        $ruta = __DIR__ . self::CARPETA_ARCHIVOS . basename((string) $guardado);
        if (!is_file($ruta)) {
            throw new WarningException('El archivo ya no está disponible.');
        }
        return ['nombre' => $nombre, 'base64' => base64_encode(file_get_contents($ruta))];
    }

    private function borrarArchivo($guardado)
    {
        $ruta = __DIR__ . self::CARPETA_ARCHIVOS . basename((string) $guardado);
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }

    private function nombreEstado($estado)
    {
        $nombres = ['SIN_PLAN' => 'Sin plan', 'BORRADOR' => 'Borrador', 'PENDIENTE_APROBACION' => 'Pendiente de aprobación',
            'EN_REVISION_TH' => 'En revisión de Talento Humano', 'OBSERVADO' => 'Rechazado', 'VIGENTE' => 'Vigente', 'CERRADO' => 'Cerrado'];
        return isset($nombres[$estado]) ? $nombres[$estado] : $estado;
    }
}
