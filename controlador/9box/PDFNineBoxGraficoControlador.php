<?php

/*
 * PDF de los graficos 9Box de un equipo (inmediato, total, Talento Humano y Reporte general).
 * La matriz, sus ejes, cortes y cuadrantes salen de la configuracion del periodo del grafico.
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 */
require_once __DIR__ . '/PDFNineBoxBase.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/ReportesNegocio.php';
require_once __DIR__ . '/../../modelo/itec/Usuario.php';
require_once __DIR__ . '/../../modelo/9box/Indicadores.php';

class PDFNineBoxGraficoControlador extends PDFNineBoxBase
{
    /**
     * @param stdClass $data nineBox (valor = codigo del cuadrante, cantidad, usuarios[cod_ad]), usuariosTotal, usuariosFaltantes
     */
    public function dibujarGrafico($data, $periodoId)
    {
        $total = (int) $data->usuariosTotal;
        $faltantes = (array) $data->usuariosFaltantes;
        $conteos = [];
        $porCuadrante = [];
        foreach ((array) $data->nineBox as $item) {
            $conteos[$item['valor']] = (int) $item['cantidad'];
            $porCuadrante[$item['valor']] = $item['usuarios'];
        }
        $evaluados = $total - count($faltantes);

        // Resumen
        $y = $this->GetY();
        $ancho = ($this->anchoUtil() - 12) / 3;
        $this->tarjeta(self::MARGEN, $y, $ancho, 22, 'Colaboradores', (string) $total, 'en el gráfico', self::PRIMARIO);
        $this->tarjeta(self::MARGEN + $ancho + 6, $y, $ancho, 22, 'Con resultado completo', (string) $evaluados,
            $this->porcentaje($evaluados, $total) . '% del total', [46, 158, 106]);
        $this->tarjeta(self::MARGEN + 2 * ($ancho + 6), $y, $ancho, 22, 'Pendientes de evaluación', (string) count($faltantes),
            $this->porcentaje(count($faltantes), $total) . '% del total', [245, 166, 35]);
        $this->SetY($y + 26);

        $this->seccion('Matriz 9Box');
        $this->matriz($periodoId, null, $conteos, $total);

        if (!empty($porCuadrante)) {
            $this->seccion('Colaboradores por cuadrante');
            $cuadrantes = NineBoxNegocio::create()->obtenerConfiguracion($periodoId)['cuadrantes'];
            $porCodigo = [];
            foreach ($cuadrantes as $c) {
                $porCodigo[$c['codigo']] = $c;
            }
            ksort($porCuadrante);
            foreach ($porCuadrante as $codigo => $usuarios) {
                $c = isset($porCodigo[$codigo]) ? $porCodigo[$codigo] : ['color' => 'C8CDD7', 'titulo' => ''];
                $this->bloqueColor($c['color'], $codigo . ' · ' . $c['titulo'] . '  (' . count($usuarios) . ' · ' . $this->porcentaje(count($usuarios), $total) . '%)',
                    implode('  ·  ', array_map(function ($u) {
                        return $u['cod_ad'];
                    }, $usuarios)));
            }
        }

        if (!empty($faltantes)) {
            $this->seccion('Pendientes de evaluación');
            $this->bloqueColor('B6C0CF', count($faltantes) . ' colaboradores aún no completan sus evaluaciones del período', implode('  ·  ', $faltantes));
        }

        // Operarios sin evaluacion de competencias en el periodo (regla del periodo): resultado solo de desempeño
        $sinMatriz = isset($data->usuariosSinMatriz) ? (array) $data->usuariosSinMatriz : [];
        if (!empty($sinMatriz)) {
            $this->seccion('No se ubican en la matriz');
            $this->bloqueColor('D9DEE7', count($sinMatriz) . ' operarios sin evaluación de competencias en el período (resultado solo de desempeño)',
                implode('  ·  ', $sinMatriz));
        }

        $this->seccion('Definición de los cuadrantes');
        $this->definicionCuadrantes($periodoId);
    }
}

/** Usuario de la sesion cuando el grafico no indica uno. */
function usuarioDeSesion($id, &$codAd)
{
    if (!ObjectUtil::isEmpty($id) && $id != 0) {
        return $id;
    }
    $cookie = isset($_COOKIE[Configuraciones::COOKIE_NAME_SID]) ? $_COOKIE[Configuraciones::COOKIE_NAME_SID] : null;
    if ($cookie !== null) {
        $codAd = Util::desencripta($cookie);
        $usuBD = Usuario::create()->getUsuarioID($codAd);
        return $usuBD[0]["id"];
    }
    return $id;
}

