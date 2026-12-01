<?php

require_once __DIR__ . '/../../modelo/9box/Competencia.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PosicionEstrategicaNegocio.php';
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';

/**
 * Description of PedidoNegocio
 *
 * @author imagina014
 */
class CompetenciaNegocio extends ModeloNegocioBase
{
    /** Elementos del módulo que registran historial de cambios (competencia_historial.entidad). */
    const HISTORIAL_ENTIDADES = ['COMPETENCIA', 'NIVEL', 'CATEGORIA', 'PUESTO'];
    const HISTORIAL_TAMANIO_PAGINA = 10;
    const HISTORIAL_TAMANIO_MAXIMO = 100;

    /**
     * 
     * @return CompetenciaNegocio
     */
    static function create()
    {
        return parent::create();
    }

    public function guardarCompetencia($descripcion, $puntos, $usuarioId, $id,$definicion,$valor1,$valor2,$valor3,$valor4,$valor5)
    {
        $respuesta = Competencia::create()->guardarCompetencia($descripcion, $puntos, $usuarioId, $id,$definicion,$valor1,$valor2,$valor3,$valor4,$valor5);

        return $respuesta;
    }

    public function obtenerConfiguracionesCompetencia($idCompetencia)
    {
        $respuesta = Competencia::create()->obtenerCompetenciaXId($idCompetencia);
        return $respuesta;
    }

    /** $usuarioId: quien hace el cambio (queda en el historial de cambios). */
    public function eliminarCompetencia($idCompetencia, $usuarioId = null)
    {
        $respuesta = Competencia::create()->eliminarCompetencia($idCompetencia, $usuarioId);

        return $respuesta;
    }

    public function activarCompetencia($idCompetencia, $usuarioId = null)
    {
        $respuesta = Competencia::create()->activarCompetencia($idCompetencia, $usuarioId);
        return $respuesta;
    }

    public function desactivarCompetencia($idCompetencia, $usuarioId = null)
    {
        $respuesta = Competencia::create()->desactivarCompetencia($idCompetencia, $usuarioId);
        return $respuesta;
    }
    
    public function obtenerCompetencias()
    {
        $respuesta = Competencia::create()->obtenerCompetencias();
        return $respuesta;
    }

    /* ------------------------------------------------------------------
     * Diccionario de competencias, niveles y categorías de puesto (la categoría define el nivel)
     * ---------------------------------------------------------------- */

    /** Indicadores de la pantalla y catálogos de niveles y categorías. */
    public function obtenerResumen()
    {
        $resumen = Competencia::create()->obtenerResumen();
        return [
            'resumen' => ObjectUtil::isEmpty($resumen) ? null : $resumen[0],
            'niveles' => (array) Competencia::create()->listarNiveles(),
            'categorias' => (array) Competencia::create()->listarCategorias(),
            'jerarquias' => (array) Competencia::create()->listarJerarquias(),
        ];
    }

    public function listarDiccionario()
    {
        return Competencia::create()->listarDiccionario();
    }

    public function guardarDiccionario($id, $descripcion, $categoria, $definicion, $puntos, $valores, $usuarioId)
    {
        $descripcion = $this->texto($descripcion);
        $categoria = $this->texto($categoria);
        $definicion = $this->texto($definicion);
        if ($descripcion === '') {
            throw new WarningException('Ingrese el nombre de la competencia.');
        }
        $this->validarLargo($descripcion, 200, 'El nombre');
        $this->validarLargo($categoria, 80, 'El tipo de competencia');
        $this->validarLargo($definicion, 800, 'La definición');

        $valores = array_values((array) $valores);
        $limpios = [];
        for ($i = 0; $i < 5; $i++) {
            $valor = $this->texto(isset($valores[$i]) ? $valores[$i] : '');
            $this->validarLargo($valor, 800, 'La descripción del nivel ' . ($i + 1));
            $limpios[] = $valor === '' ? null : $valor;
        }

        $puntos = trim((string) $puntos);
        if ($puntos !== '' && !is_numeric($puntos)) {
            throw new WarningException('Los puntos deben ser numéricos.');
        }

        $respuesta = Competencia::create()->guardarDiccionario(
            ObjectUtil::isEmpty($id) ? null : (int) $id,
            $descripcion,
            $categoria === '' ? null : $categoria,
            $definicion === '' ? null : $definicion,
            $puntos === '' ? null : $puntos,
            $limpios,
            $usuarioId
        );
        return $this->validarRespuesta($respuesta);
    }

