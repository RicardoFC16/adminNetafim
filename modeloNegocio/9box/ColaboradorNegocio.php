<?php

require_once __DIR__ . '/../../modelo/9box/Colaborador.php';
require_once __DIR__ . '/../../modelo/9box/Cargo.php';
require_once __DIR__ . '/../../modelo/9box/ParametroSistema.php';
require_once __DIR__ . '/../../modeloNegocio/core/ModeloNegocioBase.php';
require_once __DIR__ . '/../../modeloNegocio/core/ValidacionesNegocio.php';
require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';

/**
 * Mantenedor de colaboradores. Reemplaza la carga por Excel y la sincronizacion por base de datos:
 * la persona, su usuario de acceso y el perfil Trabajador se gestionan desde la pantalla.
 * El segundo evaluador (N+1) de cada colaborador lo registra Talento Humano aqui, uno a uno o con Excel; la evaluacion
 * de competencias nace con el (ver AsignarEvaluacionNegocio y la parte 65 del script).
 */
class ColaboradorNegocio extends ModeloNegocioBase
{
    use ValidacionesNegocio;

    const TIPOS_DOCUMENTO = ['DNI' => 'DNI', 'CE_' => 'Carné de extranjería'];
    /** Historial de sincronización: filas por página (por defecto y máximo) y valores de sus filtros. */
    const HISTORIAL_SYNC_TAMANIO_PAGINA = 20;
    const HISTORIAL_SYNC_TAMANIO_MAXIMO = 100;
    const HISTORIAL_SYNC_ESTADOS = ['COMPLETADA', 'ERROR'];
    const HISTORIAL_SYNC_ORIGENES = ['MANUAL', 'PROGRAMADA'];
    /**
     * Columnas del Excel con el segundo evaluador (N+1) de cada colaborador: se exportan y se importan. Por defecto se
     * ubica por su nombre completo; con SEGUNDO_EVALUADOR_IMPORTAR_CODIGO = 1, también por su DNI o código SAP.
     */
    const COLUMNA_SEGUNDO_EVALUADOR = 'Segundo evaluador (DNI o código SAP)';
    const COLUMNA_SEGUNDO_EVALUADOR_NOMBRE = 'Segundo evaluador (nombres y apellidos)';
    const PARAM_SEGUNDO_EVALUADOR_CODIGO = 'SEGUNDO_EVALUADOR_IMPORTAR_CODIGO';
    /** Filas del Excel en las que se busca la cabecera al importar. */
    const FILAS_CABECERA_IMPORTACION = 5;
    /** Cambios y errores de la importación que se muestran en pantalla (todos van en el Excel de detalle). */
    const FILAS_MUESTRA_IMPORTACION = 20;
    /** Qué hace cada fila del Excel con el segundo evaluador (detalle de la vista previa y del resultado). */
    const ACCIONES_SEGUNDO_EVALUADOR = ['asignados' => 'Asignar', 'cambiados' => 'Cambiar', 'quitados' => 'Quitar'];

    /** SEGUNDO_EVALUADOR_IMPORTAR_CODIGO leído una vez por petición. */
    private $porCodigo = null;

    /**
     * @return ColaboradorNegocio
     */
    static function create()
    {
        return parent::create();
    }

    public function listar()
    {
        return Colaborador::create()->listar();
    }

    public function obtenerConfiguracionesIniciales()
    {
        return [
            'colaboradores' => $this->listar(),
            'empresas' => Colaborador::create()->obtenerEmpresas(),
            'areas' => Colaborador::create()->obtenerAreas(),
            'subAreas' => Colaborador::create()->obtenerSubAreas(),
            'cargos' => Colaborador::create()->obtenerCargos(),
            // El Excel del segundo evaluador también acepta DNI o código SAP (si no, solo el nombre completo)
            'segundoEvaluadorPorCodigo' => $this->segundoEvaluadorPorCodigo(),
        ];
    }