function getPDFGraficoInmediato($id, $codAd, $anio)
{
    $id = usuarioDeSesion($id, $codAd);
    getPDFGrafico(EvaluacionNegocio::create()->graficoGetInmediato($id, $anio), "Gráfico inmediato de $codAd", null);
}

function obtenerGraficoInmediato($id, $codAd, $periodo)
{
    $id = usuarioDeSesion($id, $codAd);
    getPDFGrafico(EvaluacionNegocio::create()->obtenerGraficoInmediato($id, $periodo), "Gráfico inmediato de $codAd", $periodo);
}

function obtenerGraficoInmediatoRGeneralPDF($id, $tipo, $periodoId)
{
    $codAd = '';
    $usuarioId = usuarioDeSesion(null, $codAd);
    getPDFGrafico(EvaluacionNegocio::create()->obtenerGraficoInmediatoXPeriodo($periodoId, $tipo, $id, $usuarioId), "Gráfico inmediato · $codAd", $periodoId);
}

function getPDFGraficoInmediatoEO($codAd, $anio, $orgId, $orgNombre)
{
    getPDFGrafico(ReportesNegocio::create()->graficoGetInmediatoEO($orgId, $anio), "Gráfico inmediato general de $orgNombre", null);
}

function getPDFGraficoTotal($id, $codAd, $periodo)
{
    $id = usuarioDeSesion($id, $codAd);
    getPDFGrafico(EvaluacionNegocio::create()->obtenerGraficoTotal($id, $periodo), "Gráfico total de $codAd", $periodo);
}

function obtenerGraficoTotalRGeneralPDF($id, $tipo, $periodoId)
{
    $codAd = '';
    usuarioDeSesion(null, $codAd);
    getPDFGrafico(EvaluacionNegocio::create()->obtenerGraficoTotalXPeriodo($periodoId, $tipo, $id), "Gráfico total · $codAd", $periodoId);
}

/**
 * PDF del Gráfico Talento Humano: los mismos colaboradores que la pantalla (todos los participantes del período) y, si
 * se marcó "Solo posiciones estratégicas", solo quienes hoy ocupan un puesto estratégico (el perfil se valida en
 * EvaluacionNegocio). Solo para quien tiene la opción Gráfico Talento Humano en su menú.
 */
function getPDFGraficoRRHH($periodo, $estrategica)
{
    $codAd = '';
    $id = usuarioDeSesion(null, $codAd);
    $conOpcion = array_filter((array) Indicadores::create()->listarOpciones($id), function ($o) {
        return $o['url'] === 'Reportes/grafico_rrhh.php';
    });
    if (empty($conOpcion)) {
        throw new WarningException('Su perfil no tiene acceso al Gráfico Talento Humano.');
    }
    $soloEstrategicas = (string) $estrategica === '1';
    getPDFGrafico(EvaluacionNegocio::create()->obtenerGraficoRRHH($id, $periodo, $soloEstrategicas ? 1 : 0),
        'Gráfico Talento Humano' . ($soloEstrategicas ? ' · Solo posiciones estratégicas' : ''), $periodo);
}

function getPDFGraficoTotalEO($codAd, $anio, $orgId, $orgNombre)
{
    getPDFGrafico(ReportesNegocio::create()->graficoGetTotalEO($orgId, $anio), "Gráfico total general de $orgNombre", null);
}

/** Genera el PDF del grafico; sin datos muestra el grafico vacio del periodo. */
function getPDFGrafico($data, $titulo, $periodoId = null)
{
    $periodoId = PDFNineBoxBase::resolverPeriodo($periodoId);
    if (!is_object($data)) {
        $data = (object) ['nineBox' => [], 'usuariosTotal' => 0, 'usuariosFaltantes' => []];
    }
    $pdf = PDFNineBoxGraficoControlador::crear('Matriz 9Box', $titulo . ' · ' . PDFNineBoxBase::nombrePeriodo($periodoId));
    $pdf->dibujarGrafico($data, $periodoId);
    return $pdf->Output('grafico_9box.pdf', 'I');
}
