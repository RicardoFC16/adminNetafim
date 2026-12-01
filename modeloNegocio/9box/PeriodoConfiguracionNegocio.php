<?php

require_once __DIR__ . '/../../modelo/9box/PeriodoConfiguracion.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/PeriodoNegocio.php';
require_once __DIR__ . '/ReportesNegocio.php';
require_once __DIR__ . '/EvaluacionNegocio.php';
require_once __DIR__ . '/NineBoxNegocio.php';
require_once __DIR__ . '/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';

/**
 * Configuracion por periodo y matriz 9Box (Configuración > Configuración por período).
 *
 * Cada periodo guarda su propia configuracion, para que cambiarla no altere periodos anteriores:
 *   - ejes X (desempeño) e Y (potencial): nombre y cortes bajo / medio / alto, y cual va en vertical en la matriz;
 *   - composicion de cada eje: peso (%) y obligatoriedad de sus componentes (objetivos, funciones, competencias);
 *   - cuadrantes B1..B9: nombre, recomendacion, color y el ultimo conteo de colaboradores;
 *   - reglas: funcionalidades habilitadas (catalogo regla_periodo, ampliable).
 */
class PeriodoConfiguracionNegocio extends ModeloNegocioBase
{
    const EJES = ['X', 'Y'];
    const LARGO_NOMBRE_EJE = 80;
    const LARGO_DESCRIPCION_EJE = 300;
    const LARGO_TITULO_CUADRANTE = 80;
    const LARGO_RECOMENDACION = 300;

    /**
     * @return PeriodoConfiguracionNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /* Consulta ------------------------------------------------------------------ */

    /** Periodos (con modelo y estado de publicacion) y modelos de evaluacion disponibles. */
    public function obtenerPanel()
    {
        return [
            'periodos' => (array) Periodo::create()->obtenerPeriodos(),
            'modelos' => (array) Periodo::create()->obtenerModelosEvaluacion(),
        ];
    }

    /** Ejes, cuadrantes y reglas del periodo. */
    public function obtenerConfiguracion($periodoId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        return [
            'periodoId' => $periodoId,
            'ejes' => (array) PeriodoConfiguracion::create()->obtenerEjes($periodoId),
            'componentes' => (array) PeriodoConfiguracion::create()->obtenerComponentes($periodoId),
            'cuadrantes' => (array) PeriodoConfiguracion::create()->obtenerCuadrantes($periodoId),
            'reglas' => (array) PeriodoConfiguracion::create()->obtenerReglas($periodoId),
        ];
    }

    public function listarHistorial()
    {
        return PeriodoConfiguracion::create()->listarHistorial(50);
    }

    /* Cambios de configuracion ------------------------------------------------------ */

    /**
     * @param array $ejes [['eje' => 'X', 'nombre', 'descripcion', 'limite_medio', 'limite_alto', 'maximo'], ...]
     */
    public function guardarEjes($periodoId, $ejes, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $validados = [];
        foreach ((array) $ejes as $eje) {
            $validado = $this->validarEje($eje);
            $validados[$validado['eje']] = $validado;
        }
        if (count($validados) !== count(self::EJES)) {
            throw new WarningException('Complete la configuración de los dos ejes.');
        }

        foreach ($validados as $e) {
            PeriodoConfiguracion::create()->guardarEje($periodoId, $e['eje'], $e['nombre'], $e['descripcion'],
                $e['limite_medio'], $e['limite_alto'], $e['maximo']);
        }
        $this->registrar($periodoId, 'EJES', $this->describirEjes($validados), $usuarioId);
        return $this->obtenerConfiguracion($periodoId);
    }

