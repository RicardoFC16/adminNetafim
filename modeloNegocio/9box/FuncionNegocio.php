<?php

require_once __DIR__ . '/../../modelo/9box/Funcion.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Funciones por puesto: registro, limite configurable, exportacion e importacion masiva.
 * La misma funcion puede repetirse en distintos puestos; dentro de un puesto no se repite.
 */
class FuncionNegocio extends ModeloNegocioBase
{
    const MAX_DESCRIPCION = 1000;
    const MAX_DETALLE = 4000;
    /** Columnas "Función N" de la plantilla cuando no hay limite de funciones por puesto. */
    const COLUMNAS_FUNCION_PLANTILLA = 4;
    /** Filas en las que se busca la cabecera: la plantilla de Olympic trae un titulo encima. */
    const FILAS_CABECERA = 5;

    /**
     * @return FuncionNegocio
     */
    static function create()
    {
        return parent::create();
    }

    public function listar()
    {
        return Funcion::create()->listar();
    }

    /** Indicadores de la pantalla, limite configurado y ultimas importaciones. */
    public function obtenerResumen()
    {
        $maximo = $this->obtenerMaximo();
        $resumen = Funcion::create()->obtenerResumen($maximo);
        return [
            'maximo' => $maximo,
            'resumen' => ObjectUtil::isEmpty($resumen) ? null : $resumen[0],
            'importaciones' => (array) Funcion::create()->listarImportaciones(5),
        ];
    }

    public function obtenerPuestos()
    {
        return Funcion::create()->obtenerPuestos();
    }

    public function listarImportaciones()
    {
        return Funcion::create()->listarImportaciones(50);
    }