    /** $color: color del nivel en la evaluacion de competencias (hexadecimal de 6 digitos, con o sin #). */
    public function guardarNivel($id, $nombre, $grado, $verbo, $descripcion, $color, $usuarioId)
    {
        $color = strtoupper(ltrim(trim((string) $color), '#'));
        if (!preg_match('/^[0-9A-F]{6}$/', $color)) {
            throw new WarningException('Elija el color del nivel.');
        }
        $nombre = $this->texto($nombre);
        $grado = $this->texto($grado);
        $verbo = $this->texto($verbo);
        $descripcion = $this->texto($descripcion);
        if ($nombre === '' || $grado === '') {
            throw new WarningException('Ingrese el nombre y el grado del nivel.');
        }
        $this->validarLargo($nombre, 150, 'El nombre');
        $this->validarLargo($grado, 60, 'El grado');
        $this->validarLargo($verbo, 60, 'El verbo');
        $this->validarLargo($descripcion, 500, 'La descripción');
        return $this->validarRespuesta(Competencia::create()->guardarNivel((int) $id, $nombre, $grado,
            $verbo === '' ? null : $verbo, $descripcion === '' ? null : $descripcion, $color, $usuarioId));
    }

    /**
     * Puestos con su nivel y, solo para los perfiles de POSICIONES_ESTRATEGICAS_PERFILES (Talento Humano), su marca de
     * posición estratégica. ['puestos' => [...], 'posicionesEstrategicas' => si el usuario ve y marca las posiciones].
     */
    public function listarPuestosNivel($usuarioId)
    {
        $puestos = (array) Competencia::create()->listarPuestosNivel();
        $marcas = PosicionEstrategicaNegocio::create()->marcasPorPuesto($usuarioId);
        if ($marcas !== null) {
            foreach ($puestos as $i => $puesto) {
                $marca = isset($marcas[(int) $puesto['id']]) ? $marcas[(int) $puesto['id']] : null;
                $puestos[$i]['posicion_estrategica'] = $marca ? (int) $marca['posicion_estrategica'] : 0;
                $puestos[$i]['posicion_estrategica_fecha'] = $marca ? $marca['posicion_estrategica_fecha'] : null;
                $puestos[$i]['posicion_estrategica_usuario'] = $marca ? $marca['posicion_estrategica_usuario'] : null;
            }
        }
        return ['puestos' => $puestos, 'posicionesEstrategicas' => $marcas !== null];
    }

    /** Registra o edita una categoría de puesto con su nivel; sus puestos toman ese nivel. */
    public function guardarCategoria($id, $descripcion, $nivelId, $jerarquia, $usuarioId)
    {
        $descripcion = $this->texto($descripcion);
        if ($descripcion === '') {
            throw new WarningException('Ingrese el nombre del nivel.');
        }
        $this->validarLargo($descripcion, 100, 'El nombre');
        if (ObjectUtil::isEmpty($nivelId)) {
            throw new WarningException('Seleccione el nivel de competencias del nivel.');
        }
        // La jerarquia debe existir en el catalogo jerarquia_evaluacion (el SP tambien lo valida)
        if (!in_array((int) $jerarquia, array_map('intval', array_column((array) Competencia::create()->listarJerarquias(), 'valor')), true)) {
            throw new WarningException('Seleccione la jerarquía del nivel en las evaluaciones.');
        }
        return $this->validarRespuesta(Competencia::create()->guardarCategoria(
            ObjectUtil::isEmpty($id) ? null : (int) $id, $descripcion, (int) $nivelId, (int) $jerarquia, $usuarioId));
    }

    public function cambiarEstadoCategoria($id, $estado, $usuarioId = null)
    {
        $estado = (int) $estado;
        if (!in_array($estado, [1, 2], true)) {
            throw new WarningException('Estado no válido.');
        }
        return $this->validarRespuesta(Competencia::create()->cambiarEstadoCategoria((int) $id, $estado, $usuarioId));
    }

    /** Asigna la categoría a los puestos indicados (reemplaza Configuración > Asignar categoría). */
    public function asignarCategoriaPuestos($cargos, $categoriaId, $usuarioId = null)
    {
        $ids = array_filter(array_map('intval', (array) $cargos), function ($valor) {
            return $valor > 0;
        });
        if (empty($ids)) {
            throw new WarningException('Seleccione al menos un puesto.');
        }
        if (ObjectUtil::isEmpty($categoriaId)) {
            throw new WarningException('Seleccione un nivel.');
        }
        return $this->validarRespuesta(Competencia::create()->asignarCategoriaPuestos(implode(',', $ids), (int) $categoriaId, $usuarioId));
    }

    /* ------------------------------------------------------------------
     * Historial de cambios: quién cambió qué y cuándo en el diccionario, los niveles, las categorías y la
     * asignación de categoría por puesto (lo registran los procedimientos al guardar).
     * ---------------------------------------------------------------- */