    /**
     * Peso (%) y obligatoriedad de los componentes de cada eje. Los pesos de un eje suman 100.
     *
     * @param array $componentes [['id' => componente_id, 'peso' => 0..100, 'obligatorio' => 0|1], ...]
     */
    public function guardarComponentes($periodoId, $componentes, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $disponibles = [];
        foreach ((array) PeriodoConfiguracion::create()->obtenerComponentes($periodoId) as $componente) {
            $disponibles[(int) $componente['id']] = $componente;
        }

        $validados = [];
        $sumas = array_fill_keys(self::EJES, 0.0);
        foreach ((array) $componentes as $componente) {
            $id = isset($componente['id']) ? (int) $componente['id'] : 0;
            if (!isset($disponibles[$id])) {
                throw new WarningException('Componente no válido para el modelo del período.');
            }
            $peso = isset($componente['peso']) ? str_replace(',', '.', trim((string) $componente['peso'])) : '';
            if (!is_numeric($peso) || $peso < 0 || $peso > 100) {
                throw new WarningException($disponibles[$id]['nombre'] . ': el peso debe estar entre 0 y 100.');
            }
            $obligatorio = isset($componente['obligatorio']) && (string) $componente['obligatorio'] === '1' ? 1 : 0;
            $validados[$id] = ['peso' => (float) $peso, 'obligatorio' => $obligatorio];
            $sumas[$disponibles[$id]['eje']] += (float) $peso;
        }
        if (count($validados) !== count($disponibles)) {
            throw new WarningException('Indique el peso de todos los componentes.');
        }
        foreach ($sumas as $eje => $suma) {
            if (abs($suma - 100) > 0.001) {
                throw new WarningException('Los pesos del eje ' . $eje . ' deben sumar 100% (suman ' . $this->numero($suma) . '%).');
            }
        }

        $partes = [];
        foreach ($validados as $id => $v) {
            PeriodoConfiguracion::create()->guardarComponente($periodoId, $id, $v['peso'], $v['obligatorio']);
            if ($v['peso'] > 0) {
                $partes[] = $disponibles[$id]['eje'] . ' ' . $disponibles[$id]['nombre'] . ' ' . $this->numero($v['peso']) . '%'
                    . ($v['obligatorio'] ? '' : ' (opcional)');
            }
        }
        $this->registrar($periodoId, 'COMPOSICION', implode('; ', $partes), $usuarioId);
        return $this->obtenerConfiguracion($periodoId);
    }

    public function guardarCuadrante($periodoId, $codigo, $titulo, $recomendacion, $color, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $codigo = strtoupper(trim((string) $codigo));
        $titulo = $this->texto($titulo);
        $recomendacion = $this->texto($recomendacion);
        $color = strtoupper(ltrim(trim((string) $color), '#'));

        if (!preg_match('/^B[1-9]$/', $codigo)) {
            throw new WarningException('Cuadrante no válido.');
        }
        if ($titulo === '') {
            throw new WarningException('Ingrese el nombre del cuadrante.');
        }
        $this->validarLargo($titulo, self::LARGO_TITULO_CUADRANTE, 'El nombre');
        $this->validarLargo($recomendacion, self::LARGO_RECOMENDACION, 'La recomendación');
        if (!preg_match('/^[0-9A-F]{6}$/', $color)) {
            throw new WarningException('Seleccione un color válido.');
        }

        PeriodoConfiguracion::create()->guardarCuadrante($periodoId, $codigo, $titulo, $recomendacion === '' ? null : $recomendacion, $color);
        $this->registrar($periodoId, 'CUADRANTE', $codigo . ': ' . $titulo, $usuarioId);
        return $this->obtenerConfiguracion($periodoId);
    }

