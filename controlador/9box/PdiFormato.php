<?php

require_once __DIR__ . '/PDFPdiControlador.php';
require_once __DIR__ . '/PdiFormatoExcel.php';
require_once __DIR__ . '/../../modeloNegocio/9box/PdiNegocio.php';

/**
 * Formato del PDI 70-20-10 para descargar en PDF o Excel (diseño moderno del formato de Talento Humano
 * "PDI Geólogo de Desarrollo Senior"): datos del colaborador, modelo 70-20-10 del periodo, plan de accion por
 * dimension (competencia, lineamiento, actividad, indicador, peso y fecha de cumplimiento), seguimientos,
 * aprobaciones y compromisos.
 * Parte del detalle del plan que arma PdiNegocio::obtenerDetalle (ya valida que el usuario tenga acceso al plan).
 */
class PdiFormato
{
    const LOGO = __DIR__ . '/../../vistas/images/logoOlympic_formato.png';
    const ESTADOS = [
        'BORRADOR' => ['Borrador', '8A94A6'], 'PENDIENTE_APROBACION' => ['Pendiente de aprobación', 'F5A623'],
        'EN_REVISION_TH' => ['En revisión de Talento Humano', '5B8DEF'], 'OBSERVADO' => ['Rechazado', 'EF6461'],
        'VIGENTE' => ['Vigente', '2E9E6A'], 'CERRADO' => ['Cerrado', '13213C'],
    ];
    const ESTADOS_ACTIVIDAD = ['PLANIFICADO' => 'Planificado', 'SIN_INICIAR' => 'Sin iniciar', 'EN_PROGRESO' => 'En progreso', 'COMPLETADO' => 'Completado'];
    const NOTAS = [
        'El jefe directo hará seguimiento permanente al PDI. Asimismo, el colaborador se compromete al desarrollo y cumplimiento del PDI asignado.',
        'El PDI está orientado a asegurar el mejor desempeño del colaborador en la posición que desarrolla.',
    ];

    /** ['nombre', 'base64'] del formato en PDF ($formato = 'PDF') o Excel. */
    public static function generar(array $detalle, $formato)
    {
        $datos = self::preparar($detalle);
        $nombre = 'PDI_' . self::slug($datos['colaborador']) . '_' . self::slug($datos['periodo']);
        if (strtoupper((string) $formato) === 'PDF') {
            return ['nombre' => $nombre . '.pdf', 'base64' => base64_encode(PDFPdiControlador::generar($datos))];
        }
        return PdiFormatoExcel::generar($datos, $nombre . '.xlsx');
    }

    /** Datos del formato, comunes al PDF y al Excel. */
    private static function preparar(array $detalle)
    {
        $p = $detalle['pdi'];
        $dimensiones = [];
        foreach ($detalle['dimensiones'] as $d) {
            $dimensiones[(int) $d['id']] = ['nombre' => $d['nombre'], 'descripcion' => (string) $d['descripcion'],
                'color' => self::color($d['color'], '5B8DEF'), 'peso' => (float) $d['peso'], 'asignado' => 0.0, 'actividades' => []];
        }
        $proximo = null;
        foreach ($detalle['actividades'] as $a) {
            $id = (int) $a['pdi_dimension_id'];
            if (!isset($dimensiones[$id])) {
                continue;
            }
            $actividad = [
                'competencia' => (string) $a['competencia'], 'lineamiento' => (string) $a['lineamiento'], 'actividad' => (string) $a['actividad'],
                'indicador' => (string) $a['indicador'], 'peso' => (float) $a['peso'], 'fecha' => (string) $a['fecha_cumplimiento'],
                'estado' => isset(self::ESTADOS_ACTIVIDAD[$a['estado']]) ? self::ESTADOS_ACTIVIDAD[$a['estado']] : (string) $a['estado'],
                'completada' => $a['estado'] === 'COMPLETADO', 'avance' => (int) $a['avance'],
            ];
            $dimensiones[$id]['actividades'][] = $actividad;
            $dimensiones[$id]['asignado'] += $actividad['peso'];
            $fecha = $actividad['fecha'] === '' ? null : DateTime::createFromFormat('d/m/Y', $actividad['fecha']);
            if ($fecha && !$actividad['completada'] && ($proximo === null || $fecha < $proximo['orden'])) {
                $proximo = ['orden' => $fecha, 'fecha' => $actividad['fecha'], 'actividad' => $actividad['actividad']];
            }
        }
        $estado = isset(self::ESTADOS[$p['estado']]) ? self::ESTADOS[$p['estado']] : [$p['estado'], '8A94A6'];

        return [
            'colaborador' => self::limpio($p['nombres']), 'documento' => (string) $p['documento_numero'], 'puesto' => self::limpio($p['puesto']),
            'area' => self::limpio($p['area']), 'lider' => self::limpio($p['lider']), 'periodo' => (string) $p['periodo'],
            'estado' => $p['estado'], 'estadoNombre' => $estado[0], 'estadoColor' => $estado[1],
            'resultado' => ['texto' => (string) $detalle['resultado']['texto'], 'color' => self::color($detalle['resultado']['color'], '8A94A6')],
            'fechaRegistro' => (string) $p['fecha_registro'],
            'dimensiones' => array_values($dimensiones),
            'totalActividades' => count($detalle['actividades']),
            'pesoTotal' => (float) $detalle['avance']['peso'],
            'avance' => (float) $detalle['avance']['general'],
            'proximo' => $proximo,
            'aprobaciones' => self::aprobaciones($p, isset($detalle['flujo']) ? $detalle['flujo'] : PdiNegocio::FLUJO_JEFE),
            'observacion' => $p['estado'] === 'OBSERVADO' ? trim((string) $p['observacion_th']) : '',
            'seguimientos' => array_map(function ($s) {
                return ['fecha' => $s['fecha'], 'avance' => (float) $s['avance'], 'comentario' => self::comentarioSeguimiento($s),
                    'usuario' => (string) (empty($s['usuario_nombre']) ? $s['usuario'] : $s['usuario_nombre'])];
            }, $detalle['seguimientos']),
            'notas' => self::NOTAS,
        ];
    }

