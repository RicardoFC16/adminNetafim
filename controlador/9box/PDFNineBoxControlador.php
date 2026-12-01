<?php

/*
 * PDF del resultado 9Box de un colaborador (icono PDF de los reportes).
 * Ejes, cortes, cuadrantes y nombres de los componentes salen de la configuracion del periodo del reporte.
 * @copyright (c) 2015, IMAGINA TECHNOLOGIES S.A.C.
 */
require_once __DIR__ . '/PDFNineBoxBase.php';
require_once __DIR__ . '/../../modeloNegocio/9box/EvaluacionNegocio.php';

class PDFNineBoxControlador extends PDFNineBoxBase
{
    /**
     * @param array $datos colaborador, periodoId, desempenio, potencial, cuadrante (stdClass de clasificar) y
     *                     componentes (aporte de cada componente, o null si no se pudo verificar)
     */
    public function dibujarResultado(array $datos)
    {
        $periodoId = $datos['periodoId'];
        $resultados = ResultadoEvaluacionNegocio::create();
        $ejes = NineBoxNegocio::create()->obtenerConfiguracion($periodoId)['ejes'];
        $cuadrante = $datos['cuadrante'];
        $colorCuadrante = $this->rgb($cuadrante->color);

        // Colaborador y cuadrante
        $y = $this->GetY();
        $ancho = $this->anchoUtil();
        $this->SetFillColor(...self::FONDO);
        $this->SetDrawColor(...self::BORDE);
        $this->RoundedRect(self::MARGEN, $y, $ancho, 20, 2.5, '1111', 'DF');
        $this->SetXY(self::MARGEN + 5, $y + 3.5);
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(...self::TENUE);
        $this->Cell(100, 4, 'Colaborador', 0, 2, 'L');
        $this->SetFont('helvetica', 'B', 13);
        $this->SetTextColor(...self::TEXTO);
        $this->Cell(110, 7, $datos['colaborador'], 0, 0, 'L');
        $anchoChip = 62;
        $this->SetFillColor(...$colorCuadrante);
        $this->RoundedRect(self::MARGEN + $ancho - $anchoChip - 5, $y + 4, $anchoChip, 12, 2, '1111', 'F');
        $this->SetTextColor(...$this->textoSobre($colorCuadrante));
        $this->SetXY(self::MARGEN + $ancho - $anchoChip - 5, $y + 5);
        $this->SetFont('helvetica', 'B', 10.5);
        $this->Cell($anchoChip, 5, $cuadrante->codigo, 0, 2, 'C');
        $this->SetFont('helvetica', '', 8);
        $this->Cell($anchoChip, 4, $cuadrante->titulo, 0, 0, 'C');
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + 24);

        // Ejes: valor sobre el maximo y su composicion
        $y = $this->GetY();
        $anchoTarjeta = ($ancho - 6) / 2;
        $this->tarjeta(self::MARGEN, $y, $anchoTarjeta, 27, $this->nombreEje($ejes['X']['nombre'], $resultados->tituloEje($periodoId, 'X')),
            $this->numero($datos['desempenio']) . ' / ' . $this->numero($ejes['X']['maximo']), $resultados->describirEje($periodoId, 'X'), self::PRIMARIO);
        $this->tarjeta(self::MARGEN + $anchoTarjeta + 6, $y, $anchoTarjeta, 27, $this->nombreEje($ejes['Y']['nombre'], $resultados->tituloEje($periodoId, 'Y')),
            $this->numero($datos['potencial']) . ' / ' . $this->numero($ejes['Y']['maximo']), $resultados->describirEje($periodoId, 'Y'), [124, 92, 230]);
        $this->SetY($y + 31);

        if (!empty($datos['componentes'])) {
            $this->seccion('Detalle por componente');
            $this->tablaComponentes($datos['componentes']);
        }

        $this->seccion('Ubicación en la matriz 9Box');
        $this->matriz($periodoId, $cuadrante->codigo);