    public function guardarRegla($periodoId, $reglaId, $activo, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $regla = null;
        foreach ((array) PeriodoConfiguracion::create()->obtenerReglas($periodoId) as $candidata) {
            if ((int) $candidata['id'] === (int) $reglaId) {
                $regla = $candidata;
            }
        }
        if ($regla === null) {
            throw new WarningException('La regla no existe.');
        }

        $activo = $activo == 1 ? 1 : 0;
        PeriodoConfiguracion::create()->guardarRegla($periodoId, (int) $reglaId, $activo);
        $detalle = $regla['nombre'] . ($activo ? ': habilitada' : ': deshabilitada');
        $aviso = null;
        if ($regla['codigo'] === ResultadoEvaluacionNegocio::REGLA_COMPETENCIAS_OPERARIOS) {
            $aviso = $this->aplicarCompetenciasOperarios($periodoId, $activo);
            $detalle .= '. ' . $aviso;
        }
        $this->registrar($periodoId, 'REGLA', $detalle, $usuarioId);
        return array_merge($this->obtenerConfiguracion($periodoId), ['aviso' => $aviso]);
    }

    /**
     * Regla COMPETENCIAS_OPERARIOS: deshabilitada inactiva las evaluaciones de competencias de los operarios del periodo
     * (no las borra; las ya asignadas siguen activas) y habilitada reactiva las que inactivo la regla.
     *
     * @return string resumen para el usuario y el historial
     */
    private function aplicarCompetenciasOperarios($periodoId, $activo)
    {
        $r = PeriodoConfiguracion::create()->aplicarCompetenciasCategoria($periodoId, Configuraciones::KOPERATIVO, $activo,
            ResultadoEvaluacionNegocio::REGLA_COMPETENCIAS_OPERARIOS)[0];
        if ($activo) {
            // En un periodo cerrado vuelven cerradas con el periodo (sp_evaluacion_competencias_categoria_aplicar)
            $vigente = in_array((int) Periodo::create()->obtenerPeriodoXId($periodoId)[0]['estado'],
                [EvaluacionNegocio::PERIODO_ABIERTO, EvaluacionNegocio::PERIODO_PROGRAMADO], true);
            return (int) $r['vout_cambiadas'] . ' evaluaciones de competencias de operarios '
                . ($vigente ? 'reactivadas' : 'habilitadas (quedan cerradas con el período)');
        }
        $texto = (int) $r['vout_cambiadas'] . ' evaluaciones de competencias de operarios inactivadas';
        return (int) $r['vout_con_asignaciones'] > 0
            ? $texto . '; ' . (int) $r['vout_con_asignaciones'] . ' siguen activas porque ya tienen evaluaciones asignadas'
            : $texto;
    }

    public function publicar($periodoId, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        PeriodoConfiguracion::create()->publicar($periodoId, $usuarioId);
        $this->registrar($periodoId, 'PUBLICADO', 'Configuración publicada', $usuarioId);
        return $this->obtenerPanel();
    }

    /**
     * Orientacion de la matriz del periodo: eje que va en vertical ('X' desempeño, como la matriz de Talento Humano, o
     * 'Y' potencial, la original). Solo cambia el dibujo de la matriz; la clasificacion es la misma.
     */
    public function guardarOrientacion($periodoId, $ejeVertical, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $ejeVertical = strtoupper(trim((string) $ejeVertical));
        if (!in_array($ejeVertical, self::EJES, true)) {
            throw new WarningException('Seleccione el eje que va en vertical.');
        }
        PeriodoConfiguracion::create()->guardarOrientacion($periodoId, $ejeVertical);
        $this->registrar($periodoId, 'MATRIZ', NineBoxNegocio::NOMBRES_EJE[$ejeVertical] . ' en el eje vertical', $usuarioId);
        return $this->obtenerConfiguracion($periodoId);
    }