    public function obtenerXId($id)
    {
        $respuesta = Colaborador::create()->obtenerXId((int) $id);
        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException('El colaborador no existe.');
        }
        return $respuesta;
    }

    /**
     * @param array $datos tipoDocumento, documento, nombres, codigoSap, sexo, fechaIngreso (dd/mm/aaaa),
     *                     correo, celular, empresaId, areaId, subAreaId, cargoId, usuario
     */
    public function guardar($id, array $datos, $usuarioCreacion)
    {
        $texto = function ($clave) use ($datos) {
            return isset($datos[$clave]) ? trim((string) $datos[$clave]) : '';
        };

        $tipoDocumento = $texto('tipoDocumento');
        $documento = strtoupper($texto('documento'));
        $nombres = mb_strtoupper(preg_replace('/\s+/', ' ', $texto('nombres')), 'UTF-8');
        $codigoSap = $texto('codigoSap');
        $sexo = strtoupper($texto('sexo'));
        $fechaIngreso = $texto('fechaIngreso');
        $correo = strtolower($texto('correo'));
        $celular = $texto('celular');
        $usuario = strtolower($texto('usuario'));
        $empresaId = (int) $texto('empresaId');
        $areaId = (int) $texto('areaId');
        $subAreaId = (int) $texto('subAreaId');
        $cargoId = (int) $texto('cargoId');

        if (!array_key_exists($tipoDocumento, self::TIPOS_DOCUMENTO)) {
            throw new WarningException('Seleccione el tipo de documento.');
        }
        if ($tipoDocumento === 'DNI' && !preg_match('/^\d{8}$/', $documento)) {
            throw new WarningException('El DNI debe tener 8 dígitos.');
        }
        if ($tipoDocumento === 'CE_' && !preg_match('/^[A-Z0-9]{4,12}$/', $documento)) {
            throw new WarningException('El carné de extranjería debe tener entre 4 y 12 letras o números.');
        }
        if ($nombres === '') {
            throw new WarningException('Ingrese los apellidos y nombres.');
        }
        if (mb_strlen($nombres, 'UTF-8') > 300) {
            throw new WarningException('Los apellidos y nombres no pueden superar los 300 caracteres.');
        }
        if (strlen($codigoSap) > 45) {
            throw new WarningException('El código SAP no puede superar los 45 caracteres.');
        }
        if ($sexo !== '' && !in_array($sexo, ['M', 'F'], true)) {
            throw new WarningException('Seleccione un sexo válido.');
        }

        $fechaIngresoBD = null;
        if ($fechaIngreso !== '') {
            $fecha = DateTime::createFromFormat('!d/m/Y', $fechaIngreso);
            if ($fecha === false || $fecha->format('d/m/Y') !== $fechaIngreso) {
                throw new WarningException('La fecha de ingreso debe tener el formato dd/mm/aaaa.');
            }
            $fechaIngresoBD = $fecha->format('Y-m-d');
        }

        if ($correo !== '' && (strlen($correo) > 100 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false)) {
            throw new WarningException('Ingrese un correo electrónico válido.');
        }
        if ($celular !== '' && !preg_match('/^[0-9+ ]{6,20}$/', $celular)) {
            throw new WarningException('Ingrese un celular válido (solo números, máx. 20).');
        }
        if ($usuario !== '' && !preg_match('/^[a-z0-9._-]{1,30}$/', $usuario)) {
            throw new WarningException('El usuario de acceso solo puede tener letras, números, punto, guion o guion bajo (máx. 30).');
        }
        if ($empresaId <= 0) {
            throw new WarningException('Seleccione la empresa.');
        }
        if ($areaId <= 0) {
            throw new WarningException('Seleccione el área.');
        }
        if ($cargoId <= 0) {
            throw new WarningException('Seleccione el puesto.');
        }

        $respuesta = Colaborador::create()->guardar(
            ObjectUtil::isEmpty($id) ? null : (int) $id,
            $tipoDocumento,
            $documento,
            $nombres,
            $codigoSap === '' ? null : $codigoSap,
            $sexo === '' ? null : $sexo,
            $fechaIngresoBD,
            $correo === '' ? null : $correo,
            $celular === '' ? null : $celular,
            $empresaId,
            $areaId,
            $subAreaId > 0 ? $subAreaId : null,
            $cargoId,
            $usuario === '' ? null : $usuario,
            $usuarioCreacion
        );
        return $this->validarRespuesta($respuesta);
    }

    public function cambiarEstado($id, $estado, $usuarioId)
    {
        $estado = (int) $estado;
        if (!in_array($estado, [1, 2], true)) {
            throw new WarningException('Estado no válido.');
        }
        $respuesta = Colaborador::create()->cambiarEstado((int) $id, $estado, $usuarioId);
        return $this->validarRespuesta($respuesta);
    }

    public function exportar()
    {
        $niveles = [];
        foreach ((array) Colaborador::create()->obtenerNiveles() as $nivel) {
            $niveles[$nivel['id']] = 'Nivel ' . $nivel['numero'] . ' - ' . $nivel['nombre'] . ' (' . $nivel['grado'] . ')';
        }
        // Segundo evaluador: su nombre completo y, si se importa también por código, su DNI o código SAP
        $porCodigo = $this->segundoEvaluadorPorCodigo();
        $filas = [];
        foreach ((array) $this->listar() as $dato) {
            $filas[] = array_merge([
                isset(self::TIPOS_DOCUMENTO[$dato['tipo_documento']]) ? self::TIPOS_DOCUMENTO[$dato['tipo_documento']] : $dato['tipo_documento'],
                $dato['documento_numero'],
                $dato['nombres'],
                $dato['codigo_sap'],
                $dato['sexo'],
                $dato['fecha_ingreso'],
                $dato['correo_electronico'],
                $dato['celular'],
                $dato['empresa'],
                $dato['area'],
                $dato['sub_area'],
                $dato['puesto'],
                $dato['jefe'],
            ], $porCodigo ? [$dato['segundo_evaluador_codigo']] : [], [
                $dato['segundo_evaluador'],
                $dato['usuario'],
                $dato['estado'] == '1' ? 'Activo' : 'Inactivo',
                isset($niveles[$dato['nivel_id']]) ? $niveles[$dato['nivel_id']] : '',
                (int) $dato['funciones'],
                isset(self::ESTADOS_DATOS[$dato['estado_datos']]) ? self::ESTADOS_DATOS[$dato['estado_datos']] : $dato['estado_datos'],
                $dato['origen'] === 'MANUAL' ? 'Manual' : 'SAP',
            ]);
        }
        $libro = ExcelArchivoUtil::crearLibro('Colaboradores',
            array_merge(['Tipo de documento', 'Documento', 'Apellidos y nombres', 'Código SAP', 'Sexo', 'Fecha de ingreso',
                'Correo', 'Celular', 'Empresa', 'Área', 'Sub-área', 'Puesto', 'Jefe directo'],
                $porCodigo ? [self::COLUMNA_SEGUNDO_EVALUADOR] : [],
                [self::COLUMNA_SEGUNDO_EVALUADOR_NOMBRE, 'Usuario', 'Estado', 'Nivel del puesto', 'Funciones del puesto', 'Estado de datos', 'Origen']),
            $filas, array_merge([18, 14, 40, 14, 6, 14, 32, 14, 22, 30, 30, 35, 40], $porCodigo ? [22] : [], [40, 20, 10, 40, 12, 16, 10]));
        return ExcelArchivoUtil::libroABase64($libro, 'colaboradores_' . date('Ymd_His') . '.xlsx');
    }

    /* Segundo evaluador (N+1) ------------------------------------------------------------------------------------- */

    /**
     * Guarda (o quita, con $evaluadorId vacío) el segundo evaluador de un colaborador desde la pantalla. No lo marca
     * como registro manual: SAP lo sigue actualizando. Si su evaluación de competencias del período abierto pasó al
     * nuevo evaluador, se le avisa por correo.
     */
    public function guardarSegundoEvaluador($personaId, $evaluadorId, $usuarioId)
    {
        $personaId = (int) $personaId;
        $evaluadorId = (int) $evaluadorId > 0 ? (int) $evaluadorId : null;
        $respuesta = $this->validarRespuesta(Colaborador::create()->guardarSegundoEvaluador($personaId, $evaluadorId, $usuarioId));
        if ($evaluadorId !== null && (int) $respuesta[0]['vout_evaluaciones'] > 0) {
            $colaborador = $this->obtenerXId($personaId)[0];
            $this->avisarSegundosEvaluadores([(int) $respuesta[0]['vout_evaluador_usuario_id'] => [
                ['nombre' => $colaborador['nombres'], 'puesto' => $this->puestoDe($colaborador['cargo_id'])]]], $usuarioId);
        }
        return $respuesta;
    }

    /**
     * Un correo a cada segundo evaluador con sus colaboradores ([usuario_id => [['nombre', 'puesto'], ...]]); devuelve
     * cuántos se enviaron. Se carga aquí y no al inicio: la sincronización programada con SAP también usa esta clase.
     */
    private function avisarSegundosEvaluadores(array $avisos, $usuarioId)
    {
        if (empty($avisos)) {
            return 0;
        }
        require_once __DIR__ . '/AsignarEvaluacionNegocio.php';
        return AsignarEvaluacionNegocio::create()->notificarSegundosEvaluadores($avisos, $usuarioId);
    }

    /**
     * Importa el segundo evaluador desde el Excel exportado (o uno con la columna "Documento" o "Código SAP" del
     * colaborador y la del segundo evaluador). El colaborador se ubica por su documento o código SAP. El segundo
     * evaluador, por su nombre completo en "Segundo evaluador (nombres y apellidos)": nombres, apellido paterno y
     * apellido materno, sin comas (estándar de Talento Humano; también se reconoce en el orden en que se exporta). Con
     * SEGUNDO_EVALUADOR_IMPORTAR_CODIGO = 1 también por "Segundo evaluador (DNI o código SAP)", que tiene prioridad.
     * Un valor que corresponde a dos personas distintas se rechaza.
     * Una celda vacía QUITA el segundo evaluador del colaborador de esa fila (Richard, 27/11/2026: el archivo exportado
     * trae el de cada uno; vaciarla es quitarlo). Los colaboradores que no están en el archivo no cambian. Si la columna
     * viene vacía en todas las filas (varias) no se importa nada: lo más probable es que se vació por error y quitaría a
     * todos. Al final, un correo a cada evaluador con los colaboradores cuya evaluación del período abierto se le asignó.
     *
     * @return array asignados, cambiados, quitados, sinCambios, evaluaciones, conservadas, correos, cambios (los
     *               primeros: fila, colaborador, antes, después, acción) y totalCambios, filasConError, errores (fila,
     *               colaborador, segundo evaluador, observación) y archivoDetalle (cambios y errores)
     */
    public function importarSegundoEvaluador($fileData, $usuarioId)
    {
        $porCodigo = $this->segundoEvaluadorPorCodigo();
        list($hoja, $columnas) = $this->ubicarHojaSegundoEvaluador(ExcelArchivoUtil::leerHojasArchivoSubido($fileData), $porCodigo);
        $filas = $this->leerFilasSegundoEvaluador($hoja, $columnas, $porCodigo);
        if (empty($filas)) {
            throw new WarningException('El archivo no tiene colaboradores para importar.');
        }
        $conEvaluador = array_filter($filas, function ($f) {
            return $f['evaluador'] !== '';
        });
        if (count($filas) > 1 && empty($conEvaluador)) {
            throw new WarningException('La columna del segundo evaluador está vacía en todas las filas: no se importó nada, porque se le quitaría el segundo '
                . 'evaluador a todos los colaboradores del archivo. Verifique que sea el archivo correcto. Para quitarlo a algunos, deje vacía solo su celda.');
        }
        $personas = $this->indicePersonas();
        $conteo = ['asignados' => 0, 'cambiados' => 0, 'quitados' => 0, 'sinCambios' => 0, 'evaluaciones' => 0, 'conservadas' => 0];
        $cambios = [];
        $errores = [];
        $vistos = [];
        $avisos = [];
        foreach ($filas as $f) {
            $colaborador = $this->ubicarColaboradorFila($personas, $f['documento'], $f['sap'], $f['clave']);
            if (is_string($colaborador)) {
                $errores[] = [$f['fila'], implode(' / ', array_filter([$f['documento'], $f['sap'], $f['clave']], 'strlen')), $f['evaluador'], $colaborador];
                continue;
            }
            // Celda vacía: quitarle el segundo evaluador
            $persona = null;
            if ($f['evaluador'] !== '') {
                $persona = $this->ubicarSegundoEvaluadorFila($personas, $colaborador, $f['evaluadorCodigo'], $f['evaluadorNombre']);
                if (is_string($persona)) {
                    $errores[] = [$f['fila'], $colaborador['nombres'], $f['evaluador'], $persona];
                    continue;
                }
            }
            $nuevo = $persona === null ? 0 : (int) $persona['id'];
            if (isset($vistos[$colaborador['id']]) && $vistos[$colaborador['id']] !== $nuevo) {
                $errores[] = [$f['fila'], $colaborador['nombres'], $f['evaluador'], 'El colaborador se repite en el archivo con otro segundo evaluador'
                    . ($nuevo === 0 || $vistos[$colaborador['id']] === 0 ? ' (en una de sus filas está vacío)' : '') . ': se aplicó solo la primera fila.'];
                continue;
            }
            $vistos[$colaborador['id']] = $nuevo;
            $this->aplicarFilaSegundoEvaluador($f['fila'], $colaborador, $persona, $usuarioId, $conteo, $cambios, $errores, $avisos);
        }
        $conteo['correos'] = $this->avisarSegundosEvaluadores($avisos, $usuarioId);
        return array_merge($conteo, [
            'cambios' => array_slice($cambios, 0, self::FILAS_MUESTRA_IMPORTACION),
            'totalCambios' => count($cambios),
            'filasConError' => count($errores),
            'errores' => array_slice($errores, 0, self::FILAS_MUESTRA_IMPORTACION),
            'archivoDetalle' => $this->archivoDetalleSegundoEvaluador($cambios, $errores),
        ]);
    }

    /**
     * Filas del Excel con datos: fila (número en el Excel), documento, sap y clave del colaborador, y su segundo evaluador
     * (evaluadorCodigo, evaluadorNombre y el que se usa, evaluador). Con la carga por código activada, un número en la
     * columna del nombre se toma como DNI o código SAP.
     */
    private function leerFilasSegundoEvaluador(array $hoja, array $columnas, $porCodigo)
    {
        $filas = [];
        for ($i = $columnas['cabecera'] + 1; $i < count($hoja); $i++) {
            $f = [
                'fila' => $i + 1,
                'documento' => $this->celda($hoja[$i], $columnas['documento']),
                'sap' => $this->celda($hoja[$i], $columnas['sap']),
                'clave' => $this->celda($hoja[$i], $columnas['colaborador']),
                'evaluadorCodigo' => $porCodigo ? $this->celda($hoja[$i], $columnas['evaluador']) : '',
                'evaluadorNombre' => $this->celda($hoja[$i], $columnas['evaluadorNombre']),
            ];
            if ($porCodigo && $f['evaluadorCodigo'] === '' && preg_match('/^[0-9 .]+$/', $f['evaluadorNombre']) === 1) {
                list($f['evaluadorCodigo'], $f['evaluadorNombre']) = [$f['evaluadorNombre'], ''];
            }
            $f['evaluador'] = $f['evaluadorCodigo'] !== '' ? $f['evaluadorCodigo'] : $f['evaluadorNombre'];
            if ($f['documento'] !== '' || $f['sap'] !== '' || $f['clave'] !== '' || $f['evaluador'] !== '') {
                $filas[] = $f;
            }
        }
        return $filas;
    }

    /**
     * Segundo evaluador de la fila: por su DNI o código SAP o por su nombre. Si el nombre es el de su segundo evaluador
     * actual, se mantiene aunque otro colaborador se llame igual (el archivo exportado se puede volver a importar sin
     * errores por homónimos). Devuelve la persona o el texto del error.
     */
    private function ubicarSegundoEvaluadorFila(array $personas, array $colaborador, $evaluadorCodigo, $evaluadorNombre)
    {
        if ($evaluadorCodigo !== '') {
            return $this->ubicarPersona($personas, $evaluadorCodigo, 'el segundo evaluador');
        }
        if (!ObjectUtil::isEmpty($colaborador['segundo_evaluador_id'])
            && $this->claveNombre($evaluadorNombre) === $this->claveNombre($colaborador['segundo_evaluador'])) {
            return ['id' => $colaborador['segundo_evaluador_id'], 'nombres' => $colaborador['segundo_evaluador']];
        }
        return $this->ubicarPersonaPorNombre($personas, $evaluadorNombre);
    }

    /**
     * Guarda el segundo evaluador de una fila del Excel ($persona null = quitarlo) y anota el resultado en $conteo,
     * $cambios (fila, colaborador, antes, después, acción), $errores y $avisos (correo al evaluador). El colaborador
     * sin segundo evaluador cuya fila viene vacía no se toca.
     */
    private function aplicarFilaSegundoEvaluador($fila, array $colaborador, $persona, $usuarioId, array &$conteo, array &$cambios, array &$errores, array &$avisos)
    {
        $antes = ObjectUtil::isEmpty($colaborador['segundo_evaluador_id']) ? null : (string) $colaborador['segundo_evaluador'];
        if ($persona === null && $antes === null) {
            $conteo['sinCambios']++;
            return;
        }
        $respuesta = Colaborador::create()->guardarSegundoEvaluador($colaborador['id'], $persona === null ? null : $persona['id'], $usuarioId);
        if (ObjectUtil::isEmpty($respuesta) || (int) $respuesta[0]['vout_exito'] !== 1) {
            $errores[] = [$fila, $colaborador['nombres'], $persona === null ? '' : $persona['nombres'],
                ObjectUtil::isEmpty($respuesta) ? 'No se pudo guardar.' : $respuesta[0]['vout_mensaje']];
            return;
        }
        $r = $respuesta[0];
        $conteo['conservadas'] += (int) $r['vout_conservadas'];
        if ((int) $r['vout_cambio'] === 0) {
            $conteo['sinCambios']++;
            return;
        }
        $accion = $persona === null ? 'quitados' : ($antes === null ? 'asignados' : 'cambiados');
        $conteo[$accion]++;
        $conteo['evaluaciones'] += (int) $r['vout_evaluaciones'];
        $cambios[] = [$fila, $colaborador['nombres'], (string) $antes, $persona === null ? '' : $persona['nombres'], self::ACCIONES_SEGUNDO_EVALUADOR[$accion]];
        if ($persona !== null && (int) $r['vout_evaluaciones'] > 0) {
            $avisos[(int) $r['vout_evaluador_usuario_id']][] = ['nombre' => $colaborador['nombres'], 'puesto' => $colaborador['puesto']];
        }
    }

    /** Excel con todos los cambios de la importación y, en otra hoja, las filas con error. */
    private function archivoDetalleSegundoEvaluador(array $cambios, array $errores)
    {
        if (empty($cambios) && empty($errores)) {
            return null;
        }
        $hojaErrores = ['Errores', ['Fila', 'Colaborador', 'Segundo evaluador', 'Observación'], $errores, [8, 45, 30, 70]];
        $libro = empty($cambios)
            ? ExcelArchivoUtil::crearLibro($hojaErrores[0], $hojaErrores[1], $hojaErrores[2], $hojaErrores[3])
            : ExcelArchivoUtil::crearLibro('Cambios', ['Fila', 'Colaborador', 'Segundo evaluador actual', 'Segundo evaluador nuevo', 'Acción'],
                $cambios, [8, 45, 45, 45, 12]);
        if (!empty($cambios) && !empty($errores)) {
            ExcelArchivoUtil::agregarHoja($libro, $hojaErrores[0], $hojaErrores[1], $hojaErrores[2], $hojaErrores[3]);
        }
        return ExcelArchivoUtil::libroABase64($libro, 'importacion_segundo_evaluador_' . date('Ymd_His') . '.xlsx');
    }

    /**
     * Primera hoja con la columna del segundo evaluador (por nombre: "Segundo evaluador (nombres y apellidos)",
     * "Segundo evaluador", "Evaluador asignado" o "N+1"; por código, si $porCodigo: "Segundo evaluador (DNI o código
     * SAP)") y la del colaborador ("Documento", "Código SAP" o "Colaborador (DNI o código SAP)"), en las primeras filas.
     */
    private function ubicarHojaSegundoEvaluador(array $hojas, $porCodigo)
    {
        foreach ($hojas as $hoja) {
            foreach (array_slice($hoja['filas'], 0, self::FILAS_CABECERA_IMPORTACION) as $indice => $cabecera) {
                $columnas = ['cabecera' => $indice, 'documento' => null, 'sap' => null, 'colaborador' => null, 'evaluador' => null, 'evaluadorNombre' => null];
                foreach ($cabecera as $j => $texto) {
                    $texto = ExcelArchivoUtil::normalizarCabecera($texto);
                    $esCodigo = preg_match('/\b(dni|documento|sap|codigo)\b/', $texto) === 1;
                    $esEvaluador = strpos($texto, 'segundo evaluador') !== false || strpos($texto, 'evaluador asignado') !== false
                        || preg_match('/^n\s*\+\s*1\b/', $texto) === 1;
                    if ($esEvaluador) {
                        if ($esCodigo && $columnas['evaluador'] === null) {
                            $columnas['evaluador'] = $j;
                        } elseif (!$esCodigo && $columnas['evaluadorNombre'] === null) {
                            $columnas['evaluadorNombre'] = $j;
                        }
                    } elseif (in_array($texto, ['documento', 'dni', 'n° de documento', 'numero de documento'], true) && $columnas['documento'] === null) {
                        $columnas['documento'] = $j;
                    } elseif ($texto === 'codigo sap' && $columnas['sap'] === null) {
                        $columnas['sap'] = $j;
                    } elseif (strpos($texto, 'colaborador') !== false && $esCodigo && $columnas['colaborador'] === null) {
                        $columnas['colaborador'] = $j;
                    }
                }
                $conEvaluador = $columnas['evaluadorNombre'] !== null || ($porCodigo && $columnas['evaluador'] !== null);
                if ($conEvaluador && ($columnas['documento'] !== null || $columnas['sap'] !== null || $columnas['colaborador'] !== null)) {
                    return [$hoja['filas'], $columnas];
                }
            }
        }
        throw new WarningException('El archivo debe tener la columna "' . self::COLUMNA_SEGUNDO_EVALUADOR_NOMBRE . '"'
            . ($porCodigo ? ' (o "' . self::COLUMNA_SEGUNDO_EVALUADOR . '")' : '')
            . ' y la del colaborador ("Documento" o "Código SAP"). Use el archivo exportado.');
    }

    /** Si el segundo evaluador también se importa por DNI o código SAP (SEGUNDO_EVALUADOR_IMPORTAR_CODIGO = 1). */
    private function segundoEvaluadorPorCodigo()
    {
        if ($this->porCodigo === null) {
            $this->porCodigo = (string) ParametroSistema::create()->obtenerValor(self::PARAM_SEGUNDO_EVALUADOR_CODIGO, '0') === '1';
        }
        return $this->porCodigo;
    }

    /** Colaboradores registrados (activos e inactivos) por documento, código SAP y nombre: [clave => [persona, ...]]. */
    private function indicePersonas()
    {
        $indice = ['documento' => [], 'sap' => [], 'nombre' => []];
        foreach ((array) $this->listar() as $p) {
            $documento = $this->claveDocumento($p['documento_numero']);
            if ($documento !== '') {
                $indice['documento'][$documento][] = $p;
            }
            $sap = $this->claveCodigo($p['codigo_sap']);
            if ($sap !== '') {
                $indice['sap'][$sap][] = $p;
            }
            $nombre = $this->claveNombre($p['nombres']);
            if ($nombre !== '') {
                $indice['nombre'][$nombre][] = $p;
            }
        }
        return $indice;
    }

    /**
     * Persona por su nombre completo. Talento Humano lo escribe con los nombres y luego el apellido paterno y el materno,
     * sin comas; en la base se guarda con los apellidos primero: se comparan las palabras sin tildes ni signos y en
     * cualquier orden. Si varias personas se llaman igual, se toma la única activa; si no, no se adivina. Devuelve la
     * persona o el texto del error (con una sugerencia si el nombre está incompleto o tiene una palabra de más).
     */
    private function ubicarPersonaPorNombre(array $personas, $nombre)
    {
        $clave = $this->claveNombre($nombre);
        $candidatos = $clave !== '' && isset($personas['nombre'][$clave]) ? $personas['nombre'][$clave] : [];
        if (count($candidatos) === 1) {
            return $candidatos[0];
        }
        if (count($candidatos) > 1) {
            $activos = array_values(array_filter($candidatos, function ($p) {
                return (string) $p['estado'] === '1';
            }));
            if (count($activos) === 1) {
                return $activos[0];
            }
            return 'Hay ' . count($candidatos) . ' colaboradores con el nombre ' . $nombre . ': asígnelo desde la pantalla (botón Segundo evaluador)'
                . ($this->segundoEvaluadorPorCodigo() ? ' o escriba su DNI.' : '.');
        }
        if (preg_match('/^[0-9 ]+$/', $clave) === 1) {
            return 'Escriba el nombre completo del segundo evaluador (nombres y apellidos, sin comas): la carga por DNI o código SAP no está activada.';
        }
        $parecido = $this->nombreParecido($personas, $clave);
        return 'No se encontró a ningún colaborador con el nombre ' . $nombre . '. Escriba sus nombres y apellidos completos, sin comas'
            . ($parecido === null ? '.' : ' (¿' . $parecido . '?).');
    }

    /**
     * Único colaborador activo cuyo nombre contiene todas las palabras escritas o está contenido en ellas (falta o sobra
     * un nombre o un apellido), para sugerirlo en el error; null si no hay uno solo.
     */
    private function nombreParecido(array $personas, $clave)
    {
        $palabras = $clave === '' ? [] : explode(' ', $clave);
        if (count($palabras) < 2) {
            return null;
        }
        $encontrados = [];
        foreach ($personas['nombre'] as $otra => $lista) {
            $otras = explode(' ', $otra);
            $comunes = count(array_intersect($palabras, $otras));
            if ($comunes >= 2 && ($comunes === count($palabras) || $comunes === count($otras))) {
                foreach ($lista as $p) {
                    if ((string) $p['estado'] === '1') {
                        $encontrados[$p['id']] = $p['nombres'];
                    }
                }
            }
        }
        return count($encontrados) === 1 ? reset($encontrados) : null;
    }

    /** Nombre comparable: en mayúsculas, sin tildes, comas ni signos, con sus palabras ordenadas (el orden no importa). */
    private function claveNombre($texto)
    {
        $texto = strtr(mb_strtoupper(trim((string) $texto), 'UTF-8'), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
        $palabras = preg_split('/[^A-Z0-9]+/', $texto, -1, PREG_SPLIT_NO_EMPTY);
        sort($palabras);
        return implode(' ', $palabras);
    }

    /**
     * Colaborador de la fila por su documento, su código SAP o la columna única "DNI o código SAP"; si el documento y
     * el código SAP indican personas distintas, es un error. Devuelve la persona o el texto del error.
     */
    private function ubicarColaboradorFila(array $personas, $documento, $codigoSap, $clave)
    {
        $porDocumento = $documento === '' ? null : $this->buscarPor($personas, 'documento', $documento);
        $porSap = $codigoSap === '' ? null : $this->buscarPor($personas, 'sap', $codigoSap);
        if (count((array) $porDocumento) > 1 || count((array) $porSap) > 1) {
            return 'El documento o el código SAP corresponde a varios colaboradores: corríjalo en la pantalla.';
        }
        if (!empty($porDocumento) && !empty($porSap) && $porDocumento[0]['id'] !== $porSap[0]['id']) {
            return 'El documento y el código SAP corresponden a colaboradores distintos.';
        }
        if (!empty($porDocumento) || !empty($porSap)) {
            return !empty($porDocumento) ? $porDocumento[0] : $porSap[0];
        }
        if ($clave !== '') {
            return $this->ubicarPersona($personas, $clave, 'el colaborador');
        }
        if ($documento === '' && $codigoSap === '') {
            return 'La fila no tiene el documento ni el código SAP del colaborador.';
        }
        return 'No se encontró al colaborador con ' . ($documento !== '' ? 'el documento ' . $documento : '')
            . ($documento !== '' && $codigoSap !== '' ? ' ni con ' : '') . ($codigoSap !== '' ? 'el código SAP ' . $codigoSap : '') . '.';
    }

    /**
     * Persona por un valor que puede ser su DNI o su código SAP: primero por documento y luego por código SAP. Si
     * coincide con dos personas distintas (una por cada dato, o un dato repetido) no se adivina: devuelve el error.
     */
    private function ubicarPersona(array $personas, $valor, $quien)
    {
        $candidatos = [];
        foreach (array_merge((array) $this->buscarPor($personas, 'documento', $valor), (array) $this->buscarPor($personas, 'sap', $valor)) as $p) {
            $candidatos[$p['id']] = $p;
        }
        if (count($candidatos) === 1) {
            return reset($candidatos);
        }
        return empty($candidatos)
            ? 'No se encontró ' . $quien . ' con el DNI o código SAP ' . $valor . '.'
            : 'El valor ' . $valor . ' corresponde a varias personas (por DNI y por código SAP): use el otro dato.';
    }

    /** Personas con ese documento o código SAP ($tipo: documento | sap). */
    private function buscarPor(array $personas, $tipo, $valor)
    {
        $clave = $tipo === 'documento' ? $this->claveDocumento($valor) : $this->claveCodigo($valor);
        return $clave !== '' && isset($personas[$tipo][$clave]) ? $personas[$tipo][$clave] : [];
    }

    /** Documento o código SAP comparable: sin espacios, en mayúsculas y sin el ".0" que deja un número de Excel. */
    private function claveCodigo($valor)
    {
        $valor = strtoupper(preg_replace('/\s+/', '', (string) $valor));
        return preg_match('/^\d+\.0+$/', $valor) ? substr($valor, 0, strpos($valor, '.')) : $valor;
    }

    /**
     * Documento comparable: además, sin ceros a la izquierda si es solo números. Excel guarda el DNI como número y
     * pierde esos ceros, y en la base hay documentos guardados con 8 y con 9 dígitos (000409050).
     */
    private function claveDocumento($valor)
    {
        $clave = $this->claveCodigo($valor);
        return ctype_digit($clave) ? ltrim($clave, '0') : $clave;
    }

    private function celda(array $fila, $columna)
    {
        return $columna === null || !isset($fila[$columna]) ? '' : trim((string) $fila[$columna]);
    }

    /** Nombre del puesto (para el aviso al segundo evaluador). */
    private function puestoDe($cargoId)
    {
        foreach ((array) Colaborador::create()->obtenerCargos() as $cargo) {
            if ((string) $cargo['id'] === (string) $cargoId) {
                return $cargo['descripcion'];
            }
        }
        return '';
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

    const ESTADOS_DATOS = ['COMPLETO' => 'Completo', 'PENDIENTE' => 'Pendiente', 'OBSERVADO' => 'Observado'];

    /** Indicadores, niveles y estado de la sincronizacion con SAP. */
    public function obtenerResumen()
    {
        $resumen = Colaborador::create()->obtenerResumen();
        $sincronizacion = Colaborador::create()->obtenerEstadoSincronizacion();
        return [
            'resumen' => ObjectUtil::isEmpty($resumen) ? null : $resumen[0],
            'niveles' => (array) Colaborador::create()->obtenerNiveles(),
            'sincronizacion' => ObjectUtil::isEmpty($sincronizacion) ? null : $sincronizacion[0],
        ];
    }

    public function obtenerHistorialSincronizacion()
    {
        return Colaborador::create()->obtenerHistorialSincronizacion(30);
    }

    /**
     * Página del historial de sincronización con el total que cumple los filtros (el historial crece con la tarea
     * diaria, por eso se pagina en el servidor). Filtros: desde/hasta (dd/mm/aaaa), estado, origen, soloCambios,
     * pagina (desde 0) y tamanio.
     */
    public function listarHistorialSincronizacion(array $filtros)
    {
        $desde = $this->fechaIso(isset($filtros['desde']) ? $filtros['desde'] : null, 'la fecha "desde"');
        $hasta = $this->fechaIso(isset($filtros['hasta']) ? $filtros['hasta'] : null, 'la fecha "hasta"');
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            throw new WarningException('La fecha "desde" no puede ser posterior a la fecha "hasta".');
        }
        $tamanio = isset($filtros['tamanio']) ? (int) $filtros['tamanio'] : 0;
        $tamanio = $tamanio > 0 ? min($tamanio, self::HISTORIAL_SYNC_TAMANIO_MAXIMO) : self::HISTORIAL_SYNC_TAMANIO_PAGINA;
        $pagina = isset($filtros['pagina']) ? max(0, (int) $filtros['pagina']) : 0;

        $filas = (array) Colaborador::create()->listarHistorialSincronizacion(
            $desde,
            $hasta,
            $this->valorDeLista(isset($filtros['estado']) ? $filtros['estado'] : '', self::HISTORIAL_SYNC_ESTADOS),
            $this->valorDeLista(isset($filtros['origen']) ? $filtros['origen'] : '', self::HISTORIAL_SYNC_ORIGENES),
            empty($filtros['soloCambios']) || $filtros['soloCambios'] === 'false' ? 0 : 1,
            $pagina * $tamanio,
            $tamanio
        );
        return ['total' => empty($filas) ? 0 : (int) $filas[0]['total'], 'filas' => $filas];
    }

    /** El valor si está en la lista permitida; null (sin filtro) si está vacío o no es válido. */
    private function valorDeLista($valor, array $permitidos)
    {
        $valor = strtoupper(trim((string) $valor));
        return in_array($valor, $permitidos, true) ? $valor : null;
    }

    /**
     * Ejecuta la sincronizacion con SAP (sincronizarPersonas) y la registra en el historial.
     * No lanza excepcion si falla, para que el registro del error se conserve: devuelve vout_exito = 0.
     */
    public function sincronizarSap($origen, $usuarioId)
    {
        $respuesta = Colaborador::create()->sincronizarSap($origen === 'PROGRAMADA' ? 'PROGRAMADA' : 'MANUAL', $usuarioId);
        if (ObjectUtil::isEmpty($respuesta)) {
            throw new WarningException('No se obtuvo respuesta de la base de datos.');
        }
        $exito = $respuesta[0]['vout_exito'] == 1;
        return [
            'exito' => $exito,
            'mensaje' => $respuesta[0]['vout_mensaje'] . ($exito ? $this->completarCategoriaPuestos() : ''),
            'resumen' => $this->obtenerResumen(),
        ];
    }

    /**
     * Despues de sincronizar: categoria de los puestos que no la tienen, segun el nivel de SAP de sus colaboradores
     * (nivel organizacional del tablero de indicadores). Si falla no deshace la sincronizacion; lo informa en el mensaje.
     */
    private function completarCategoriaPuestos()
    {
        try {
            $fila = Cargo::create()->completarCategoriaDesdeSap();
            $cargos = ObjectUtil::isEmpty($fila) ? 0 : (int) $fila[0]['vout_cargos'];
            return $cargos > 0 ? ' Nivel asignado a ' . $cargos . ' puesto(s) según su nivel de SAP.' : '';
        } catch (Exception $e) {
            return ' No se pudo asignar el nivel de los puestos sin nivel: ' . $e->getMessage();
        }
    }
}
