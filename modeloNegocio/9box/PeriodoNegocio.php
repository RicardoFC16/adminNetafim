<?php

require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../../modelo/9box/PeriodoConfiguracion.php';
//require_once __DIR__ . '/../../modelo/9box/SuccessPlaning.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../modelo/9box/Educacion.php';
require_once __DIR__ . '/../../modelo/9box/Proceso.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modelo/9box/Anio.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';

/**
 * Description of PedidoNegocio
 *
 * @author imagina014
 */
class PeriodoNegocio extends ModeloNegocioBase {

    /**
     * 
     * @return PeriodoNegocio
     */
    static function create() {
        return parent::create();
    }

    /**
     * Crea o edita un periodo. Al crearlo copia la configuracion (ejes, cuadrantes y reglas) del periodo
     * mas reciente y registra el cambio en el historial.
     *
     * @param bool $abrir al crear: true = queda abierto y cierra el abierto actual; false = queda programado
     */
    public function guardarPeriodo($fecha_inicio, $fecha_fin, $usuarioId, $id, $modeloEvaluacionId, $abrir = true) {
        $inicio = DateTime::createFromFormat('!d/m/Y', (string) $fecha_inicio);
        $fin = DateTime::createFromFormat('!d/m/Y', (string) $fecha_fin);
        if ($inicio === false || $inicio->format('d/m/Y') !== $fecha_inicio) {
            throw new WarningException('Ingrese una fecha de inicio válida (dd/mm/aaaa).');
        }
        if ($fin === false || $fin->format('d/m/Y') !== $fecha_fin) {
            throw new WarningException('Ingrese una fecha de fin válida (dd/mm/aaaa).');
        }
        if ($inicio >= $fin) {
            throw new WarningException('La fecha de inicio debe ser anterior a la fecha de fin.');
        }
        if ($inicio->format('Y') !== $fin->format('Y')) {
            throw new WarningException('Las fechas de inicio y fin deben ser del mismo año.');
        }

        $modeloEvaluacionId = (int) $modeloEvaluacionId;
        $modelos = array_map('intval', array_column((array) Periodo::create()->obtenerModelosEvaluacion(), 'id'));
        if (!in_array($modeloEvaluacionId, $modelos, true)) {
            throw new WarningException('Seleccione el modelo de evaluación del periodo.');
        }

        $anio = $inicio->format('Y');
        $id = ObjectUtil::isEmpty($id) ? null : (int) $id;
        if ($id !== null) {
            $periodo = Periodo::create()->obtenerPeriodoXId($id);
            if (ObjectUtil::isEmpty($periodo) || $periodo[0]['estado'] == 2) {
                throw new WarningException('El periodo no existe o fue eliminado.');
            }
            if ($periodo[0]['anio'] != $anio) {
                throw new WarningException('No se puede cambiar el año del periodo ' . $periodo[0]['anio'] . '.');
            }
            if ((int) $periodo[0]['modelo_evaluacion_id'] !== $modeloEvaluacionId) {
                $detalle = $this->describirDependencias($id);
                if ($detalle !== '') {
                    throw new WarningException('No se puede cambiar el modelo de evaluación: el periodo ya tiene ' . $detalle . '.');
                }
            }
        }

        //validar anio
        $respuestaAnio = Anio::create()->obtenerAnioXDescripcion($anio);
        $anioId = ObjectUtil::isEmpty($respuestaAnio) ? null : $respuestaAnio[0]['id'];
        if (ObjectUtil::isEmpty($anioId)) {
            $respuestaAgregarAnio = Anio::create()->agregarAnio($anio);
            $anioId = $respuestaAgregarAnio[0]['id'];
        }

        //validar que el rango no se cruce con otro periodo abierto o cerrado
        $respuestaValidar = Periodo::create()->validarRangoFecha($anioId, $inicio->format('Y-m-d'), $fin->format('Y-m-d'), $id);
        if ($respuestaValidar[0]['vout_existe'] * 1 > 0) {
            throw new WarningException('Las fechas se cruzan con otro periodo.');
        }
        $periodoReferenciaId = $this->obtenerPeriodoMasReciente();
        $respuesta = Periodo::create()->guardarPeriodo($anioId, $inicio->format('Y-m-d'), $fin->format('Y-m-d'),
            $usuarioId, $id, $modeloEvaluacionId, $abrir);
        $periodoId = (int) $respuesta[0]['vout_id'];

        $detalle = 'Vigencia ' . $fecha_inicio . ' - ' . $fecha_fin . '; modelo: ' . $this->describirModelo($modeloEvaluacionId);
        if ($id === null) {
            PeriodoConfiguracion::create()->inicializar($periodoId, $periodoReferenciaId);
            PeriodoConfiguracion::create()->inicializarComponentes($periodoId, $periodoReferenciaId, false);
            $detalle .= $abrir ? '; abierto' : '; programado';
        } elseif ((int) $periodo[0]['modelo_evaluacion_id'] !== $modeloEvaluacionId) {
            // Otro modelo: la composicion de los ejes vuelve a la del nuevo modelo
            PeriodoConfiguracion::create()->inicializarComponentes($periodoId, null, true);
        }
        PeriodoConfiguracion::create()->registrarHistorial($periodoId, $id === null ? 'CREADO' : 'EDITADO', $detalle, $usuarioId);
        // Abrir un periodo cierra el anterior: su escala de competencias queda fijada y sus evaluaciones, cerradas
        Periodo::create()->fijarEscalaCompetencias();
        Periodo::create()->sincronizarEvaluaciones();
        return $respuesta;
    }

