<?php

require_once __DIR__ . '/../../modelo/9box/Feedback.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';

/**
 * Preguntas de feedback: catalogo y preguntas elegidas para cada periodo.
 * Tipos: ABIERTA (texto libre), ESCALA (1 a 5 con estrellas) y OPCIONES (marcar una o varias opciones, con "Otras" de
 * texto libre si se permite).
 */
class FeedbackPreguntaNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    const TIPOS = ['ABIERTA', 'ESCALA', 'OPCIONES'];
    const LARGO_TEXTO = 300;
    const LARGO_AYUDA = 300;
    const LARGO_ETIQUETA = 60;
    const LARGO_OPCION = 150;
    const MINIMO_OPCIONES = 2;

    /**
     * @return FeedbackPreguntaNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /* Catalogo ------------------------------------------------------------------------------ */

    /** Catalogo de preguntas y periodos (con su cantidad de preguntas y si el feedback esta habilitado). */
    public function obtenerPanel()
    {
        return [
            'preguntas' => (array) Feedback::create()->listarPreguntas(),
            'periodos' => (array) Feedback::create()->listarPeriodos(),
        ];
    }

    /** @param array $opciones solo OPCIONES: textos de las opciones en orden */
    public function guardarPregunta($id, $texto, $tipo, $ayuda, $etiquetaMinima, $etiquetaMaxima, $opciones, $permiteOtra, $usuarioId)
    {
        $texto = $this->texto($texto);
        $tipo = strtoupper(trim((string) $tipo));
        $ayuda = $this->texto($ayuda);
        $etiquetaMinima = $this->texto($etiquetaMinima);
        $etiquetaMaxima = $this->texto($etiquetaMaxima);

        $this->validarRequerido($texto, 'Ingrese la pregunta.');
        $this->validarLargo($texto, self::LARGO_TEXTO, 'La pregunta');
        if (!in_array($tipo, self::TIPOS, true)) {
            throw new WarningException('Seleccione el tipo de pregunta.');
        }
        $this->validarLargo($ayuda, self::LARGO_AYUDA, 'El texto de ayuda');
        if ($tipo === 'ESCALA') {
            $this->validarLargo($etiquetaMinima, self::LARGO_ETIQUETA, 'La etiqueta del 1');
            $this->validarLargo($etiquetaMaxima, self::LARGO_ETIQUETA, 'La etiqueta del 5');
        } else {
            $etiquetaMinima = '';
            $etiquetaMaxima = '';
        }
        $opciones = $tipo === 'OPCIONES' ? $this->validarOpciones((array) $opciones) : [];

        $respuesta = Feedback::create()->guardarPregunta(
            ObjectUtil::isEmpty($id) ? null : (int) $id,
            $texto,
            $tipo,
            $ayuda === '' ? null : $ayuda,
            $etiquetaMinima === '' ? null : $etiquetaMinima,
            $etiquetaMaxima === '' ? null : $etiquetaMaxima,
            empty($opciones) ? null : implode("\n", $opciones),
            $tipo === 'OPCIONES' && $permiteOtra ? 1 : 0,
            $usuarioId
        );
        return $this->validarRespuesta($respuesta);
    }

    /** Opciones sin vacias ni repetidas (sin distinguir mayusculas); "Otras" se agrega aparte. */
    private function validarOpciones(array $opciones)
    {
        $limpias = [];
        foreach ($opciones as $opcion) {
            $opcion = $this->texto(str_replace(["\r", "\n"], ' ', (string) $opcion));
            if ($opcion === '') {
                continue;
            }
            $this->validarLargo($opcion, self::LARGO_OPCION, 'La opción "' . mb_substr($opcion, 0, 30) . '"');
            $clave = mb_strtolower($opcion);
            if ($clave === 'otras' || preg_match('/^otras\s*:/u', $clave)) {
                throw new WarningException('No agregue "Otras" como opción: marque "Permitir Otras con texto libre".');
            }
            if (isset($limpias[$clave])) {
                throw new WarningException('La opción "' . $opcion . '" está repetida.');
            }
            $limpias[$clave] = $opcion;
        }
        if (count($limpias) < self::MINIMO_OPCIONES) {
            throw new WarningException('Ingrese al menos ' . self::MINIMO_OPCIONES . ' opciones.');
        }
        return array_values($limpias);
    }

    public function cambiarEstadoPregunta($id, $estado, $usuarioId)
    {
        $estado = (int) $estado;
        if (!in_array($estado, [0, 1, 2], true)) {
            throw new WarningException('Estado no válido.');
        }
        return $this->validarRespuesta(Feedback::create()->cambiarEstadoPregunta((int) $id, $estado, $usuarioId));
    }

    /* Preguntas del periodo ----------------------------------------------------------------------- */

    public function listarPreguntasPeriodo($periodoId)
    {
        return Feedback::create()->listarPreguntasPeriodo($this->validarPeriodo($periodoId));
    }

    public function agregarPreguntaPeriodo($periodoId, $preguntaId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $this->validarRespuesta(Feedback::create()->agregarPreguntaPeriodo($periodoId, (int) $preguntaId));
        return $this->listarPreguntasPeriodo($periodoId);
    }

    public function quitarPreguntaPeriodo($periodoId, $preguntaId)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $this->validarRespuesta(Feedback::create()->quitarPreguntaPeriodo($periodoId, (int) $preguntaId));
        return $this->listarPreguntasPeriodo($periodoId);
    }

    /** @param array $preguntas ids de las preguntas en el nuevo orden */
    public function ordenarPreguntasPeriodo($periodoId, $preguntas)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        $ids = array_values(array_filter(array_map('intval', (array) $preguntas), function ($id) {
            return $id > 0;
        }));
        if (empty($ids)) {
            throw new WarningException('No hay preguntas para ordenar.');
        }
        Feedback::create()->ordenarPreguntasPeriodo($periodoId, implode(',', $ids));
        return $this->listarPreguntasPeriodo($periodoId);
    }

    public function marcarObligatoria($periodoId, $preguntaId, $obligatoria)
    {
        $periodoId = $this->validarPeriodo($periodoId);
        Feedback::create()->marcarObligatoria($periodoId, (int) $preguntaId, $obligatoria == 1 ? 1 : 0);
        return $this->listarPreguntasPeriodo($periodoId);
    }

    private function validarPeriodo($periodoId)
    {
        foreach ((array) Feedback::create()->listarPeriodos() as $periodo) {
            if ((int) $periodo['id'] === (int) $periodoId) {
                return (int) $periodoId;
            }
        }
        throw new WarningException('Seleccione un período válido.');
    }
}
