<?php

require_once __DIR__ . '/../../modelo/9box/EvaluacionFuncion.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modelo/9box/Reporte.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';

/**
 * Evaluacion de funciones (Ev. Desempeño > Ev. Funciones).
 *
 * Se evalua a los participantes del periodo (Reg. Participantes) cuando el componente FUNCIONES tiene peso en
 * la composicion del periodo. El lider directo califica cada funcion del puesto con la escala configurable
 * (Funciones por puesto > Escala); el porcentaje de la evaluacion alimenta el eje de desempeño.
 * Alcance: los perfiles de EVALUACION_PERFILES_ADMINISTRACION ven a todos; los demas, a quienes lideran.
 * Flujo: SIN_INICIAR -> PENDIENTE -> EN_PROCESO -> FINALIZADA (administracion puede reabrir).
 * Calibracion: con la evaluacion finalizada, Talento Humano (perfiles de FUNCIONES_CALIBRACION_PERFILES) ajusta la
 * calificacion de cada funcion con su sustento. La del lider no cambia (pestaña Jefe); el porcentaje vigente de la
 * evaluacion pasa a ser el calibrado (pestaña Calibración) y es el que usan el 9Box y los reportes. Para reabrirla
 * hay que quitar antes la calibracion. Con FUNCIONES_CALIBRACION_OBLIGATORIA = 1 el resultado del periodo espera
 * la calibracion.
 * Nivel alcanzado: el porcentaje se muestra con el nivel de la escala en cuyo rango cae (rango_minimo).
 * Auditoria: cada accion (iniciar, abrir o consultar, guardar con sus cambios, finalizar, reabrir, calibrar, quitar
 * la calibracion, actualizar las funciones y eliminar desde Reg. Participantes) queda con quien, cuando, su rol, el
 * origen y la IP. La ven la administracion y el lider directo, en el visor de la evaluacion y en el Excel de
 * auditoria del periodo.
 */
class EvaluacionFuncionNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    const ESTADOS = ['SIN_INICIAR', 'PENDIENTE', 'EN_PROCESO', 'FINALIZADA'];
    const CALIBRADA = 'CALIBRADA';
    const PARAMETRO_CALIBRACION_PERFILES = 'FUNCIONES_CALIBRACION_PERFILES';
    const PARAMETRO_CALIBRACION_OBLIGATORIA = 'FUNCIONES_CALIBRACION_OBLIGATORIA';
    const LARGO_COMENTARIO_FUNCION = 500;
    const LARGO_COMENTARIO = 1000;
    const LARGO_NOMBRE_NIVEL = 60;
    const LARGO_DESCRIPCION_NIVEL = 300;
    const ORIGEN_EVALUACION = 'EVALUACION';
    const ORIGEN_REPORTE = 'REPORTE';
    const ACCIONES_AUDITORIA = ['INICIADA' => 'Inició la evaluación', 'CONSULTADA' => 'Abrió la evaluación', 'GUARDADA' => 'Guardó cambios',
        'FINALIZADA' => 'Finalizó la evaluación', 'REABIERTA' => 'Reabrió la evaluación', 'FUNCIONES_ACTUALIZADAS' => 'Se actualizaron las funciones',
        'ELIMINADA' => 'Eliminó la evaluación', 'CALIBRADA' => 'Calibró la evaluación', 'CALIBRACION_QUITADA' => 'Quitó la calibración'];
    const ROLES_AUDITORIA = ['LIDER' => 'Líder directo', 'TALENTO_HUMANO' => 'Talento Humano', 'CONSULTA' => 'Jefatura / gerencia (consulta)'];
    const CAMPOS_AUDITORIA = ['CALIFICACION' => 'Calificación', 'COMENTARIO' => 'Comentario', 'COMENTARIO_GENERAL' => 'Comentario general',
        'CALIBRACION' => 'Calibración', 'COMENTARIO_CALIBRACION' => 'Sustento de la calibración',
        'COMENTARIO_GENERAL_CALIBRACION' => 'Comentario de la calibración'];

    /**
     * @return EvaluacionFuncionNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /* Panel ----------------------------------------------------------------------------------------- */

    /** Periodos, participantes a cargo del usuario con su evaluacion, indicadores y escala. */
    public function obtenerPanel($usuarioId, $periodoId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodos = (array) EvaluacionFuncion::create()->listarPeriodos();
        $periodo = $this->elegirPeriodo($periodos, $periodoId);

        $colaboradores = $periodo === null ? [] : (array) EvaluacionFuncion::create()->listarColaboradores(
            $periodo['id'], $contexto['todos'] ? null : $contexto['personaId']);

        return [
            'administracion' => $contexto['administracion'],
            'calibracion' => ['puede' => $contexto['calibracion'], 'obligatoria' => $this->calibracionObligatoria()],
            'periodos' => $periodos,
            'periodoId' => $periodo === null ? null : (int) $periodo['id'],
            'composicion' => $periodo === null ? '' : ResultadoEvaluacionNegocio::create()->describirEje($periodo['id'], 'X'),
            'colaboradores' => $colaboradores,
            'resumen' => $this->resumir($colaboradores),
            'escala' => (array) EvaluacionFuncion::create()->listarEscala(),
        ];
    }

    /** Evaluacion con sus funciones, escala e historial del colaborador. Sin calificaciones, toma las funciones vigentes del puesto. */
    public function obtenerDetalle($usuarioId, $evaluacionId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $evaluacion = $this->obtenerConAcceso($contexto, $evaluacionId);
        if ($evaluacion['estado'] === 'PENDIENTE') {
            $sincronizacion = EvaluacionFuncion::create()->sincronizar($evaluacion['id']);
            if (!ObjectUtil::isEmpty($sincronizacion) && (int) $sincronizacion[0]['vout_exito'] === 1) {
                $this->auditar($contexto, $evaluacion, 'FUNCIONES_ACTUALIZADAS', 'Se tomaron las funciones vigentes del puesto ('
                    . count((array) EvaluacionFuncion::create()->obtenerDetalle($evaluacion['id'])) . ').', self::ORIGEN_EVALUACION, $usuarioId);
            }
        }
        $this->auditar($contexto, $evaluacion, 'CONSULTADA', null, self::ORIGEN_EVALUACION, $usuarioId);
        return $this->armarDetalle($contexto, $evaluacion['id']);
    }

    /**
     * Evaluacion en solo lectura para los reportes (mismo visor que la pantalla de evaluacion). La ven los perfiles de
     * administracion, el gerente general, el lider directo y el gerente del area o jefe de la sub area del colaborador.
     */
    public function consultar($usuarioId, $evaluacionId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $evaluacion = ObjectUtil::isEmpty($evaluacionId) ? null : EvaluacionFuncion::create()->obtener((int) $evaluacionId);
        if (ObjectUtil::isEmpty($evaluacion)) {
            throw new WarningException('La evaluación no existe.');
        }
        $jefes = array_map('intval', [$evaluacion[0]['lider_id'], $evaluacion[0]['area_gerente_id'], $evaluacion[0]['sub_area_jefe_id']]);
        if (!$contexto['administracion'] && !in_array($contexto['personaId'], $jefes, true) && !$this->esGerenteGeneral($usuarioId)) {
            throw new WarningException('La evaluación no corresponde a un colaborador a su cargo.');
        }
        $this->auditar($contexto, $evaluacion[0], 'CONSULTADA', 'Desde los reportes.', self::ORIGEN_REPORTE, $usuarioId);
        $detalle = $this->armarDetalle($contexto, $evaluacion[0]['id']);
        $detalle['calibracion']['puede'] = false;
        return array_merge($detalle, ['editable' => false, 'puedeReabrir' => false]);
    }

    /** Inicia la evaluacion del colaborador (o devuelve la que ya existe). */
    public function iniciar($usuarioId, $periodoId, $usuarioEvaluadoId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodo = $this->elegirPeriodo((array) EvaluacionFuncion::create()->listarPeriodos(), $periodoId);
        if ($periodo === null || (int) $periodo['id'] !== (int) $periodoId) {
            throw new WarningException('Seleccione un período válido.');
        }
        $this->validarPeriodoEditable($periodo);

        $colaborador = $this->buscarColaborador($contexto, $periodo['id'], $usuarioEvaluadoId);
        if (!empty($colaborador['evaluacion_id'])) {
            return $this->obtenerDetalle($usuarioId, $colaborador['evaluacion_id']);
        }
        $respuesta = $this->validarRespuesta(EvaluacionFuncion::create()->crear($periodo['id'], (int) $usuarioEvaluadoId, $usuarioId));
        $evaluacion = EvaluacionFuncion::create()->obtener((int) $respuesta[0]['vout_id'])[0];
        $this->auditar($contexto, array_merge($evaluacion, ['estado' => 'SIN_INICIAR']), 'INICIADA',
            count((array) EvaluacionFuncion::create()->obtenerDetalle($evaluacion['id'])) . ' funciones del puesto ' . $evaluacion['puesto'] . '.',
            self::ORIGEN_EVALUACION, $usuarioId);
        return $this->armarDetalle($contexto, $evaluacion['id']);
    }

    /**
     * Guarda las calificaciones y el comentario; si $finalizar, exige todas las funciones calificadas y la cierra.
     *
     * @param array $calificaciones [['id' => detalle_id, 'valor' => 1..5 o '', 'comentario' => ...], ...]
     */
    public function guardar($usuarioId, $evaluacionId, $calificaciones, $comentario, $finalizar)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $evaluacion = $this->obtenerConAcceso($contexto, $evaluacionId);
        if ($evaluacion['estado'] === 'FINALIZADA') {
            throw new WarningException('La evaluación ya fue finalizada.');
        }
        $this->validarPeriodoEditable($this->periodoDeEvaluacion($evaluacion));

        $comentario = $this->textoLargo($comentario);
        $this->validarLargo($comentario, self::LARGO_COMENTARIO, 'El comentario general');
        $valores = $this->validarCalificaciones($evaluacion['id'], (array) $calificaciones);
        $cambios = $this->cambios($evaluacion, $valores, $comentario === '' ? null : $comentario);

        foreach ($valores as $detalleId => $valor) {
            EvaluacionFuncion::create()->guardarDetalle($evaluacion['id'], $detalleId, $valor['valor'], $valor['comentario']);
        }
        $this->validarRespuesta(EvaluacionFuncion::create()->guardar($evaluacion['id'], $comentario === '' ? null : $comentario,
            $finalizar, $usuarioId));
        // Guardar sin cambios no se registra; finalizar siempre
        if ($finalizar || !empty($cambios)) {
            $this->auditar($contexto, $evaluacion, $finalizar ? 'FINALIZADA' : 'GUARDADA',
                empty($cambios) ? 'Sin cambios en las calificaciones.' : count($cambios) . (count($cambios) === 1 ? ' cambio.' : ' cambios.'),
                self::ORIGEN_EVALUACION, $usuarioId, $cambios);
        }
        return $this->armarDetalle($contexto, $evaluacion['id']);
    }

    /** Vuelve a abrir una evaluacion finalizada (solo administracion y en un periodo abierto). */
    public function reabrir($usuarioId, $evaluacionId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        if (!$contexto['administracion']) {
            throw new WarningException('Solo Talento Humano puede reabrir una evaluación finalizada.');
        }
        $evaluacion = $this->obtenerConAcceso($contexto, $evaluacionId);
        $this->validarPeriodoEditable($this->periodoDeEvaluacion($evaluacion));
        if ($evaluacion['calibracion_estado'] !== null) {
            throw new WarningException('La evaluación está calibrada por Talento Humano. Quite la calibración antes de reabrirla.');
        }
        $this->validarRespuesta(EvaluacionFuncion::create()->reabrir($evaluacion['id'], $usuarioId));
        $this->auditar($contexto, $evaluacion, 'REABIERTA', null, self::ORIGEN_EVALUACION, $usuarioId);
        return $this->armarDetalle($contexto, $evaluacion['id']);
    }

    /* Calibracion de Talento Humano --------------------------------------------------------------------------- */

    /**
     * Calibra la evaluacion finalizada: un nivel por funcion (todas) y el sustento de las que cambian respecto del
     * lider. La calificacion del lider no se modifica; el porcentaje vigente pasa a ser el calibrado.
     *
     * @param array $calibraciones [['id' => detalle_id, 'valor' => 1..5, 'comentario' => ...], ...]
     */
    public function calibrar($usuarioId, $evaluacionId, $calibraciones, $comentario)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $evaluacion = $this->obtenerParaCalibrar($contexto, $evaluacionId);
        if ($evaluacion['estado'] !== 'FINALIZADA') {
            throw new WarningException('El líder debe finalizar la evaluación antes de calibrarla.');
        }

        $comentario = $this->textoLargo($comentario);
        $this->validarLargo($comentario, self::LARGO_COMENTARIO, 'El comentario de la calibración');
        $funciones = $this->funcionesPorId($evaluacion['id']);
        $valores = $this->validarCalibraciones($funciones, (array) $calibraciones);
        $cambios = $this->cambiosCalibracion($evaluacion, $funciones, $valores, $comentario === '' ? null : $comentario);

        foreach ($valores as $detalleId => $valor) {
            EvaluacionFuncion::create()->calibrarDetalle($evaluacion['id'], $detalleId, $valor['valor'], $valor['comentario'], $usuarioId);
        }
        $this->validarRespuesta(EvaluacionFuncion::create()->calibrar($evaluacion['id'], $comentario === '' ? null : $comentario, $usuarioId));
        $ajustadas = count(array_filter($valores, function ($valor, $id) use ($funciones) {
            return $valor['valor'] !== (int) $funciones[$id]['valor'];
        }, ARRAY_FILTER_USE_BOTH));
        $this->auditar($contexto, $evaluacion, 'CALIBRADA', $ajustadas === 0
            ? 'Sin ajustes: se confirmó la calificación del líder.'
            : $ajustadas . ($ajustadas === 1 ? ' función ajustada' : ' funciones ajustadas') . ' respecto del líder.',
            self::ORIGEN_EVALUACION, $usuarioId, $cambios);
        return $this->armarDetalle($contexto, $evaluacion['id']);
    }

    /** Vuelve a la calificacion del lider; lo calibrado queda en la auditoria. */
    public function quitarCalibracion($usuarioId, $evaluacionId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $evaluacion = $this->obtenerParaCalibrar($contexto, $evaluacionId);
        if ($evaluacion['calibracion_estado'] === null) {
            throw new WarningException('La evaluación no está calibrada.');
        }
        $texto = $this->textoNivel();
        $cambios = [];
        foreach ($this->funcionesPorId($evaluacion['id']) as $f) {
            if ($f['valor_calibrado'] !== null && (int) $f['valor_calibrado'] !== (int) $f['valor']) {
                $cambios[] = ['funcion' => $f['descripcion'], 'campo' => 'CALIBRACION', 'anterior' => $texto($f['valor_calibrado']), 'nuevo' => $texto($f['valor'])];
            }
        }
        $this->validarRespuesta(EvaluacionFuncion::create()->quitarCalibracion($evaluacion['id'], $usuarioId));
        $this->auditar($contexto, $evaluacion, 'CALIBRACION_QUITADA', 'Vuelve a la calificación del líder.', self::ORIGEN_EVALUACION, $usuarioId, $cambios);
        return $this->armarDetalle($contexto, $evaluacion['id']);
    }

    public function exportar($usuarioId, $periodoId)
    {
        $panel = $this->obtenerPanel($usuarioId, $periodoId);
        $cabeceras = ['Documento', 'Colaborador', 'Puesto', 'Nivel', 'Área', 'Sub-área', 'Líder directo', 'Estado',
            'Funciones calificadas', 'Cumplimiento (%)', 'Nivel alcanzado', 'Cumplimiento del líder (%)', 'Calibración', 'Fecha de finalización'];
        $filas = [];
        foreach ($panel['colaboradores'] as $c) {
            $nivel = $this->nivelDe($c['porcentaje'], $panel['escala']);
            $filas[] = [$c['documento_numero'], $c['nombres'], (string) $c['puesto'], (string) $c['categoria'], (string) $c['area'],
                (string) $c['sub_area'], (string) $c['lider'], $this->nombreEstado($c['estado_evaluacion']),
                empty($c['evaluacion_id']) ? '' : $c['calificadas'] . ' de ' . $c['funciones'],
                $c['porcentaje'] === null ? '' : (float) $c['porcentaje'], $nivel === null ? '' : $nivel['nombre'],
                $c['porcentaje_jefe'] === null ? '' : (float) $c['porcentaje_jefe'], $this->textoCalibracion($c),
                (string) $c['fecha_finalizacion']];
        }
        $libro = ExcelArchivoUtil::crearLibro('Evaluación de funciones', $cabeceras, $filas, [12, 36, 32, 22, 26, 26, 32, 14, 14, 14, 24, 14, 30, 18]);
        return ExcelArchivoUtil::libroABase64($libro, 'evaluacion_funciones_' . date('Ymd_His') . '.xlsx');
    }

    /** Auditoria del periodo en Excel: todas las acciones (administracion) o las de los colaboradores del lider. */
    public function exportarAuditoria($usuarioId, $periodoId)
    {
        $contexto = $this->obtenerContexto($usuarioId);
        $periodo = $this->elegirPeriodo((array) EvaluacionFuncion::create()->listarPeriodos(), $periodoId);
        if ($periodo === null) {
            throw new WarningException('Seleccione un período válido.');
        }
        $filas = [];
        foreach ((array) EvaluacionFuncion::create()->auditoriaPeriodo($periodo['id'], $contexto['administracion'] ? null : $contexto['personaId']) as $a) {
            $filas[] = [$a['fecha'], (string) $a['documento_numero'], (string) $a['colaborador'], $this->nombreAccion($a['accion']), (string) $a['detalle'],
                $this->nombreEstado($a['estado_anterior']) . ($a['estado_anterior'] !== null && $a['estado_nuevo'] !== null ? ' → ' : '') . $this->nombreEstado($a['estado_nuevo']),
                $a['porcentaje_anterior'] === null ? '' : (float) $a['porcentaje_anterior'], $a['porcentaje_nuevo'] === null ? '' : (float) $a['porcentaje_nuevo'],
                trim($a['usuario_nombre'] . ' (' . $a['usuario'] . ')', ' ()'), $this->nombreRol($a['rol']), $this->nombreOrigen($a['origen']), (string) $a['ip'],
                (string) $a['cambios']];
        }
        $libro = ExcelArchivoUtil::crearLibro('Auditoría funciones', ['Fecha y hora', 'Documento', 'Colaborador', 'Acción', 'Detalle',
            'Estado', '% anterior', '% nuevo', 'Usuario', 'Rol', 'Origen', 'IP', 'Cambios'], $filas, [19, 12, 34, 22, 34, 24, 10, 10, 34, 22, 18, 15, 80]);
        return ExcelArchivoUtil::libroABase64($libro, 'auditoria_evaluacion_funciones_' . date('Ymd_His') . '.xlsx');
    }

    /* Escala de calificacion (Funciones por puesto > Escala) -------------------------------------------------- */

    public function listarEscala()
    {
        return (array) EvaluacionFuncion::create()->listarEscala();
    }

    /**
     * Guarda los niveles de la escala. Los porcentajes deben crecer con el nivel; las funciones ya calificadas
     * conservan el porcentaje con que se guardaron. Los rangos (nivel alcanzado por el promedio) van de 0 a 100,
     * crecen con el nivel y no se superponen ni dejan vacios; la letra es la clase de la campana de Gauss.
     *
     * @param array $niveles [['valor' => 1..5, 'nombre', 'descripcion', 'porcentaje', 'rango_minimo', 'rango_maximo', 'letra', 'color'], ...]
     */
    public function guardarEscala($niveles, $usuarioId)
    {
        $actuales = [];
        foreach ($this->listarEscala() as $nivel) {
            $actuales[(int) $nivel['valor']] = $nivel;
        }
        $validados = [];
        foreach ((array) $niveles as $nivel) {
            $valor = isset($nivel['valor']) ? (int) $nivel['valor'] : 0;
            if (!isset($actuales[$valor])) {
                throw new WarningException('Nivel no válido.');
            }
            $validados[$valor] = $this->validarNivel($valor, $nivel);
        }
        if (count($validados) !== count($actuales)) {
            throw new WarningException('Complete todos los niveles de la escala.');
        }
        ksort($validados);
        $anterior = null;
        foreach ($validados as $nivel) {
            if ($anterior !== null && $nivel['porcentaje'] <= $anterior['porcentaje']) {
                throw new WarningException('El porcentaje de "' . $nivel['nombre'] . '" debe ser mayor que el de "' . $anterior['nombre'] . '".');
            }
            $anterior = $nivel;
        }
        $this->validarRangos(array_values($validados));

        foreach ($validados as $valor => $nivel) {
            $this->validarRespuesta(EvaluacionFuncion::create()->guardarEscala($valor, $nivel['nombre'],
                $nivel['descripcion'] === '' ? null : $nivel['descripcion'], $nivel['porcentaje'],
                $nivel['rango_minimo'], $nivel['rango_maximo'], $nivel['letra'], $nivel['color'], $usuarioId));
        }
        return $this->listarEscala();
    }

    /** Rangos ordenados por nivel: del 0 al 100, crecientes, sin superponerse ni dejar vacios; letras distintas. */
    private function validarRangos(array $niveles)
    {
        $primero = $niveles[0];
        $ultimo = $niveles[count($niveles) - 1];
        if ($primero['rango_minimo'] != 0) {
            throw new WarningException('El rango de "' . $primero['nombre'] . '" debe empezar en 0%.');
        }
        if ($ultimo['rango_maximo'] != 100) {
            throw new WarningException('El rango de "' . $ultimo['nombre'] . '" debe terminar en 100%.');
        }
        for ($i = 1; $i < count($niveles); $i++) {
            $anterior = $niveles[$i - 1];
            $nivel = $niveles[$i];
            if ($nivel['rango_minimo'] <= $anterior['rango_maximo']) {
                throw new WarningException('El rango de "' . $nivel['nombre'] . '" se superpone con el de "' . $anterior['nombre'] . '": debe empezar después de '
                    . $this->numeroTexto($anterior['rango_maximo']) . '%.');
            }
            if ($nivel['rango_minimo'] - $anterior['rango_maximo'] > 1) {
                throw new WarningException('Entre "' . $anterior['nombre'] . '" (hasta ' . $this->numeroTexto($anterior['rango_maximo']) . '%) y "'
                    . $nivel['nombre'] . '" (desde ' . $this->numeroTexto($nivel['rango_minimo']) . '%) queda un vacío.');
            }
        }
        $letras = array_column($niveles, 'letra');
        if (count(array_unique($letras)) !== count($letras)) {
            throw new WarningException('Cada nivel debe tener una letra distinta.');
        }
    }

    /**
     * Nivel de la escala alcanzado por un porcentaje: el de mayor rango_minimo que no lo supera.
     * Devuelve null si no hay porcentaje o la escala no tiene rangos.
     */
    public function nivelDe($porcentaje, array $escala)
    {
        if ($porcentaje === null || $porcentaje === '') {
            return null;
        }
        $valor = round((float) $porcentaje, 2);
        $alcanzado = null;
        foreach ($escala as $nivel) {
            if ($nivel['rango_minimo'] !== null && (float) $nivel['rango_minimo'] <= $valor
                && ($alcanzado === null || (float) $nivel['rango_minimo'] > (float) $alcanzado['rango_minimo'])) {
                $alcanzado = $nivel;
            }
        }
        return $alcanzado;
    }

    private function validarNivel($valor, array $nivel)
    {
        $etiqueta = 'Nivel ' . $valor;
        $v = [
            'nombre' => $this->texto(isset($nivel['nombre']) ? $nivel['nombre'] : ''),
            'descripcion' => $this->texto(isset($nivel['descripcion']) ? $nivel['descripcion'] : ''),
            'color' => strtoupper(ltrim(trim(isset($nivel['color']) ? (string) $nivel['color'] : ''), '#')),
        ];
        $this->validarRequerido($v['nombre'], $etiqueta . ': ingrese el nombre.');
        $this->validarLargo($v['nombre'], self::LARGO_NOMBRE_NIVEL, $etiqueta . ': el nombre');
        $this->validarLargo($v['descripcion'], self::LARGO_DESCRIPCION_NIVEL, $etiqueta . ': la descripción');
        $porcentaje = isset($nivel['porcentaje']) ? str_replace(',', '.', trim((string) $nivel['porcentaje'])) : '';
        if (!is_numeric($porcentaje) || $porcentaje < 0 || $porcentaje > 100) {
            throw new WarningException($etiqueta . ': el porcentaje debe estar entre 0 y 100.');
        }
        $v['porcentaje'] = (float) $porcentaje;
        $v['rango_minimo'] = $this->porcentajeNivel($nivel, 'rango_minimo', $etiqueta . ': el rango "desde"');
        $v['rango_maximo'] = $this->porcentajeNivel($nivel, 'rango_maximo', $etiqueta . ': el rango "hasta"');
        if ($v['rango_minimo'] > $v['rango_maximo']) {
            throw new WarningException($etiqueta . ': el rango "desde" no puede ser mayor que "hasta".');
        }
        $v['letra'] = strtoupper(trim(isset($nivel['letra']) ? (string) $nivel['letra'] : ''));
        if (!preg_match('/^[A-Z]$/', $v['letra'])) {
            throw new WarningException($etiqueta . ': ingrese una letra (A-Z) para la campana de Gauss.');
        }
        if (!preg_match('/^[0-9A-F]{6}$/', $v['color'])) {
            throw new WarningException($etiqueta . ': seleccione un color válido.');
        }
        return $v;
    }

    private function porcentajeNivel(array $nivel, $campo, $etiqueta)
    {
        $valor = isset($nivel[$campo]) ? str_replace(',', '.', trim((string) $nivel[$campo])) : '';
        if (!is_numeric($valor) || $valor < 0 || $valor > 100) {
            throw new WarningException($etiqueta . ' debe estar entre 0 y 100.');
        }
        return round((float) $valor, 2);
    }

    /* Apoyo ------------------------------------------------------------------------------------------------- */

    private function armarDetalle(array $contexto, $evaluacionId)
    {
        $evaluacion = EvaluacionFuncion::create()->obtener((int) $evaluacionId)[0];
        $periodo = $this->periodoDeEvaluacion($evaluacion);
        $periodoAbierto = $periodo !== null && (int) $periodo['estado'] === 1;
        $finalizada = $evaluacion['estado'] === 'FINALIZADA';
        $calibrada = $evaluacion['calibracion_estado'] === self::CALIBRADA;
        return [
            'evaluacion' => $evaluacion,
            'funciones' => (array) EvaluacionFuncion::create()->obtenerDetalle($evaluacion['id']),
            'escala' => $this->listarEscala(),
            'historial' => (array) EvaluacionFuncion::create()->historialUsuario($evaluacion['usuario_id']),
            'editable' => $periodoAbierto && !$finalizada,
            'puedeReabrir' => $periodoAbierto && $contexto['administracion'] && $finalizada && !$calibrada,
            // puede: Talento Humano calibra (o recalibra) mientras el periodo esta abierto
            'calibracion' => [
                'calibrada' => $calibrada,
                'puede' => $periodoAbierto && $finalizada && $contexto['calibracion'],
                'obligatoria' => $this->calibracionObligatoria(),
            ],
            'auditoria' => $contexto['administracion'] || $contexto['calibracion'] || (int) $evaluacion['lider_id'] === $contexto['personaId']
                ? $this->auditoria($evaluacion['id']) : null,
        ];
    }

    /* Apoyo de la calibracion --------------------------------------------------------------------------------- */

    private function obtenerParaCalibrar(array $contexto, $evaluacionId)
    {
        if (!$contexto['calibracion']) {
            throw new WarningException('Solo Talento Humano calibra la evaluación de funciones.');
        }
        $evaluacion = $this->obtenerConAcceso($contexto, $evaluacionId);
        $this->validarPeriodoEditable($this->periodoDeEvaluacion($evaluacion));
        return $evaluacion;
    }

    private function funcionesPorId($evaluacionId)
    {
        $funciones = [];
        foreach ((array) EvaluacionFuncion::create()->obtenerDetalle($evaluacionId) as $funcion) {
            $funciones[(int) $funcion['id']] = $funcion;
        }
        return $funciones;
    }

    /** Todas las funciones con un nivel de la escala; el sustento es obligatorio si el nivel cambia respecto del lider. */
    private function validarCalibraciones(array $funciones, array $calibraciones)
    {
        $niveles = array_map('intval', array_column($this->listarEscala(), 'valor'));
        $valores = [];
        foreach ($calibraciones as $calibracion) {
            $id = isset($calibracion['id']) ? (int) $calibracion['id'] : 0;
            if (!isset($funciones[$id])) {
                throw new WarningException('Las funciones de la evaluación cambiaron. Ciérrela y vuelva a abrirla.');
            }
            $funcion = $funciones[$id];
            $valor = isset($calibracion['valor']) && $calibracion['valor'] !== '' ? (int) $calibracion['valor'] : null;
            if ($valor === null || !in_array($valor, $niveles, true)) {
                throw new WarningException('Elija el nivel calibrado de la función ' . $funcion['orden'] . '.');
            }
            $comentario = $this->textoLargo(isset($calibracion['comentario']) ? $calibracion['comentario'] : '');
            $this->validarLargo($comentario, self::LARGO_COMENTARIO_FUNCION, 'El sustento de "' . $funcion['descripcion'] . '"');
            if ($valor !== (int) $funcion['valor'] && $comentario === '') {
                throw new WarningException('Sustente el ajuste de "' . $funcion['descripcion'] . '" (el líder la calificó con otro nivel).');
            }
            $valores[$id] = ['valor' => $valor, 'comentario' => $comentario === '' ? null : $comentario];
        }
        if (count($valores) !== count($funciones)) {
            throw new WarningException('Calibre todas las funciones.');
        }
        return $valores;
    }

    /**
     * Cambios de la calibracion respecto de lo vigente: la calibracion anterior o, la primera vez, la calificacion del
     * lider (solo las funciones que se ajustan).
     */
    private function cambiosCalibracion(array $evaluacion, array $funciones, array $valores, $comentario)
    {
        $texto = $this->textoNivel();
        $calibrada = $evaluacion['calibracion_estado'] !== null;
        $cambios = [];
        foreach ($valores as $id => $nuevo) {
            $f = $funciones[$id];
            $anterior = $calibrada ? $f['valor_calibrado'] : $f['valor'];
            if ((int) $anterior !== $nuevo['valor']) {
                $cambios[] = ['funcion' => $f['descripcion'], 'campo' => 'CALIBRACION', 'anterior' => $texto($anterior), 'nuevo' => $texto($nuevo['valor'])];
            }
            if ((string) $f['comentario_calibracion'] !== (string) $nuevo['comentario']) {
                $cambios[] = ['funcion' => $f['descripcion'], 'campo' => 'COMENTARIO_CALIBRACION', 'anterior' => $f['comentario_calibracion'], 'nuevo' => $nuevo['comentario']];
            }
        }
        if ((string) $evaluacion['calibracion_comentario'] !== (string) $comentario) {
            $cambios[] = ['funcion' => null, 'campo' => 'COMENTARIO_GENERAL_CALIBRACION', 'anterior' => $evaluacion['calibracion_comentario'], 'nuevo' => $comentario];
        }
        return $cambios;
    }

    /** FUNCIONES_CALIBRACION_OBLIGATORIA = 1: la evaluación cuenta como finalizada recién cuando se calibra (también en Mi evaluación). */
    public function calibracionObligatoria()
    {
        return (int) ParametroSistema::create()->obtenerValor(self::PARAMETRO_CALIBRACION_OBLIGATORIA, '0') === 1;
    }

    /** Calibracion de una fila del listado, para el Excel. */
    private function textoCalibracion(array $c)
    {
        if ($c['calibracion_estado'] === self::CALIBRADA) {
            $ajustadas = (int) $c['ajustadas'];
            return 'Calibrada ' . $c['fecha_calibracion'] . ($ajustadas > 0 ? ' (' . $ajustadas . ($ajustadas === 1 ? ' función ajustada)' : ' funciones ajustadas)') : ' (sin ajustes)');
        }
        return $c['estado_evaluacion'] === 'FINALIZADA' ? 'Por calibrar' : '';
    }

    /* Auditoria --------------------------------------------------------------------------------------------- */

    /**
     * Registra la accion sobre la evaluacion. $evaluacion es la evaluacion antes de la accion (estado y porcentaje
     * anteriores); $cambios: [['funcion', 'campo', 'anterior', 'nuevo'], ...].
     */
    private function auditar(array $contexto, array $evaluacion, $accion, $detalle, $origen, $usuarioId, array $cambios = [])
    {
        $respuesta = EvaluacionFuncion::create()->registrarAuditoria($evaluacion['id'], $accion, $detalle === null ? null : mb_substr($detalle, 0, 500),
            $evaluacion['estado'], $evaluacion['porcentaje'], $this->rolAuditoria($contexto, $evaluacion), $origen, $this->ipCliente(), $usuarioId);
        $auditoriaId = ObjectUtil::isEmpty($respuesta) ? null : $respuesta[0]['vout_id'];
        if (empty($auditoriaId)) {
            return;
        }
        foreach ($cambios as $c) {
            EvaluacionFuncion::create()->registrarAuditoriaDetalle($auditoriaId, $c['funcion'], $c['campo'], $c['anterior'], $c['nuevo']);
        }
    }

    /** Calificaciones y comentarios que cambian al guardar: [['funcion', 'campo', 'anterior', 'nuevo'], ...]. */
    private function cambios(array $evaluacion, array $valores, $comentario)
    {
        $texto = $this->textoNivel();
        $cambios = [];
        foreach ((array) EvaluacionFuncion::create()->obtenerDetalle($evaluacion['id']) as $f) {
            if (!isset($valores[(int) $f['id']])) {
                continue;
            }
            $nuevo = $valores[(int) $f['id']];
            $anterior = $f['valor'] === null || $f['valor'] === '' ? null : (int) $f['valor'];
            if ($anterior !== $nuevo['valor']) {
                $cambios[] = ['funcion' => $f['descripcion'], 'campo' => 'CALIFICACION', 'anterior' => $texto($anterior), 'nuevo' => $texto($nuevo['valor'])];
            }
            if ((string) $f['comentario'] !== (string) $nuevo['comentario']) {
                $cambios[] = ['funcion' => $f['descripcion'], 'campo' => 'COMENTARIO', 'anterior' => $f['comentario'], 'nuevo' => $nuevo['comentario']];
            }
        }
        if ((string) $evaluacion['comentario'] !== (string) $comentario) {
            $cambios[] = ['funcion' => null, 'campo' => 'COMENTARIO_GENERAL', 'anterior' => $evaluacion['comentario'], 'nuevo' => $comentario];
        }
        return $cambios;
    }

    /** Funcion que convierte un nivel de la escala en su texto para la auditoria ("4 · Excede expectativas (80%)"). */
    private function textoNivel()
    {
        $nombres = [];
        foreach ($this->listarEscala() as $nivel) {
            $nombres[(int) $nivel['valor']] = $nivel['valor'] . ' · ' . $nivel['nombre'] . ' (' . (float) $nivel['porcentaje'] . '%)';
        }
        return function ($valor) use ($nombres) {
            return $valor === null || $valor === '' ? null : (isset($nombres[(int) $valor]) ? $nombres[(int) $valor] : (string) $valor);
        };
    }

    /** Bitacora de la evaluacion con los cambios de cada accion y los textos para mostrar. */
    private function auditoria($evaluacionId)
    {
        $detalles = [];
        foreach ((array) EvaluacionFuncion::create()->listarAuditoriaDetalle($evaluacionId) as $d) {
            $d['campo_nombre'] = isset(self::CAMPOS_AUDITORIA[$d['campo']]) ? self::CAMPOS_AUDITORIA[$d['campo']] : $d['campo'];
            $detalles[(int) $d['evaluacion_funcion_auditoria_id']][] = $d;
        }
        return array_map(function ($a) use ($detalles) {
            return array_merge($a, [
                'accion_nombre' => $this->nombreAccion($a['accion']),
                'rol_nombre' => $this->nombreRol($a['rol']),
                'origen_nombre' => $this->nombreOrigen($a['origen']),
                'cambios' => isset($detalles[(int) $a['id']]) ? $detalles[(int) $a['id']] : [],
            ]);
        }, (array) EvaluacionFuncion::create()->listarAuditoria($evaluacionId));
    }

    /** Lider directo, Talento Humano (administracion) o consulta (jefatura, gerencia del area o gerente general). */
    private function rolAuditoria(array $contexto, array $evaluacion)
    {
        if ((int) $evaluacion['lider_id'] === $contexto['personaId']) {
            return 'LIDER';
        }
        return $contexto['administracion'] || $contexto['calibracion'] ? 'TALENTO_HUMANO' : 'CONSULTA';
    }

    private function ipCliente()
    {
        $ip = !empty($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0])
            : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null);
        return $ip === null ? null : substr($ip, 0, 45);
    }

    private function nombreAccion($accion)
    {
        return isset(self::ACCIONES_AUDITORIA[$accion]) ? self::ACCIONES_AUDITORIA[$accion] : (string) $accion;
    }

    private function nombreRol($rol)
    {
        return isset(self::ROLES_AUDITORIA[$rol]) ? self::ROLES_AUDITORIA[$rol] : (string) $rol;
    }

    private function nombreOrigen($origen)
    {
        $nombres = ['EVALUACION' => 'Ev. Funciones', 'REPORTE' => 'Reportes', 'REG_PARTICIPANTES' => 'Reg. Participantes', 'MIGRACION' => 'Reconstruido'];
        return isset($nombres[$origen]) ? $nombres[$origen] : (string) $origen;
    }

    /**
     * Persona del usuario, si pertenece a un perfil de administracion de evaluaciones y si calibra (Talento Humano).
     * todos: ve a todos los participantes (administracion o calibracion); si no, solo a quienes lidera.
     */
    private function obtenerContexto($usuarioId)
    {
        $fila = EvaluacionFuncion::create()->obtenerContextoUsuario($usuarioId);
        if (ObjectUtil::isEmpty($fila) || empty($fila[0]['persona_id'])) {
            throw new WarningException('Su usuario no está asociado a un colaborador.');
        }
        $perfilesUsuario = array_filter(explode(',', (string) $fila[0]['perfiles']));
        $administracion = $this->tienePerfil($perfilesUsuario, ParametroSistema::EVALUACION_PERFILES_ADMINISTRACION);
        $calibracion = $this->tienePerfil($perfilesUsuario, self::PARAMETRO_CALIBRACION_PERFILES);
        return [
            'personaId' => (int) $fila[0]['persona_id'],
            'administracion' => $administracion,
            'calibracion' => $calibracion,
            'todos' => $administracion || $calibracion,
        ];
    }

    private function tienePerfil(array $perfilesUsuario, $parametro)
    {
        $perfiles = array_map('trim', explode(',', (string) ParametroSistema::create()->obtenerValor($parametro, '')));
        return count(array_intersect($perfilesUsuario, $perfiles)) > 0;
    }

    private function esGerenteGeneral($usuarioId)
    {
        $validacion = Reporte::create()->validarEsGerenteGeneral($usuarioId);
        return !ObjectUtil::isEmpty($validacion) && (int) $validacion[0]['es_gerente_general'] === 1;
    }

    /** Periodo pedido o, si no se indica: el abierto que evalua funciones, el abierto, o el mas reciente. */
    private function elegirPeriodo(array $periodos, $periodoId)
    {
        foreach ($periodos as $periodo) {
            if (!ObjectUtil::isEmpty($periodoId) && (int) $periodo['id'] === (int) $periodoId) {
                return $periodo;
            }
        }
        $candidatos = [
            function ($p) { return (int) $p['estado'] === 1 && (float) $p['peso_funciones'] > 0; },
            function ($p) { return (int) $p['estado'] === 1; },
        ];
        foreach ($candidatos as $condicion) {
            foreach ($periodos as $periodo) {
                if ($condicion($periodo)) {
                    return $periodo;
                }
            }
        }
        return empty($periodos) ? null : $periodos[0];
    }

    private function periodoDeEvaluacion(array $evaluacion)
    {
        foreach ((array) EvaluacionFuncion::create()->listarPeriodos() as $periodo) {
            if ((int) $periodo['id'] === (int) $evaluacion['periodo_id']) {
                return $periodo;
            }
        }
        return null;
    }

    /** Solo se califica en el periodo abierto y si las funciones forman parte de su composicion. */
    private function validarPeriodoEditable($periodo)
    {
        if ($periodo === null || (int) $periodo['estado'] !== 1) {
            throw new WarningException('Solo se evalúan funciones en el período abierto.');
        }
        if ((float) $periodo['peso_funciones'] <= 0) {
            throw new WarningException('El período ' . $periodo['anio'] . ' no evalúa funciones (peso 0%). '
                . 'Configúrelo en Configuración por período > Composición de los ejes.');
        }
    }

    private function buscarColaborador(array $contexto, $periodoId, $usuarioEvaluadoId)
    {
        foreach ((array) EvaluacionFuncion::create()->listarColaboradores($periodoId, $contexto['administracion'] ? null : $contexto['personaId']) as $c) {
            if ((int) $c['usuario_id'] === (int) $usuarioEvaluadoId) {
                return $c;
            }
        }
        throw new WarningException('El colaborador no es participante del período o no está a su cargo.');
    }

    private function obtenerConAcceso(array $contexto, $evaluacionId)
    {
        $evaluacion = ObjectUtil::isEmpty($evaluacionId) ? null : EvaluacionFuncion::create()->obtener((int) $evaluacionId);
        if (ObjectUtil::isEmpty($evaluacion)) {
            throw new WarningException('La evaluación no existe.');
        }
        if (!$contexto['todos'] && (int) $evaluacion[0]['lider_id'] !== $contexto['personaId']) {
            throw new WarningException('La evaluación no corresponde a un colaborador a su cargo.');
        }
        return $evaluacion[0];
    }

    /** Solo funciones de la evaluacion; nivel de la escala o vacio; comentario de hasta 500 caracteres. */
    private function validarCalificaciones($evaluacionId, array $calificaciones)
    {
        $funciones = $this->funcionesPorId($evaluacionId);
        $niveles = array_map('intval', array_column($this->listarEscala(), 'valor'));

        $valores = [];
        foreach ($calificaciones as $calificacion) {
            $id = isset($calificacion['id']) ? (int) $calificacion['id'] : 0;
            if (!isset($funciones[$id])) {
                throw new WarningException('Las funciones de la evaluación cambiaron. Ciérrela y vuelva a abrirla.');
            }
            $valor = isset($calificacion['valor']) && $calificacion['valor'] !== '' ? (int) $calificacion['valor'] : null;
            if ($valor !== null && !in_array($valor, $niveles, true)) {
                throw new WarningException('Calificación no válida en la función ' . $funciones[$id]['orden'] . '.');
            }
            $comentario = $this->textoLargo(isset($calificacion['comentario']) ? $calificacion['comentario'] : '');
            $this->validarLargo($comentario, self::LARGO_COMENTARIO_FUNCION, 'El comentario de "' . $funciones[$id]['descripcion'] . '"');
            $valores[$id] = ['valor' => $valor, 'comentario' => $comentario === '' ? null : $comentario];
        }
        return $valores;
    }

    private function resumir(array $colaboradores)
    {
        $resumen = array_fill_keys(self::ESTADOS, 0);
        $porcentajes = [];
        foreach ($colaboradores as $c) {
            $resumen[$c['estado_evaluacion']] = isset($resumen[$c['estado_evaluacion']]) ? $resumen[$c['estado_evaluacion']] + 1 : 1;
            if ($c['estado_evaluacion'] === 'FINALIZADA' && $c['porcentaje'] !== null) {
                $porcentajes[] = (float) $c['porcentaje'];
            }
        }
        $resumen['total'] = count($colaboradores);
        $resumen['promedio'] = empty($porcentajes) ? null : round(array_sum($porcentajes) / count($porcentajes), 2);
        $resumen['sinFunciones'] = count(array_filter($colaboradores, function ($c) {
            return empty($c['evaluacion_id']) && (int) $c['funciones_puesto'] === 0;
        }));
        // Calibracion de Talento Humano sobre las finalizadas
        $resumen['calibradas'] = count(array_filter($colaboradores, function ($c) {
            return $c['calibracion_estado'] === self::CALIBRADA;
        }));
        $resumen['porCalibrar'] = $resumen['FINALIZADA'] - $resumen['calibradas'];
        return $resumen;
    }

    private function nombreEstado($estado)
    {
        $nombres = ['SIN_INICIAR' => 'Sin iniciar', 'PENDIENTE' => 'Pendiente', 'EN_PROCESO' => 'En proceso', 'FINALIZADA' => 'Finalizada'];
        return isset($nombres[$estado]) ? $nombres[$estado] : (string) $estado;
    }

    private function numeroTexto($valor)
    {
        return (string) round((float) $valor, 2);
    }
}
