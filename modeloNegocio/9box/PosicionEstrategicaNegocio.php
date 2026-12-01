<?php

require_once __DIR__ . '/../../modelo/9box/PosicionEstrategica.php';
require_once __DIR__ . '/../../modelo/9box/Pdi.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/**
 * Posiciones estrategicas (actas del 30/10 y 05/11/2026): Talento Humano marca los puestos estrategicos
 * (cargo.posicion_estrategica) para ver el resultado de su evaluacion sin que el colaborador lo sepa.
 *
 * Se marcan en Configuracion > Competencias > Asignacion por puesto (donde se asigna el nivel de cada puesto), con el
 * interruptor de cada puesto, con la seleccion de varios o con Excel: se exportan los
 * puestos activos, se completa la columna "Posicion estrategica" (SI / NO; vacia = NO) y se importa. Solo cambian los
 * puestos del archivo; cada fila se ubica por su ID (la exportacion lo trae) o, sin ID, por empresa y nombre del puesto.
 * La marca es del puesto: todos los colaboradores que lo ocupan entran en el filtro "Posiciones estrategicas" del tablero
 * de seguimiento, del reporte y del grafico de Talento Humano (filtrarFilas: por su puesto actual).
 * Solo los perfiles de POSICIONES_ESTRATEGICAS_PERFILES (Talento Humano) marcan los puestos y usan el filtro; el servidor
 * lo valida porque los reportes del jefe comparten controlador con los de Talento Humano.
 */
class PosicionEstrategicaNegocio extends ModeloNegocioBase
{
    const VALORES_SI = ['si', 's', 'x', '1', 'true', 'verdadero', 'yes'];
    const VALORES_NO = ['no', 'n', '0', 'false', 'falso', ''];
    const FILAS_CABECERA = 5;

    /** usuario_id => true de quienes hoy ocupan un puesto estrategico (se lee una vez por peticion). */
    private static $usuarios = null;

    /**
     * @return PosicionEstrategicaNegocio
     */
    static function create()
    {
        return parent::create();
    }

    /**
     * Marca de cada puesto activo ([cargo_id => fila con posicion_estrategica, su fecha y usuario]) para la lista de
     * Competencias > Asignación por puesto, o null si el perfil no usa las posiciones estratégicas (no las ve).
     */
    public function marcasPorPuesto($usuarioId)
    {
        if (!$this->puedeUsar($usuarioId)) {
            return null;
        }
        $marcas = [];
        foreach ((array) $this->puestos() as $puesto) {
            $marcas[(int) $puesto['id']] = $puesto;
        }
        return $marcas;
    }