    /**
     * Colaborador, lider directo y Talento Humano con el estado de su aprobacion, segun el flujo (PdiNegocio, PDI_FLUJO).
     * JEFE: el lider envia el plan, Talento Humano lo aprueba y desde entonces el colaborador lo inicia. CONSENSUADO: el
     * colaborador y el lider lo aprueban y Talento Humano lo valida.
     */
    private static function aprobaciones(array $p, $flujo)
    {
        $firma = function ($fecha, $texto, $pendiente = 'Pendiente de aprobación') {
            return empty($fecha) ? ['aprobado' => false, 'texto' => $pendiente] : ['aprobado' => true, 'texto' => $texto . ' el ' . $fecha];
        };
        $jefe = $flujo === PdiNegocio::FLUJO_JEFE;
        // Aprobado solo si quedo vigente o cerrado: en un plan rechazado y reenviado, la fecha es la del rechazo
        $aprobado = in_array($p['estado'], PdiNegocio::ESTADOS_PLAN_APROBADO, true) ? $p['fecha_revision_th'] : null;
        $th = $firma($aprobado, $jefe ? 'Aprobado' : 'Validado', $jefe ? 'Pendiente de aprobación' : 'Pendiente de validación');
        if ($p['estado'] === 'OBSERVADO' && !empty($p['fecha_revision_th'])) {
            $th = ['aprobado' => false, 'observado' => true, 'texto' => 'Rechazado el ' . $p['fecha_revision_th']];
        }
        return [
            array_merge(['rol' => 'Colaborador', 'nombre' => self::limpio($p['nombres'])], $jefe
                ? $firma($aprobado, 'Inicia su plan', 'Lo inicia al aprobarlo Talento Humano')
                : $firma($p['fecha_aprobacion_colaborador'], 'Aprobado')),
            array_merge(['rol' => 'Líder directo', 'nombre' => self::limpio($p['lider']) ?: 'Sin líder asignado'], $jefe
                ? $firma($p['fecha_aprobacion_lider'], 'Enviado a Talento Humano', 'Pendiente de envío a Talento Humano')
                : $firma($p['fecha_aprobacion_lider'], 'Aprobado')),
            array_merge(['rol' => 'Talento Humano', 'nombre' => self::limpio($p['revisor_th']) ?: 'Talento Humano'], $th),
        ];
    }

    /** Comentario del seguimiento seguido de los nombres de las evidencias que se cargaron con el. */
    private static function comentarioSeguimiento(array $s)
    {
        $comentario = trim((string) $s['comentario']);
        $evidencias = empty($s['evidencias']) ? [] : array_column($s['evidencias'], 'nombre');
        if (empty($evidencias)) {
            return $comentario;
        }
        return ($comentario === '' ? '' : $comentario . "\n") . 'Evidencias: ' . implode(', ', $evidencias);
    }

    /* Apoyo comun de los dos formatos ---------------------------------------------------------------------- */

    /** Porcentaje sin decimales sobrantes: 70 -> "70%", 12.5 -> "12.5%". */
    public static function porcentaje($valor)
    {
        return rtrim(rtrim(number_format((float) $valor, 2, '.', ''), '0'), '.') . '%';
    }

    /** Color hexadecimal de 6 digitos sin "#", o $defecto si no es valido. */
    public static function color($hex, $defecto)
    {
        $hex = strtoupper(ltrim((string) $hex, '#'));
        return preg_match('/^[0-9A-F]{6}$/', $hex) ? $hex : $defecto;
    }

    /** Mezcla el color con blanco: $blanco = 0.88 deja un tono suave para fondos. */
    public static function tono($hex, $blanco)
    {
        $c = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        return strtoupper(implode('', array_map(function ($v) use ($blanco) {
            return str_pad(dechex((int) round($v + (255 - $v) * $blanco)), 2, '0', STR_PAD_LEFT);
        }, $c)));
    }

    /** Mezcla el color con negro: $negro = 0.3 lo oscurece para texto sobre su tono suave. */
    public static function oscuro($hex, $negro)
    {
        $c = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        return strtoupper(implode('', array_map(function ($v) use ($negro) {
            return str_pad(dechex((int) round($v * (1 - $negro))), 2, '0', STR_PAD_LEFT);
        }, $c)));
    }

    public static function iniciales($nombre)
    {
        $partes = preg_split('/\s+/', trim($nombre));
        return mb_strtoupper(mb_substr($partes[0], 0, 1, 'UTF-8') . (isset($partes[1]) ? mb_substr($partes[1], 0, 1, 'UTF-8') : ''), 'UTF-8');
    }

    /** Texto sin espacios repetidos ni al inicio o al final. */
    private static function limpio($texto)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    private static function slug($texto)
    {
        $texto = strtr(trim($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I',
            'Ó' => 'O', 'Ú' => 'U', 'ñ' => 'n', 'Ñ' => 'N', 'ü' => 'u', 'Ü' => 'U']);
        return trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $texto), '_');
    }
}