    /** Id del periodo mas reciente (abierto, cerrado o programado), o null si no hay. */
    private function obtenerPeriodoMasReciente() {
        $periodos = Periodo::create()->obtenerPeriodos();
        return ObjectUtil::isEmpty($periodos) ? null : (int) $periodos[0]['id'];
    }

    private function describirModelo($modeloEvaluacionId) {
        foreach ((array) Periodo::create()->obtenerModelosEvaluacion() as $modelo) {
            if ((int) $modelo['id'] === (int) $modeloEvaluacionId) {
                return $modelo['descripcion'];
            }
        }
        return (string) $modeloEvaluacionId;
    }

    public function obtenerModelosEvaluacion() {
        return Periodo::create()->obtenerModelosEvaluacion();
    }

    public function obtenerModeloActivo() {
        return Periodo::create()->obtenerModeloActivo();
    }

    /**
     * Texto con lo registrado en el periodo (participantes, evaluaciones, objetivos); vacío si no tiene nada.
     */
    private function describirDependencias($idPeriodo) {
        $dependencias = Periodo::create()->obtenerDependencias($idPeriodo);
        $partes = [];
        if (!ObjectUtil::isEmpty($dependencias)) {
            $etiquetas = ['participantes' => 'participantes', 'evaluaciones' => 'evaluaciones asignadas', 'objetivos' => 'evaluaciones de objetivos',
                'funciones' => 'evaluaciones de funciones'];
            foreach ($etiquetas as $campo => $etiqueta) {
                if ($dependencias[0][$campo] > 0) {
                    $partes[] = $dependencias[0][$campo] . ' ' . $etiqueta;
                }
            }
        }
        return implode(', ', $partes);
    }

    public function obtenerPeriodoXAnio($anioId) {
        $respuesta = Periodo::create()->obtenerPeriodosXAnio($anioId);
        return $respuesta;
    }

    public function obtenerConfiguracionesPeriodo($idPeriodo) {
        $respuesta = Periodo::create()->obtenerPeriodoXId($idPeriodo);
        return $respuesta;
    }

    public function eliminarPeriodo($idPeriodo) {
        $periodo = Periodo::create()->obtenerPeriodoXId($idPeriodo);
        if (ObjectUtil::isEmpty($periodo) || $periodo[0]['estado'] == 2) {
            throw new WarningException('El periodo no existe o ya fue eliminado.');
        }
        if ($periodo[0]['estado'] == 1) {
            throw new WarningException('No se puede eliminar el periodo abierto. Primero active otro periodo.');
        }
        //validar si existen registros en el periodo (participantes, evaluaciones u objetivos)
        $detalle = $this->describirDependencias($idPeriodo);
        if ($detalle !== '') {
            throw new WarningException('No se puede eliminar: el periodo tiene ' . $detalle . '.');
        }
        Periodo::create()->eliminarPeriodo($idPeriodo);
        return [['vout_exito' => 1]];
    }

    /** Abre el periodo y cierra el abierto: las evaluaciones del cerrado se cierran y las del reabierto vuelven a estar activas. */
    public function activarPeriodo($idPeriodo) {
        $respuesta = Periodo::create()->activarPeriodo($idPeriodo);
        Periodo::create()->fijarEscalaCompetencias();
        Periodo::create()->sincronizarEvaluaciones();
        return $respuesta;
    }

    /**
     * Al cerrar el periodo su escala de competencias queda fijada (los resultados no cambian si se editan los niveles) y
     * sus evaluaciones activas se cierran.
     */
    public function desactivarPeriodo($idPeriodo) {
        $respuesta = Periodo::create()->desactivarPeriodo($idPeriodo);
        Periodo::create()->fijarEscalaCompetencias();
        Periodo::create()->sincronizarEvaluaciones();
        return $respuesta;
    }

    public function obtenerPeriodosActivos() {
        $respuesta = Periodo::create()->obtenerPeriodosActivos();
        return $respuesta;
    }
    public function obtenerPeriodoActivo() {
        $respuesta = Periodo::create()->obtenerPeriodosActivos();
        return $respuesta;
    }

    public function getAll() {
        $respuesta = Periodo::create()->getAll();
        return $respuesta;
    }

    public function obtenerPeriodos() {
        $respuesta = Periodo::create()->obtenerPeriodos();
        return $respuesta;
    }

}