    /** Marca o desmarca los puestos indicados: uno con su interruptor o varios con la selección de la lista. */
    public function marcar($cargos, $valor, $usuarioId)
    {
        $this->validarAcceso($usuarioId);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $cargos), function ($id) {
            return $id > 0;
        })));
        if (empty($ids)) {
            throw new WarningException('Seleccione al menos un puesto.');
        }
        $valor = (int) $valor === 1 ? 1 : 0;
        $cambios = 0;
        foreach ($ids as $id) {
            $cambios += (int) $this->guardar($id, $valor, $usuarioId)['vout_cambio'];
        }
        return ['puestos' => count($ids), 'cambios' => $cambios, 'valor' => $valor];
    }

    /* Filtro de los reportes ----------------------------------------------------------------------------------- */

    /** Si el usuario marca las posiciones y usa su filtro (POSICIONES_ESTRATEGICAS_PERFILES). */
    public function puedeUsar($usuarioId)
    {
        $fila = ObjectUtil::isEmpty($usuarioId) ? null : Pdi::create()->obtenerContextoUsuario($usuarioId);
        $perfiles = ObjectUtil::isEmpty($fila) ? [] : array_map('trim', array_filter(explode(',', (string) $fila[0]['perfiles'])));
        $permitidos = array_map('trim', explode(',', (string) ParametroSistema::create()->obtenerValor(
            ParametroSistema::POSICIONES_ESTRATEGICAS_PERFILES, '2,4')));
        return count(array_intersect($perfiles, $permitidos)) > 0;
    }

    /** Valor del filtro pedido (1 / "1" = activo); con otro perfil se rechaza. */
    public function validarFiltro($usuarioId, $valor)
    {
        $activo = (string) $valor === '1' || $valor === true;
        if ($activo && !$this->puedeUsar($usuarioId)) {
            throw new WarningException('Su perfil no puede filtrar por posiciones estratégicas.');
        }
        return $activo;
    }

    public function esEstrategico($usuarioId)
    {
        if (self::$usuarios === null) {
            self::$usuarios = [];
            foreach ((array) PosicionEstrategica::create()->listarUsuarios() as $f) {
                self::$usuarios[(int) $f['usuario_id']] = true;
            }
        }
        return !ObjectUtil::isEmpty($usuarioId) && isset(self::$usuarios[(int) $usuarioId]);
    }

    /** Filas de un reporte cuyo usuario ($campo) ocupa hoy un puesto estrategico. */
    public function filtrarFilas($filas, $campo = 'usuario_id')
    {
        return array_values(array_filter((array) $filas, function ($fila) use ($campo) {
            return isset($fila[$campo]) && $this->esEstrategico($fila[$campo]);
        }));
    }

    /* Excel ----------------------------------------------------------------------------------------------------- */

    /** Puestos activos con la columna "Posición estratégica" (SÍ / NO) para completarla e importarla. */
    public function exportar($usuarioId)
    {
        $this->validarAcceso($usuarioId);
        $filas = [];
        foreach ((array) $this->puestos() as $p) {
            $filas[] = [(int) $p['id'], (string) $p['empresa'], $p['descripcion'], (string) $p['nivel'], (int) $p['colaboradores'],
                (int) $p['funciones'], (int) $p['posicion_estrategica'] === 1 ? 'SÍ' : 'NO'];
        }
        $libro = ExcelArchivoUtil::crearLibro('Puestos',
            ['ID', 'Empresa', 'Puesto', 'Nivel', 'Colaboradores', 'Funciones', 'Posición estratégica'], $filas, [8, 26, 50, 34, 14, 11, 20]);
        $hoja = $libro->getActiveSheet();
        if (!empty($filas)) {
            // Lista SÍ / NO en la columna de la marca
            $validacion = new DataValidation();
            $validacion->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                ->setShowErrorMessage(true)->setErrorTitle('Posición estratégica')->setError('Elija SÍ o NO.')
                ->setFormula1('"SÍ,NO"');
            $hoja->setDataValidation('G2:G' . (count($filas) + 1), $validacion);
            $hoja->setAutoFilter('A1:G' . (count($filas) + 1));
        }

        $instrucciones = $libro->createSheet();
        $instrucciones->setTitle('Instrucciones');
        $lineas = [
            'Posiciones estratégicas',
            '',
            '1. Complete la columna "Posición estratégica" con SÍ en los puestos estratégicos y NO (o vacío) en los demás.',
            '2. No cambie la columna ID: con ella se ubica cada puesto. Si agrega filas sin ID, se ubican por Empresa y Puesto.',
            '3. Solo cambian los puestos del archivo: puede borrar las filas que no necesite.',
            '4. La marca es del puesto: todos los colaboradores que lo ocupan entran en el filtro "Posiciones estratégicas" del',
            '   Tablero de seguimiento, del Reporte Talento Humano y del Gráfico Talento Humano.',
            '5. Es información de Talento Humano: el colaborador y su jefe no ven qué puestos son estratégicos.',
        ];
        foreach ($lineas as $i => $linea) {
            $instrucciones->setCellValueExplicit([1, $i + 1], $linea, DataType::TYPE_STRING);
        }
        $instrucciones->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $instrucciones->getColumnDimension('A')->setWidth(120);
        $libro->setActiveSheetIndex(0);

        return ExcelArchivoUtil::libroABase64($libro, 'posiciones_estrategicas_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Importa la marca desde el Excel exportado (o uno con las columnas Empresa, Puesto y Posición estratégica).
     * @return array marcados, desmarcados, sinCambios, filasConError, errores (fila, puesto, observacion) y archivoErrores
     */
    public function importar($fileData, $usuarioId)
    {
        $this->validarAcceso($usuarioId);
        list($filas, $columnas) = $this->ubicarHoja(ExcelArchivoUtil::leerHojasArchivoSubido($fileData));
        $puestos = $this->indicePuestos();
        $conteo = ['marcados' => 0, 'desmarcados' => 0, 'sinCambios' => 0];
        $errores = [];
        $vistos = [];
        for ($i = $columnas['cabecera'] + 1; $i < count($filas); $i++) {
            $fila = $filas[$i];
            $id = $this->valor($fila, $columnas['id']);
            $empresa = $this->valor($fila, $columnas['empresa']);
            $puesto = $this->valor($fila, $columnas['puesto']);
            $marca = $this->valor($fila, $columnas['marca']);
            if ($id === '' && $puesto === '' && $marca === '') {
                continue;
            }
            $nombre = $puesto !== '' ? $puesto : 'ID ' . $id;
            $valor = $this->valorMarca($marca);
            $cargo = $this->ubicarPuesto($puestos, $id, $empresa, $puesto);
            $observacion = $valor === null ? 'Valor no válido en "Posición estratégica": use SÍ o NO.' : (is_string($cargo) ? $cargo : null);
            if ($observacion === null && isset($vistos[$cargo['id']]) && $vistos[$cargo['id']] !== $valor) {
                $observacion = 'El puesto se repite en el archivo con otro valor.';
            }
            if ($observacion !== null) {
                $errores[] = [$i + 1, $nombre, $marca, $observacion];
                continue;
            }
            $vistos[$cargo['id']] = $valor;
            $respuesta = $this->guardar($cargo['id'], $valor, $usuarioId);
            if ((int) $respuesta['vout_cambio'] === 0) {
                $conteo['sinCambios']++;
            } else {
                $conteo[$valor === 1 ? 'marcados' : 'desmarcados']++;
            }
        }
        if (array_sum($conteo) === 0 && empty($errores)) {
            throw new WarningException('El archivo no tiene puestos para importar.');
        }
        return array_merge($conteo, [
            'filasConError' => count($errores),
            'errores' => array_slice($errores, 0, 20),
            'archivoErrores' => empty($errores) ? null : ExcelArchivoUtil::libroABase64(
                ExcelArchivoUtil::crearLibro('Errores', ['Fila', 'Puesto', 'Posición estratégica', 'Observación'], $errores, [8, 50, 20, 60]),
                'errores_posiciones_estrategicas.xlsx'),
        ]);
    }

    /* Apoyo ------------------------------------------------------------------------------------------------------ */

    private function puestos()
    {
        return PosicionEstrategica::create()->listar();
    }

    private function validarAcceso($usuarioId)
    {
        if (!$this->puedeUsar($usuarioId)) {
            throw new WarningException('Su perfil no puede marcar las posiciones estratégicas.');
        }
    }

    private function guardar($cargoId, $valor, $usuarioId)
    {
        $respuesta = PosicionEstrategica::create()->guardar($cargoId, $valor, $usuarioId);
        if (ObjectUtil::isEmpty($respuesta) || (int) $respuesta[0]['vout_exito'] !== 1) {
            throw new WarningException(ObjectUtil::isEmpty($respuesta) ? 'No se pudo guardar la posición estratégica.' : $respuesta[0]['vout_mensaje']);
        }
        return $respuesta[0];
    }

    /** Primera hoja con la columna "Posición estratégica" y la del ID o la del puesto, en las primeras filas. */
    private function ubicarHoja(array $hojas)
    {
        foreach ($hojas as $hoja) {
            foreach (array_slice($hoja['filas'], 0, self::FILAS_CABECERA) as $indice => $cabecera) {
                $columnas = ['cabecera' => $indice, 'id' => null, 'empresa' => null, 'puesto' => null, 'marca' => null];
                foreach ($cabecera as $j => $texto) {
                    $texto = ExcelArchivoUtil::normalizarCabecera($texto);
                    if ($texto === 'id' && $columnas['id'] === null) {
                        $columnas['id'] = $j;
                    } elseif ($texto === 'empresa' && $columnas['empresa'] === null) {
                        $columnas['empresa'] = $j;
                    } elseif (in_array($texto, ['puesto', 'nombre puesto'], true) && $columnas['puesto'] === null) {
                        $columnas['puesto'] = $j;
                    } elseif (strpos($texto, 'posicion estrategica') === 0 && $columnas['marca'] === null) {
                        $columnas['marca'] = $j;
                    }
                }
                if ($columnas['marca'] !== null && ($columnas['id'] !== null || $columnas['puesto'] !== null)) {
                    return [$hoja['filas'], $columnas];
                }
            }
        }
        throw new WarningException('El archivo debe tener las columnas "ID" o "Puesto" y "Posición estratégica". Use el archivo exportado.');
    }

    /** Puestos activos por id y por empresa + nombre normalizado (un nombre puede estar en varias empresas). */
    private function indicePuestos()
    {
        $indice = ['id' => [], 'nombre' => []];
        foreach ((array) $this->puestos() as $p) {
            $cargo = ['id' => (int) $p['id'], 'empresa' => ExcelArchivoUtil::normalizarCabecera($p['empresa'])];
            $indice['id'][$cargo['id']] = $cargo;
            $indice['nombre'][ExcelArchivoUtil::normalizarCabecera($p['descripcion'])][] = $cargo;
        }
        return $indice;
    }

    /** Puesto de la fila (por ID o por empresa y nombre) o el texto del error. */
    private function ubicarPuesto(array $puestos, $id, $empresa, $puesto)
    {
        if ($id !== '') {
            return ctype_digit($id) && isset($puestos['id'][(int) $id]) ? $puestos['id'][(int) $id]
                : 'El ID ' . $id . ' no corresponde a un puesto activo.';
        }
        $candidatos = isset($puestos['nombre'][ExcelArchivoUtil::normalizarCabecera($puesto)]) ? $puestos['nombre'][ExcelArchivoUtil::normalizarCabecera($puesto)] : [];
        if ($empresa !== '') {
            $clave = ExcelArchivoUtil::normalizarCabecera($empresa);
            $candidatos = array_values(array_filter($candidatos, function ($c) use ($clave) {
                return $c['empresa'] === $clave || strpos($c['empresa'], $clave . ' ') === 0;
            }));
        }
        if (count($candidatos) === 1) {
            return $candidatos[0];
        }
        return empty($candidatos) ? 'El puesto no está registrado' . ($empresa !== '' ? ' en ' . $empresa : '') . '.'
            : 'El puesto existe en varias empresas: indique la empresa o el ID.';
    }

    /** 1 (SÍ), 0 (NO o vacío) o null si no es un valor válido. */
    private function valorMarca($texto)
    {
        $clave = ExcelArchivoUtil::normalizarCabecera($texto);
        if (in_array($clave, self::VALORES_SI, true)) {
            return 1;
        }
        return in_array($clave, self::VALORES_NO, true) ? 0 : null;
    }

    private function valor(array $fila, $columna)
    {
        return $columna === null || !isset($fila[$columna]) ? '' : trim((string) $fila[$columna]);
    }
}