    /**
     * Crea el periodo del año siguiente al ultimo registrado, como programado, con las mismas fechas
     * (un año despues), el mismo modelo y una copia de la configuracion del periodo origen.
     */
    public function duplicar($periodoOrigenId, $usuarioId)
    {
        $periodoOrigenId = $this->validarPeriodo($periodoOrigenId);
        $origen = Periodo::create()->obtenerPeriodoXId($periodoOrigenId)[0];

        $anio = $this->siguienteAnio();
        $inicio = $this->mismaFechaEnAnio($origen['fecha_inicio'], $anio);
        $fin = $this->mismaFechaEnAnio($origen['fecha_fin'], $anio);

        $respuesta = PeriodoNegocio::create()->guardarPeriodo($inicio, $fin, $usuarioId, null, $origen['modelo_evaluacion_id'], false);
        $nuevoId = (int) $respuesta[0]['vout_id'];

        // La copia del origen tiene prioridad sobre la configuracion que se tomo del periodo mas reciente.
        $this->reemplazarConfiguracion($nuevoId, $periodoOrigenId);
        $this->registrar($nuevoId, 'DUPLICADO', 'Copia de la configuración del período ' . $origen['anio'] . '-' . $origen['numero'], $usuarioId);

        return ['periodoId' => $nuevoId, 'panel' => $this->obtenerPanel()];
    }

    /**
     * Cuenta los colaboradores evaluados del periodo en cada cuadrante, con los cortes configurados
     * de sus ejes, y guarda el resultado (el calculo es costoso, por eso no se hace en cada carga).
     */
    public function actualizarConteo($periodoId, $usuarioId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $ejes = [];
        foreach ((array) PeriodoConfiguracion::create()->obtenerEjes($periodoId) as $eje) {
            $ejes[$eje['eje']] = $eje;
        }

        $totales = [];
        foreach ((array) PeriodoConfiguracion::create()->obtenerCuadrantes($periodoId) as $cuadrante) {
            $totales[$cuadrante['nivel_desempenio'] . '-' . $cuadrante['nivel_potencial']] = ['codigo' => $cuadrante['codigo'], 'total' => 0];
        }

        foreach (ReportesNegocio::create()->obtenerEjesNineBoxXPeriodo($periodoId) as $valores) {
            list($desempenio, $potencial) = $valores;
            $clave = $this->nivelEnEje($desempenio, $ejes['X']) . '-' . $this->nivelEnEje($potencial, $ejes['Y']);
            if (isset($totales[$clave])) {
                $totales[$clave]['total']++;
            }
        }

        foreach ($totales as $cuadrante) {
            PeriodoConfiguracion::create()->guardarConteoCuadrante($periodoId, $cuadrante['codigo'], $cuadrante['total']);
        }
        return $this->obtenerConfiguracion($periodoId);
    }

    /* Apoyo ---------------------------------------------------------------------------- */

    /** 1 bajo, 2 medio, 3 alto segun los cortes del eje (los valores sobre el maximo cuentan como alto). */
    private function nivelEnEje($valor, array $eje)
    {
        if ($valor >= $eje['limite_alto']) {
            return 3;
        }
        return $valor >= $eje['limite_medio'] ? 2 : 1;
    }

    private function validarEje($eje)
    {
        $e = [
            'eje' => strtoupper(trim((string) (isset($eje['eje']) ? $eje['eje'] : ''))),
            'nombre' => $this->texto(isset($eje['nombre']) ? $eje['nombre'] : ''),
            'descripcion' => $this->texto(isset($eje['descripcion']) ? $eje['descripcion'] : ''),
        ];
        if (!in_array($e['eje'], self::EJES, true)) {
            throw new WarningException('Eje no válido.');
        }
        $etiqueta = 'Eje ' . $e['eje'];
        if ($e['nombre'] === '') {
            throw new WarningException($etiqueta . ': ingrese el nombre.');
        }
        $this->validarLargo($e['nombre'], self::LARGO_NOMBRE_EJE, $etiqueta . ': el nombre');
        $this->validarLargo($e['descripcion'], self::LARGO_DESCRIPCION_EJE, $etiqueta . ': la descripción');

        foreach (['limite_medio', 'limite_alto', 'maximo'] as $campo) {
            $valor = isset($eje[$campo]) ? str_replace(',', '.', trim((string) $eje[$campo])) : '';
            if (!is_numeric($valor)) {
                throw new WarningException($etiqueta . ': ingrese valores numéricos en los cortes y el máximo.');
            }
            $e[$campo] = (float) $valor;
        }
        if (!(0 < $e['limite_medio'] && $e['limite_medio'] < $e['limite_alto'] && $e['limite_alto'] <= $e['maximo'])) {
            throw new WarningException($etiqueta . ': los cortes deben cumplir 0 < medio < alto ≤ máximo.');
        }
        $e['descripcion'] = $e['descripcion'] === '' ? null : $e['descripcion'];
        return $e;
    }

