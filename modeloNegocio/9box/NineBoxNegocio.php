<?php

require_once __DIR__ . '/../../modelo/9box/PeriodoConfiguracion.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

/**
 * Clasificacion en la matriz 9Box segun la configuracion del periodo (Configuración por período):
 * cortes de los ejes, nombre, recomendacion y color de cada cuadrante.
 * Reemplaza a los valores fijos que tenian los reportes; todos los reportes clasifican por aqui.
 *
 * Orientacion (periodo.matriz_eje_vertical): eje que va en vertical al dibujar la matriz. 'X' = desempeño en vertical
 * y potencial en horizontal (matriz de Talento Humano, desde 2026); 'Y' = potencial en vertical (matriz original).
 * Solo cambia el dibujo (matriz(), pantallas y PDF): la clasificacion es la misma.
 */
class NineBoxNegocio extends ModeloNegocioBase
{
    const NIVELES = [1 => 'Bajo', 2 => 'Medio', 3 => 'Alto'];
    const NOMBRES_EJE = ['X' => 'Desempeño', 'Y' => 'Potencial'];

    /** Configuracion leida por periodo, para no consultarla en cada fila de un reporte. */
    private static $configuraciones = [];

    /**
     * @return NineBoxNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /**
     * Cuadrante del 9Box para los valores de desempeño (eje X) y potencial (eje Y).
     *
     * @param int|null $periodoId periodo cuya configuracion se usa; si es null, el periodo abierto
     * @return stdClass codigo (B1..B9), titulo, recomendacion, color (hex sin #), nivelDesempenio y nivelPotencial (1..3)
     */
    public function clasificar($desempenio, $potencial, $periodoId = null)
    {
        $configuracion = $this->obtenerConfiguracion($periodoId);
        $ejeX = $configuracion['ejes']['X'];
        $ejeY = $configuracion['ejes']['Y'];

        if ($potencial === null || $potencial === '') {
            // Sin potencial (operarios sin evaluacion de competencias en el periodo): no se ubica en la matriz
            throw new WarningException('El colaborador no se ubica en la matriz 9Box: no tiene evaluación de competencias en el período.');
        }
        if (!is_numeric($desempenio) || $desempenio < 0 || $desempenio > $ejeX['maximo']) {
            throw new WarningException("Los valores especificados no son válidos");
        }
        $nivelDesempenio = $this->nivel((float) $desempenio, $ejeX);
        $nivelPotencial = $this->nivel((float) $potencial, $ejeY);
        $cuadrante = $configuracion['cuadrantes'][$nivelDesempenio . '-' . $nivelPotencial];

        $resultado = new stdClass();
        $resultado->codigo = $cuadrante['codigo'];
        $resultado->titulo = $cuadrante['titulo'];
        $resultado->recomendacion = (string) $cuadrante['recomendacion'];
        $resultado->color = $cuadrante['color'];
        $resultado->nivelDesempenio = $nivelDesempenio;
        $resultado->nivelPotencial = $nivelPotencial;
        return $resultado;
    }

    /** Recomendaciones de los cuadrantes indexadas por codigo (B1..B9). */
    public function obtenerRecomendaciones($periodoId = null)
    {
        $recomendaciones = [];
        foreach ($this->obtenerConfiguracion($periodoId)['cuadrantes'] as $cuadrante) {
            $recomendaciones[$cuadrante['codigo']] = (string) $cuadrante['recomendacion'];
        }
        return $recomendaciones;
    }

    /**
     * Ejes ['X' => ..., 'Y' => ...], cuadrantes ['desempeño-potencial' => ...] y eje en vertical ('X' o 'Y') del periodo.
     */
    public function obtenerConfiguracion($periodoId = null)
    {
        $periodoId = $this->resolverPeriodo($periodoId);
        if (!isset(self::$configuraciones[$periodoId])) {
            $ejes = [];
            $vertical = 'Y';
            foreach ((array) PeriodoConfiguracion::create()->obtenerEjes($periodoId) as $eje) {
                $ejes[$eje['eje']] = $eje;
                if (!empty($eje['vertical'])) {
                    $vertical = $eje['eje'];
                }
            }
            $cuadrantes = [];
            foreach ((array) PeriodoConfiguracion::create()->obtenerCuadrantes($periodoId) as $cuadrante) {
                $cuadrantes[$cuadrante['nivel_desempenio'] . '-' . $cuadrante['nivel_potencial']] = $cuadrante;
            }
            if (!isset($ejes['X'], $ejes['Y']) || count($cuadrantes) !== 9) {
                throw new WarningException('Configure los ejes y cuadrantes del 9Box del período en Configuración por período.');
            }
            self::$configuraciones[$periodoId] = ['ejes' => $ejes, 'cuadrantes' => $cuadrantes, 'vertical' => $vertical];
        }
        return self::$configuraciones[$periodoId];
    }

    /**
     * Matriz del periodo lista para dibujar segun su orientacion (pantallas de reportes y PDF).
     *
     * @return array vertical / horizontal (eje de periodo_eje con nombre, cortes y maximo), filas de arriba hacia abajo:
     *               [['nivel' => 3, 'celdas' => [['nivel' => 1, 'cuadrante' => [...]], ...]], ...] (nivel de la fila en
     *               el eje vertical y de cada celda en el horizontal), y ejes y cuadrantes como los devuelve la configuracion
     */
    public function matriz($periodoId = null)
    {
        $configuracion = $this->obtenerConfiguracion($periodoId);
        $vertical = $configuracion['vertical'];
        $horizontal = $vertical === 'X' ? 'Y' : 'X';
        $filas = [];
        foreach ([3, 2, 1] as $nivelVertical) {
            $celdas = [];
            foreach ([1, 2, 3] as $nivelHorizontal) {
                $niveles = [$vertical => $nivelVertical, $horizontal => $nivelHorizontal];
                $celdas[] = ['nivel' => $nivelHorizontal, 'cuadrante' => $configuracion['cuadrantes'][$niveles['X'] . '-' . $niveles['Y']]];
            }
            $filas[] = ['nivel' => $nivelVertical, 'celdas' => $celdas];
        }
        return [
            'vertical' => $configuracion['ejes'][$vertical],
            'horizontal' => $configuracion['ejes'][$horizontal],
            'filas' => $filas,
            'ejes' => array_values($configuracion['ejes']),
            'cuadrantes' => array_values($configuracion['cuadrantes']),
        ];
    }

    /** Titulo del cuadrante con su numero, como la matriz de Talento Humano: "6. Profesional Alto". */
    public function etiqueta(array $cuadrante)
    {
        return ltrim((string) $cuadrante['codigo'], 'Bb') . '. ' . $cuadrante['titulo'];
    }

    /** 1 bajo, 2 medio, 3 alto segun los cortes del eje. */
    private function nivel($valor, array $eje)
    {
        if ($valor >= $eje['limite_alto']) {
            return 3;
        }
        return $valor >= $eje['limite_medio'] ? 2 : 1;
    }

    /** El periodo indicado o, si es null, el periodo abierto. */
    public function resolverPeriodo($periodoId)
    {
        return ObjectUtil::isEmpty($periodoId) ? $this->periodoAbierto() : (int) $periodoId;
    }

    private function periodoAbierto()
    {
        foreach ((array) Periodo::create()->obtenerPeriodos() as $periodo) {
            if ((int) $periodo['estado'] === 1) {
                return (int) $periodo['id'];
            }
        }
        throw new WarningException('No hay un período abierto para clasificar la matriz 9Box.');
    }
}