    public function obtenerXId($id)
    {
        $respuesta = Funcion::create()->obtenerXId((int) $id);
        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException('La función no existe o fue eliminada.');
        }
        return $respuesta;
    }

    public function guardar($id, $cargoId, $descripcion, $detalle, $usuarioId)
    {
        $descripcion = $this->limpiarTexto($descripcion);
        $detalle = trim((string) $detalle);

        if (ObjectUtil::isEmpty($cargoId) || (int) $cargoId <= 0) {
            throw new WarningException('Seleccione el puesto.');
        }
        $this->validarTextos($descripcion, $detalle);

        $respuesta = Funcion::create()->guardar(
            ObjectUtil::isEmpty($id) ? null : (int) $id,
            (int) $cargoId,
            $descripcion,
            $detalle === '' ? null : $detalle,
            $this->obtenerMaximo(),
            $usuarioId
        );
        return $this->validarRespuesta($respuesta);
    }

    public function cambiarEstado($id, $estado, $usuarioId)
    {
        $estado = (int) $estado;
        if (!in_array($estado, [0, 1, 2], true)) {
            throw new WarningException('Estado no válido.');
        }
        return $this->validarRespuesta(Funcion::create()->cambiarEstado((int) $id, $estado, $this->obtenerMaximo(), $usuarioId));
    }

    /** Guarda el maximo de funciones activas por puesto (0 = sin limite). */
    public function guardarMaximo($maximo, $usuarioId)
    {
        if (!preg_match('/^\d{1,2}$/', trim((string) $maximo))) {
            throw new WarningException('Ingrese un número entre 0 y 99 (0 = sin límite).');
        }
        ParametroSistema::create()->guardarValor(ParametroSistema::FUNCIONES_MAX_POR_PUESTO, (string) (int) $maximo, $usuarioId);
        return $this->obtenerResumen();
    }

    public function obtenerMaximo()
    {
        return max(0, (int) ParametroSistema::create()->obtenerValor(ParametroSistema::FUNCIONES_MAX_POR_PUESTO, 0));
    }

    public function exportar()
    {
        $filas = [];
        $orden = [];
        foreach ((array) $this->listar() as $dato) {
            $orden[$dato['cargo_id']] = isset($orden[$dato['cargo_id']]) ? $orden[$dato['cargo_id']] + 1 : 1;
            $filas[] = [$dato['cargo'], (string) $dato['empresa'], $orden[$dato['cargo_id']], $dato['descripcion'],
                $dato['detalle'], $dato['estado'] == 1 ? 'Activo' : 'Inactivo'];
        }
        $libro = ExcelArchivoUtil::crearLibro('Funciones por puesto',
            ['Puesto', 'Empresa', 'N°', 'Funciones', 'Detalle de Funciones', 'Estado'], $filas, [45, 28, 6, 70, 100, 10]);
        return ExcelArchivoUtil::libroABase64($libro, 'funciones_por_puesto_' . date('Ymd_His') . '.xlsx');
    }

    /** Plantilla de carga, con las columnas de "Descriptivos de Puesto" de Olympic: una fila por puesto. */
    public function descargarFormato()
    {
        $maximo = $this->obtenerMaximo();
        $columnasFuncion = $maximo > 0 ? $maximo : self::COLUMNAS_FUNCION_PLANTILLA;
        $cabeceras = ['Empresa', 'Activo', 'Nombre Puesto'];
        for ($i = 1; $i <= $columnasFuncion; $i++) {
            $cabeceras[] = 'Función ' . $i;
        }
        $libro = ExcelArchivoUtil::crearLibro('Funciones', $cabeceras, [], array_merge([20, 10, 45], array_fill(0, $columnasFuncion, 70)));

        $instrucciones = $libro->createSheet();
        $instrucciones->setTitle('Instrucciones');
        $lineas = [
            'Carga masiva de funciones por puesto',
            '',
            '1. Registre una fila por puesto, con el nombre tal como figura en el sistema.',
            '2. Escriba cada función en su columna (Función 1, Función 2...), máx. ' . self::MAX_DESCRIPCION . ' caracteres. Las columnas vacías se ignoran.',
            '3. Las filas con "Inactivo" en la columna Activo no se cargan.',
            '4. La misma función puede repetirse en distintos puestos.',
            '5. Si el puesto ya tiene esa función (sin importar mayúsculas, tildes ni el punto final), no se duplica.',
            '6. ' . ($maximo > 0 ? 'Cada puesto admite como máximo ' . $maximo . ' funciones activas; las que excedan se informan en el archivo de errores.'
                : 'No hay límite de funciones por puesto.'),
            '7. Las funciones son por empresa: cada fila se aplica solo al puesto de su empresa (OLYMPIC, ZEUS, SDE, SAD). La empresa es obligatoria.',
            '8. Si el puesto no existe en esa empresa, se informa en el archivo de errores. Con "Registrar los puestos que no existan" se crea en esa empresa; al sincronizar con SAP pasan a ese puesto los colaboradores de esa empresa que en SAP tengan exactamente ese nombre.',
            '9. Marque "Reemplazar las funciones actuales" para que cada puesto del archivo quede solo con las funciones del archivo.',
        ];
        foreach ($lineas as $i => $linea) {
            $instrucciones->setCellValueExplicit([1, $i + 1], $linea, DataType::TYPE_STRING);
        }
        $instrucciones->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $instrucciones->getColumnDimension('A')->setWidth(130);
        $libro->setActiveSheetIndex(0);

        return ExcelArchivoUtil::libroABase64($libro, 'formato_funciones_por_puesto.xlsx');
    }

    /**
     * Importa funciones por puesto desde las plantillas "Descriptivos de Puesto" de Olympic, una por empresa (una fila
     * por puesto, con las columnas Función 1, Función 2...), o desde el archivo que exporta el sistema (una fila por
     * funcion). La plantilla anterior, de una fila por colaborador, ya no se acepta.
     *
     * Las funciones son por empresa: un puesto con el mismo nombre puede tener funciones distintas en cada una. Cada fila
     * se aplica solo al puesto de su empresa; una fila sin empresa es un error. Un puesto nuevo se registra en la empresa
     * de la fila y la sincronizacion con SAP lleva a el a los colaboradores de esa empresa que en SAP tengan exactamente
     * ese nombre (sp_sincronizacion_sap_ejecutar prefiere el puesto de la misma empresa).
     *
     * Las funciones nuevas se registran respetando el limite por puesto; las existentes solo actualizan su detalle.
     *
     * @param bool $crearPuestos registra los puestos que no existan en lugar de reportarlos como error
     * @param bool $reemplazar   elimina las funciones actuales del puesto que no esten en el archivo
     */
    public function importar($fileData, $crearPuestos, $usuarioId, $reemplazar = false)
    {
        list($hoja, $columnas) = $this->ubicarHoja(ExcelArchivoUtil::leerHojasArchivoSubido($fileData));
        $puestos = $this->puestosPorNombre();

        list($filasValidas, $errores) = $this->leerFilas($hoja['filas'], $columnas, $puestos, $this->empresasPorNombre(), $crearPuestos);
        if (empty($filasValidas) && empty($errores)) {
            throw new WarningException('El archivo no tiene filas para importar.');
        }
        $grupos = $this->agruparPorPuesto($filasValidas);

        $conteo =['nuevas' => 0, 'actualizadas' => 0, 'sinCambios' => 0, 'reemplazadas' => 0, 'puestosCreados' => 0];
        $maximo = $this->obtenerMaximo();
        foreach ($grupos as $grupo) {
            $cargos = $this->cargosDelPuesto($puestos, $grupo['puesto'], $grupo['empresaId']);
            if (empty($cargos)) {
                $creado = Funcion::create()->crearPuesto($grupo['puesto'], $grupo['empresaId'], $usuarioId);
                $cargos = [(int) $creado[0]['id']];
                $conteo['puestosCreados']++;
            }
            foreach ($cargos as $cargoId) {
                $this->aplicarAPuesto($cargoId, $grupo, $maximo, $reemplazar, $usuarioId, $conteo, $errores);
            }
        }

        $archivoErrores = $this->crearArchivoErrores($errores);
        Funcion::create()->registrarImportacion(
            mb_substr((string) $fileData[0]['name'], 0, 255, 'UTF-8'), $conteo['nuevas'], $conteo['actualizadas'],
            $conteo['sinCambios'], count($errores), $conteo['puestosCreados'],
            $archivoErrores === null ? null : $archivoErrores['base64'], $usuarioId);

        return array_merge($conteo, [
            'repetidas' => array_sum(array_column($grupos, 'repetidas')),
            'filasConError' => count($errores),
            'archivoErrores' => $archivoErrores,
        ]);
    }

    /** Primera hoja con las columnas del puesto y de las funciones (el libro de Olympic trae otras hojas de apoyo). */
    private function ubicarHoja(array $hojas)
    {
        foreach ($hojas as $hoja) {
            foreach (array_slice($hoja['filas'], 0, self::FILAS_CABECERA) as $indice => $cabecera) {
                $columnas = $this->ubicarColumnas($cabecera);
                if ($columnas['puesto'] === null || empty($columnas['funciones'])) {
                    continue;
                }
                if ($columnas['documento'] !== null) {
                    throw new WarningException('La plantilla por colaborador ya no se usa. Descargue la plantilla: una fila por puesto, con sus funciones.');
                }
                if ($columnas['empresa'] !== null) {
                    return [$hoja, array_merge($columnas, ['cabecera' => $indice])];
                }
            }
        }
        throw new WarningException('El archivo debe tener las columnas "Empresa", "Nombre Puesto" y "Función 1", "Función 2"... Descargue la plantilla.');
    }

    /** Puestos del sistema por nombre normalizado (un nombre puede existir en varias empresas). */
    private function puestosPorNombre()
    {
        $puestos = [];
        foreach ((array) Funcion::create()->obtenerPuestos() as $puesto) {
            $puestos[$this->claveComparacion($puesto['descripcion'])][] = $puesto;
        }
        return $puestos;
    }

    /** Puestos con ese nombre en la empresa. */
    private function cargosDelPuesto(array $puestos, $puesto, $empresaId)
    {
        $clave = $this->claveComparacion($puesto);
        $cargos = [];
        foreach (isset($puestos[$clave]) ? $puestos[$clave] : [] as $cargo) {
            if ((int) $cargo['empresa_id'] === $empresaId) {
                $cargos[] = (int) $cargo['id'];
            }
        }
        return $cargos;
    }

    /** Empresas del sistema por nombre normalizado. */
    private function empresasPorNombre()
    {
        $empresas = [];
        foreach ((array) Funcion::create()->obtenerEmpresas() as $empresa) {
            $empresas[$this->claveComparacion($empresa['descripcion'])] = ['id' => (int) $empresa['id'], 'nombre' => $empresa['descripcion']];
        }
        return $empresas;
    }

    /**
     * Empresa de la fila, por su nombre, el inicio de su nombre o sus iniciales: las plantillas dicen OLYMPIC, ZEUS, SDE o
     * SAD y el sistema OLYMPIC PERU INC, ZEUS ENERGY, SDE PIURA o SOUTH AMERICAN DRILLING. null si no corresponde a una sola.
     */
    private function ubicarEmpresa($texto, array $empresas)
    {
        $clave = $this->claveComparacion($texto);
        if (isset($empresas[$clave])) {
            return $empresas[$clave];
        }
        $coincidencias = array_filter(array_keys($empresas), function ($nombre) use ($clave) {
            return strpos($nombre, $clave . ' ') === 0 || $this->inicialesDe($nombre) === $clave;
        });
        return count($coincidencias) === 1 ? $empresas[reset($coincidencias)] : null;
    }

    private function inicialesDe($nombre)
    {
        $iniciales = '';
        foreach (explode(' ', $nombre) as $palabra) {
            $iniciales .= mb_substr($palabra, 0, 1, 'UTF-8');
        }
        return $iniciales;
    }

    /**
     * Valida cada fila. Devuelve [funciones validas, errores]; cada funcion valida trae numero de fila, empresa, puesto,
     * funcion y detalle. Un error de la empresa o del puesto se informa una vez por fila, no por cada una de sus funciones.
     */
    private function leerFilas(array $filas, array $columnas, array $puestos, array $empresas, $crearPuestos)
    {
        $validas = [];
        $errores = [];
        for ($i = $columnas['cabecera'] + 1; $i < count($filas); $i++) {
            $fila = $filas[$i];
            $puesto = $this->limpiarEspacios($this->valor($fila, $columnas['puesto']));
            $detalle = $this->valor($fila, $columnas['detalle']);
            $funciones = [];
            foreach ($columnas['funciones'] as $columna) {
                $funciones[] = $this->limpiarTexto($this->valor($fila, $columna));
            }
            $funciones = array_values(array_filter($funciones, 'strlen'));

            if ($puesto === '' && empty($funciones) && $detalle === '') {
                continue;
            }
            if ($this->esInactivo($this->valor($fila, $columnas['estado']))) {
                continue;
            }

            $textoEmpresa = $this->valor($fila, $columnas['empresa']);
            $empresa = $this->ubicarEmpresa($textoEmpresa, $empresas);
            if ($textoEmpresa === '') {
                $observacion = 'La fila no indica la empresa';
            } elseif ($empresa === null) {
                $observacion = 'La empresa "' . $textoEmpresa . '" no está registrada en el sistema';
            } else {
                $observacion = $this->validarPuesto($puesto, $empresa, $funciones, $puestos, $crearPuestos);
            }
            if ($observacion !== null) {
                $errores[] = [$i + 1, $puesto, implode(' | ', $funciones), $detalle, $observacion];
                continue;
            }
            foreach ($funciones as $descripcion) {
                $observaciones = $this->validarFuncion($descripcion, $detalle);
                if (!empty($observaciones)) {
                    $errores[] = [$i + 1, $puesto, $descripcion, $detalle, implode('; ', $observaciones)];
                    continue;
                }
                $validas[] = ['fila' => $i + 1, 'empresaId' => $empresa['id'], 'puesto' => $puesto, 'descripcion' => $descripcion, 'detalle' => $detalle];
            }
        }
        return [$validas, $errores];
    }

    /** Observación del puesto de la fila, o null si está bien. */
    private function validarPuesto($puesto, array $empresa, array $funciones, array $puestos, $crearPuestos)
    {
        if ($puesto === '') {
            return 'Puesto vacío';
        }
        if (!$crearPuestos && empty($this->cargosDelPuesto($puestos, $puesto, $empresa['id']))) {
            return $this->observacionPuestoNoRegistrado($puesto, $empresa, $puestos);
        }
        if (mb_strlen($puesto, 'UTF-8') > 200) {
            return 'El puesto supera los 200 caracteres';
        }
        return empty($funciones) ? 'El puesto no tiene funciones en el archivo' : null;
    }

    /** Si el puesto existe en otra empresa o sin empresa, lo indica: se distingue de un nombre mal escrito. */
    private function observacionPuestoNoRegistrado($puesto, array $empresa, array $puestos)
    {
        $clave = $this->claveComparacion($puesto);
        $otras = array_unique(array_map(function ($cargo) {
            return empty($cargo['empresa']) ? 'sin empresa' : 'en ' . $cargo['empresa'];
        }, isset($puestos[$clave]) ? $puestos[$clave] : []));
        return 'El puesto no está registrado en ' . $empresa['nombre'] . (empty($otras) ? '' : ' (existe ' . implode(', ', $otras) . ')');
    }

    /** Las plantillas traen espacios sobrantes en la columna Activo. */
    private function esInactivo($estado)
    {
        return in_array(ExcelArchivoUtil::normalizarCabecera($this->limpiarEspacios($estado)), ['inactivo', 'inactiva'], true);
    }

    private function validarFuncion($descripcion, $detalle)
    {
        $observaciones = [];
        if (mb_strlen($descripcion, 'UTF-8') > self::MAX_DESCRIPCION) {
            $observaciones[] = 'La función supera los ' . self::MAX_DESCRIPCION . ' caracteres ('
                . mb_strlen($descripcion, 'UTF-8') . ')';
        }
        if (mb_strlen($detalle, 'UTF-8') > self::MAX_DETALLE) {
            $observaciones[] = 'El detalle supera los ' . self::MAX_DETALLE . ' caracteres';
        }
        return $observaciones;
    }

    /**
     * Funciones del archivo por empresa y puesto, sin repetir (un puesto puede venir en más de una fila).
     *
     * @return array empresa|puesto => [empresaId, puesto, funciones (clave => fila), repetidas]
     */
    private function agruparPorPuesto(array $filas)
    {
        $grupos = [];
        foreach ($filas as $fila) {
            $clavePuesto = $fila['empresaId'] . '|' . $this->claveComparacion($fila['puesto']);
            if (!isset($grupos[$clavePuesto])) {
                $grupos[$clavePuesto] = ['empresaId' => $fila['empresaId'], 'puesto' => $fila['puesto'], 'funciones' => [], 'repetidas' => 0];
            }
            $clave = $this->claveComparacion($fila['descripcion']);
            if (!isset($grupos[$clavePuesto]['funciones'][$clave])) {
                $grupos[$clavePuesto]['funciones'][$clave] = $fila;
                continue;
            }
            $grupos[$clavePuesto]['repetidas']++;
            if ($grupos[$clavePuesto]['funciones'][$clave]['detalle'] === '') {
                $grupos[$clavePuesto]['funciones'][$clave]['detalle'] = $fila['detalle'];
            }
        }
        return $grupos;
    }

    /** Registra las funciones del archivo en un puesto: nuevas (respetando el limite), detalles actualizados y, si se pide, reemplazo. */
    private function aplicarAPuesto($cargoId, array $grupo, $maximo, $reemplazar, $usuarioId, array &$conteo, array &$errores)
    {
        $actuales = [];
        $activas = 0;
        foreach ((array) Funcion::create()->obtenerXCargo($cargoId) as $actual) {
            $clave = $this->claveComparacion($actual['descripcion']);
            if ($reemplazar && !isset($grupo['funciones'][$clave])) {
                $this->validarRespuesta(Funcion::create()->cambiarEstado((int) $actual['id'], 2, 0, $usuarioId));
                $conteo['reemplazadas']++;
                continue;
            }
            $actuales[$clave] = $actual;
            $activas += $actual['estado'] == 1 ? 1 : 0;
        }

        $orden = 0;
        foreach ($grupo['funciones'] as $clave => $funcion) {
            $orden++;
            $detalle = $funcion['detalle'] === '' ? null : $funcion['detalle'];
            if (isset($actuales[$clave])) {
                $actual = $actuales[$clave];
                $id = (int) $actual['id'];
                // Al reemplazar manda el archivo: sin detalle en el archivo, la función se queda sin detalle
                if (($detalle !== null || $reemplazar) && (string) $detalle !== (string) $actual['detalle']) {
                    $this->validarRespuesta(Funcion::create()->guardar($id, $cargoId, $actual['descripcion'], $detalle, 0, $usuarioId));
                    $conteo['actualizadas']++;
                } else {
                    $conteo['sinCambios']++;
                }
            } elseif ($maximo > 0 && $activas >= $maximo) {
                $errores[] = [$funcion['fila'], $grupo['puesto'], $funcion['descripcion'], $funcion['detalle'],
                    'El puesto ya tiene ' . $activas . ' funciones activas (máximo ' . $maximo . '). Use "Reemplazar las funciones actuales" si el archivo trae las vigentes.'];
                continue;
            } else {
                $respuesta = $this->validarRespuesta(Funcion::create()->guardar(null, $cargoId, $funcion['descripcion'],
                    $detalle, $maximo, $usuarioId));
                $id = (int) $respuesta[0]['vout_id'];
                $activas++;
                $conteo['nuevas']++;
            }
            if ($reemplazar) {
                Funcion::create()->cambiarOrden($id, $orden, $usuarioId);
            }
        }
    }

    private function crearArchivoErrores(array $errores)
    {
        if (empty($errores)) {
            return null;
        }
        usort($errores, function ($a, $b) {
            return $a[0] - $b[0];
        });
        $libro = ExcelArchivoUtil::crearLibro('Errores',
            ['Fila', 'Puesto', 'Funciones', 'Detalle de Funciones', 'Observación'], $errores, [8, 40, 70, 90, 50]);
        return ExcelArchivoUtil::libroABase64($libro, 'errores_importacion_funciones.xlsx');
    }

    public function descargarErroresImportacion($id)
    {
        $importacion = Funcion::create()->obtenerErroresImportacion((int) $id);
        if (ObjectUtil::isEmpty($importacion) || ObjectUtil::isEmpty($importacion[0]['archivo_errores'])) {
            throw new WarningException('La importación no tiene errores registrados.');
        }
        return ['nombre' => 'errores_' . pathinfo($importacion[0]['archivo'], PATHINFO_FILENAME) . '.xlsx',
            'base64' => $importacion[0]['archivo_errores']];
    }

    /**
     * Ubica las columnas por nombre de cabecera (las demas se ignoran; p. ej. "Puesto al que reporta directo" en la
     * plantilla de ZEUS). "funciones" son todas las columnas de funcion: Función 1, Función 2... en la plantilla de
     * Olympic y Funciones en el archivo exportado. "documento" identifica la plantilla anterior, que ya no se acepta.
     */
    private function ubicarColumnas(array $cabecera)
    {
        $columnas = ['empresa' => null, 'puesto' => null, 'funciones' => [], 'detalle' => null, 'estado' => null, 'documento' => null];
        foreach ($cabecera as $indice => $texto) {
            $texto = ExcelArchivoUtil::normalizarCabecera($texto);
            if ($columnas['documento'] === null && strpos($texto, 'documento') === 0) {
                $columnas['documento'] = $indice;
            } elseif ($columnas['empresa'] === null && $texto === 'empresa') {
                $columnas['empresa'] = $indice;
            } elseif ($columnas['puesto'] === null && ($texto === 'nombre puesto' || $texto === 'puesto')) {
                $columnas['puesto'] = $indice;
            } elseif (strpos($texto, 'funcion') === 0) {
                $columnas['funciones'][] = $indice;
            } elseif ($columnas['detalle'] === null && strpos($texto, 'detalle') === 0) {
                $columnas['detalle'] = $indice;
            } elseif ($columnas['estado'] === null && ($texto === 'estado' || $texto === 'activo')) {
                $columnas['estado'] = $indice;
            }
        }
        return $columnas;
    }

    private function validarTextos($descripcion, $detalle)
    {
        if ($descripcion === '') {
            throw new WarningException('Ingrese la función.');
        }
        if (mb_strlen($descripcion, 'UTF-8') > self::MAX_DESCRIPCION) {
            throw new WarningException('La función no puede superar los ' . self::MAX_DESCRIPCION . ' caracteres.');
        }
        if (mb_strlen($detalle, 'UTF-8') > self::MAX_DETALLE) {
            throw new WarningException('El detalle no puede superar los ' . self::MAX_DETALLE . ' caracteres.');
        }
    }

    private function limpiarEspacios($texto)
    {
        return trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', (string) $texto));
    }

    /**
     * Quita espacios sobrantes (incluidos los especiales de Word) y los signos finales (. , ; :),
     * para que "...comparativa." y "...comparativa" se traten como la misma funcion.
     */
    private function limpiarTexto($texto)
    {
        return rtrim($this->limpiarEspacios($texto), '.,;: ');
    }

    /** Clave de comparacion: sin mayusculas, tildes ni espacios dobles, igual que la BD. */
    private function claveComparacion($texto)
    {
        $texto = mb_strtolower($this->limpiarTexto($texto), 'UTF-8');
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    private function valor(array $fila, $columna)
    {
        if ($columna === null || !isset($fila[$columna])) {
            return '';
        }
        return trim((string) $fila[$columna]);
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