    private function describirEjes(array $ejes)
    {
        $partes = [];
        foreach ($ejes as $e) {
            $partes[] = $e['eje'] . ' ' . $e['nombre'] . ' (medio desde '
                . $this->numero($e['limite_medio']) . ', alto desde ' . $this->numero($e['limite_alto'])
                . ', máx. ' . $this->numero($e['maximo']) . ')';
        }
        return implode('; ', $partes);
    }

    private function reemplazarConfiguracion($periodoId, $origenId)
    {
        $origen = $this->obtenerConfiguracion($origenId);
        foreach ($origen['ejes'] as $e) {
            PeriodoConfiguracion::create()->guardarEje($periodoId, $e['eje'], $e['nombre'], $e['descripcion'],
                $e['limite_medio'], $e['limite_alto'], $e['maximo']);
            if (!empty($e['vertical'])) {
                PeriodoConfiguracion::create()->guardarOrientacion($periodoId, $e['eje']);
            }
        }
        PeriodoConfiguracion::create()->inicializarComponentes($periodoId, $origenId, true);
        foreach ($origen['cuadrantes'] as $c) {
            PeriodoConfiguracion::create()->guardarCuadrante($periodoId, $c['codigo'], $c['titulo'], $c['recomendacion'], $c['color']);
        }
        foreach ($origen['reglas'] as $r) {
            PeriodoConfiguracion::create()->guardarRegla($periodoId, $r['id'], $r['activo']);
        }
    }

    private function siguienteAnio()
    {
        $anio = (int) date('Y');
        foreach ((array) Periodo::create()->obtenerPeriodos() as $periodo) {
            $anio = max($anio, (int) $periodo['anio'] + 1);
        }
        return $anio;
    }

    /** Misma fecha (dd/mm) en otro año, en formato dd/mm/aaaa; el 29/02 pasa a 28/02 si el año no es bisiesto. */
    private function mismaFechaEnAnio($fecha, $anio)
    {
        $original = new DateTime($fecha);
        $diasDelMes = (int) (new DateTime($anio . '-' . $original->format('m') . '-01'))->format('t');
        $dia = min((int) $original->format('d'), $diasDelMes);
        return sprintf('%02d/%s/%d', $dia, $original->format('m'), $anio);
    }

    private function validarPeriodo($periodoId)
    {
        $periodo = ObjectUtil::isEmpty($periodoId) ? null : Periodo::create()->obtenerPeriodoXId((int) $periodoId);
        if (ObjectUtil::isEmpty($periodo) || !in_array((int) $periodo[0]['estado'], [1, 3, 4], true)) {
            throw new WarningException('Seleccione un período válido.');
        }
        return (int) $periodoId;
    }

    private function registrar($periodoId, $accion, $detalle, $usuarioId)
    {
        PeriodoConfiguracion::create()->registrarHistorial($periodoId, $accion, mb_substr($detalle, 0, 500, 'UTF-8'), $usuarioId);
    }

    private function texto($valor)
    {
        return trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', (string) $valor));
    }

    private function validarLargo($valor, $maximo, $campo)
    {
        if (mb_strlen((string) $valor, 'UTF-8') > $maximo) {
            throw new WarningException($campo . ' no puede superar los ' . $maximo . ' caracteres.');
        }
    }

    private function numero($valor)
    {
        return rtrim(rtrim(number_format((float) $valor, 2, '.', ''), '0'), '.');
    }
}