    /**
     * Página del historial con los campos que cambiaron en cada acción.
     *
     * @param array $filtros entidad (COMPETENCIA, NIVEL, CATEGORIA o PUESTO), entidadId, usuarioId, desde y hasta
     *                       (dd/mm/aaaa), texto (nombre del elemento), pagina (desde 0) y tamanio
     * @return array ['total' => registros que cumplen los filtros, 'filas' => acciones con 'cambios']
     */
    public function listarHistorial(array $filtros)
    {
        $entidad = isset($filtros['entidad']) ? strtoupper(trim((string) $filtros['entidad'])) : '';
        if ($entidad !== '' && !in_array($entidad, self::HISTORIAL_ENTIDADES, true)) {
            throw new WarningException('Tipo de elemento no válido.');
        }
        $desde = $this->fechaFiltro(isset($filtros['desde']) ? $filtros['desde'] : null, 'desde');
        $hasta = $this->fechaFiltro(isset($filtros['hasta']) ? $filtros['hasta'] : null, 'hasta');
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            throw new WarningException('La fecha "desde" no puede ser posterior a la fecha "hasta".');
        }
        $texto = $this->texto(isset($filtros['texto']) ? $filtros['texto'] : '');
        $tamanio = isset($filtros['tamanio']) ? (int) $filtros['tamanio'] : 0;
        $tamanio = $tamanio > 0 ? min($tamanio, self::HISTORIAL_TAMANIO_MAXIMO) : self::HISTORIAL_TAMANIO_PAGINA;
        $pagina = isset($filtros['pagina']) ? max(0, (int) $filtros['pagina']) : 0;

        $filas = (array) Competencia::create()->listarHistorial(
            $entidad === '' ? null : $entidad,
            $this->enteroOpcional(isset($filtros['entidadId']) ? $filtros['entidadId'] : null),
            $this->enteroOpcional(isset($filtros['usuarioId']) ? $filtros['usuarioId'] : null),
            $desde,
            $hasta,
            $texto === '' ? null : mb_substr($texto, 0, 100, 'UTF-8'),
            $pagina * $tamanio,
            $tamanio
        );
        return [
            'total' => empty($filas) ? 0 : (int) $filas[0]['total'],
            'filas' => $this->agregarCambios($filas),
        ];
    }

    public function listarUsuariosHistorial()
    {
        return Competencia::create()->listarUsuariosHistorial();
    }

    /** Agrega a cada acción del historial la lista de campos que cambiaron (campo, valor_anterior, valor_nuevo). */
    private function agregarCambios(array $filas)
    {
        if (empty($filas)) {
            return [];
        }
        $cambios = [];
        foreach ((array) Competencia::create()->listarHistorialDetalle(implode(',', array_column($filas, 'id'))) as $detalle) {
            $cambios[$detalle['competencia_historial_id']][] = $detalle;
        }
        foreach ($filas as &$fila) {
            $fila['cambios'] = isset($cambios[$fila['id']]) ? $cambios[$fila['id']] : [];
        }
        unset($fila);
        return $filas;
    }

    /** Fecha de filtro dd/mm/aaaa a aaaa-mm-dd; null si viene vacía. */
    private function fechaFiltro($valor, $campo)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return null;
        }
        $fecha = DateTime::createFromFormat('!d/m/Y', $valor);
        if ($fecha === false || $fecha->format('d/m/Y') !== $valor) {
            throw new WarningException('La fecha "' . $campo . '" no es válida (dd/mm/aaaa).');
        }
        return $fecha->format('Y-m-d');
    }

    private function enteroOpcional($valor)
    {
        return ObjectUtil::isEmpty($valor) || (int) $valor <= 0 ? null : (int) $valor;
    }

    public function exportarDiccionario()
    {
        $niveles = (array) Competencia::create()->listarNiveles();
        $cabeceras = ['Competencia', 'Tipo de competencia', 'Definición'];
        foreach ($niveles as $nivel) {
            $cabeceras[] = 'Nivel ' . $nivel['numero'] . ' - ' . $nivel['nombre'] . ' (' . $nivel['grado'] . ')';
        }
        $cabeceras[] = 'Estado';

        $filas = [];
        foreach ((array) $this->listarDiccionario() as $c) {
            $fila = [$c['descripcion'], (string) $c['categoria'], (string) $c['definicion']];
            foreach ($niveles as $nivel) {
                $fila[] = (string) $c['valor' . $nivel['numero']];
            }
            $fila[] = $c['estado'] == 1 ? 'Activa' : 'Inactiva';
            $filas[] = $fila;
        }
        $anchos = array_merge([40, 22, 60], array_fill(0, count($niveles), 45), [10]);
        $libro = ExcelArchivoUtil::crearLibro('Diccionario', $cabeceras, $filas, $anchos);
        return ExcelArchivoUtil::libroABase64($libro, 'diccionario_competencias_' . date('Ymd_His') . '.xlsx');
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

    private function validarRespuesta($respuesta)
    {
        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException('No se obtuvo respuesta de la base de datos.');
        }
        if ($respuesta[0]['vout_exito'] != 1) {
            throw new WarningException($respuesta[0]['vout_mensaje']);
        }
        return $respuesta;
    }
}