        $this->seccion('Recomendación');
        $this->bloqueColor($cuadrante->color, $cuadrante->codigo . ' · ' . $cuadrante->titulo, $cuadrante->recomendacion);
    }

    private function tablaComponentes(array $componentes)
    {
        $anchos = [70, 30, 40, 40];
        $titulos = ['Componente', 'Peso en el eje', 'Cumplimiento', 'Aporte al eje'];
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetFillColor(...self::FONDO);
        $this->SetDrawColor(...self::BORDE);
        $this->SetTextColor(...self::TENUE);
        foreach ($titulos as $i => $titulo) {
            $this->Cell($anchos[$i], 7, $titulo, 'B', 0, $i === 0 ? 'L' : 'C', true);
        }
        $this->Ln();
        $this->SetFont('helvetica', '', 9);
        $this->SetTextColor(...self::TEXTO);
        foreach ($componentes as $c) {
            $this->Cell($anchos[0], 7, $c['nombre'], 'B', 0, 'L');
            $this->Cell($anchos[1], 7, rtrim(rtrim(number_format($c['peso'], 2, '.', ''), '0'), '.') . '%', 'B', 0, 'C');
            $this->Cell($anchos[2], 7, $c['porcentaje'] === null ? 'Pendiente' : $this->numero($c['porcentaje']) . '%', 'B', 0, 'C');
            $this->Cell($anchos[3], 7, $this->numero($c['aporte']), 'B', 1, 'C');
        }
    }
}

/**
 * PDF del resultado de un colaborador. Los valores llegan del reporte (ya calculados por el servidor); con el
 * usuario se agrega el detalle por componente, solo si el calculo actual coincide con los valores recibidos.
 *
 * @param string $anio nombre del periodo del reporte ("2025-1"); se usa si no llega $periodoId
 */
function getPDFEvaluacion($anio, $codAD, $evaluacionValor, $prpValor, $periodoId = null, $usuarioId = null)
{
    $periodoId = PDFNineBoxBase::resolverPeriodo($periodoId, $anio);
    // Operario sin evaluacion de competencias en el periodo: sin potencial no se ubica en la matriz (clasificar lo avisa)
    $resultado = ObjectUtil::isEmpty($usuarioId) ? null : ResultadoEvaluacionNegocio::create()->obtenerResultado((int) $usuarioId, $periodoId);
    $cuadrante = NineBoxNegocio::create()->clasificar($evaluacionValor, $resultado !== null && !$resultado['en_matriz'] ? null : $prpValor, $periodoId);

    $pdf = PDFNineBoxControlador::crear('Resultado 9Box', $codAD . ' · ' . PDFNineBoxBase::nombrePeriodo($periodoId));
    $pdf->dibujarResultado([
        'colaborador' => $codAD,
        'periodoId' => $periodoId,
        'desempenio' => $evaluacionValor,
        'potencial' => $prpValor,
        'cuadrante' => $cuadrante,
        'componentes' => componentesVerificados($usuarioId, $periodoId, $evaluacionValor, $prpValor),
    ]);
    return $pdf->Output('resultado_9box.pdf', 'I');
}

/** Aporte de cada componente del colaborador; null si no hay usuario o sus valores no coinciden con los del reporte. */
function componentesVerificados($usuarioId, $periodoId, $desempenio, $potencial)
{
    if (ObjectUtil::isEmpty($usuarioId)) {
        return null;
    }
    $resultados = ResultadoEvaluacionNegocio::create();
    $resultado = $resultados->obtenerResultado((int) $usuarioId, $periodoId);
    if ($resultado === null || abs((float) $resultado['valor_desempenio'] - (float) $desempenio) > 0.01
        || abs((float) $resultado['valor_potencial'] - (float) $potencial) > 0.01) {
        return null;
    }
    $componentes = [];
    foreach ($resultados->obtenerComposicion($periodoId) as $eje) {
        foreach ($eje['componentes'] as $c) {
            $clave = strtolower($c['codigo']);
            $componentes[] = ['nombre' => $c['nombre'], 'peso' => $c['peso'],
                'porcentaje' => $resultado['porcentaje_' . $clave], 'aporte' => $resultado['valor_' . $clave]];
        }
    }
    return $componentes;
}
