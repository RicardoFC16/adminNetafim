<?php

require_once __DIR__ . '/PDFNineBoxBase.php';

/**
 * PDF del tablero de indicadores (A4 vertical, mismo diseño que los PDF del 9Box): reporte ejecutivo (indicadores,
 * matriz, estados, avance por evaluacion, niveles, campana de Gauss, comparativo por empresa, feedback, PDI, areas con
 * menor avance y alertas) o solo la matriz 9Box con la definicion de cada cuadrante. Recibe el tablero que arma
 * IndicadoresNegocio::obtenerTablero (con los filtros aplicados). Las tablas repiten su cabecera si pasan a otra pagina.
 */
class PDFIndicadoresControlador extends PDFNineBoxBase
{
    const ALTO_FILA = 7;
    const PIE = 20;

    private $tablero = [];

    /** ['nombre', 'base64'] del PDF. */
    public static function generar(array $tablero, $tipo)
    {
        $titulo = $tipo === 'MATRIZ' ? 'Matriz 9Box de talento' : 'Reporte ejecutivo de indicadores';
        $pdf = new static('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->tablero = $tablero;
        $pdf->titulo = $titulo;
        // En la cabecera solo el periodo y la cantidad: los filtros pueden ser largos y van en el cuerpo
        $pdf->subtitulo = 'Período ' . $tablero['periodo'] . ' · ' . $tablero['total'] . ($tablero['total'] === 1 ? ' colaborador' : ' colaboradores');
        $pdf->SetCreator(Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC');
        $pdf->SetAuthor(Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC');
        $pdf->SetTitle($titulo);
        $pdf->SetMargins(self::MARGEN, 32, self::MARGEN);
        $pdf->SetHeaderMargin(0);
        $pdf->SetFooterMargin(12);
        // Sin estas fuentes TCPDF emite avisos al dibujar cabecera y pie, que romperian la respuesta JSON
        $pdf->setHeaderFont(['helvetica', '', 9]);
        $pdf->setFooterFont(['helvetica', '', 7.5]);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->AddPage();
        $pdf->filtros();

        if ($tipo === 'MATRIZ') {
            $pdf->dibujarMatriz(true);
        } else {
            $pdf->indicadores();
            $pdf->dibujarMatriz(false);
            $pdf->tablaGrupos('Evaluaciones por estado (resultado del período)', $tablero['estados']);
            $pdf->evaluaciones();
            $pdf->tablaGrupos('Distribución por nivel organizacional', $tablero['niveles']);
            $pdf->sinNivel();
            $pdf->gauss();
            $pdf->empresas();
            $pdf->feedbackPdi();
            $pdf->areas();
            $pdf->alertas();
        }
        $nombre = ($tipo === 'MATRIZ' ? 'matriz_9box_' : 'reporte_ejecutivo_') . preg_replace('/[^A-Za-z0-9-]+/', '_', $tablero['periodo'])
            . '_' . date('Ymd_His') . '.pdf';
        return ['nombre' => $nombre, 'base64' => base64_encode($pdf->Output('indicadores.pdf', 'S'))];
    }

    /* Secciones -------------------------------------------------------------------------------------------- */

    /** Filtros aplicados (pueden ser varios y largos). */
    private function filtros()
    {
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(...self::TEXTO);
        $this->Cell(16, 5, 'Filtros:', 0, 0, 'L');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(...self::TENUE);
        $this->MultiCell(0, 5, $this->textoFiltros(), 0, 'L', false, 1);
        $this->SetTextColor(...self::TEXTO);
        $this->Ln(2);
    }

    private function indicadores()
    {
        $k = $this->tablero['kpis'];
        $tarjetas = [
            ['Avance de evaluaciones', $k['evaluaciones'], true, $k['evaluaciones']['valor'] . ' de ' . $k['evaluaciones']['base'] . ' con evaluación completa', self::PRIMARIO],
            ['Feedback completados', $k['feedback'], true, $k['feedback']['valor'] . ' de ' . $k['feedback']['base'] . ' con feedback enviado', [46, 158, 106]],
            ['PDI activos', $k['pdi'], false, 'aprobados por TH · ' . $this->numero1($k['pdi']['porcentaje']) . '% de los colaboradores', [124, 92, 230]],
            ['Pendientes críticos', $k['criticos'], false, 'colaboradores con al menos una alerta', [239, 100, 97]],
        ];
        $this->asegurarEspacio(52);
        $y = $this->GetY();
        $ancho = ($this->anchoUtil() - 9) / 4;
        foreach ($tarjetas as $i => $t) {
            $kpi = $t[1];
            if ($kpi['base'] === 0) {
                $valor = '—';
                $detalle = 'Sin colaboradores con los filtros';
            } else {
                $valor = $t[2] ? $this->numero1($kpi['porcentaje']) . '%' : (string) $kpi['valor'];
                $detalle = $t[3] . ($kpi['tendencia'] === null ? ''
                    : "\nVs. " . $this->tablero['periodoAnterior'] . ': ' . ($kpi['tendencia'] > 0 ? '+' : '') . $this->numero1($kpi['tendencia']) . ' pp');
            }
            $this->tarjeta(self::MARGEN + $i * ($ancho + 3), $y, $ancho, 27, $t[0], $valor, $detalle, $t[4]);
        }
        $this->SetY($y + 30);
        // Que mide cada indicador
        $obligatorias = [];
        $opcionales = [];
        foreach ($this->tablero['evaluaciones'] as $e) {
            if ($e['obligatorio']) {
                $obligatorias[] = $e['nombre'];
            } else {
                $opcionales[] = $e['nombre'];
            }
        }
        $this->texto('Avance de evaluaciones: colaboradores con todas las evaluaciones obligatorias del período completas'
            . (empty($obligatorias) ? '' : ' (' . implode(', ', $obligatorias) . ')')
            . (empty($opcionales) ? '' : '; las opcionales (' . implode(', ', $opcionales) . ') no son necesarias')
            . '. Feedback completados: feedback enviados al colaborador (enviado, visto o confirmado). '
            . 'PDI activos: planes aprobados por Talento Humano y vigentes. Pendientes críticos: colaboradores con al menos una alerta.');
    }

    /** Avance de cada evaluacion de la composicion del periodo. */
    private function evaluaciones()
    {
        $evaluaciones = $this->tablero['evaluaciones'];
        if (empty($evaluaciones)) {
            return;
        }
        $titulos = ['Evaluación', 'Eje', 'Peso', 'Completas', '%', ''];
        $anchos = [62, 28, 16, 26, 16, $this->anchoUtil() - 148];
        $this->reservarTabla(count($evaluaciones));
        $this->seccion('Avance por evaluación' . ($this->tablero['modelo'] === '' ? '' : ' · ' . $this->tablero['modelo']));
        $this->cabecera($titulos, $anchos);
        foreach ($evaluaciones as $e) {
            $this->siguienteFila($titulos, $anchos);
            $y = $this->GetY();
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[0], self::ALTO_FILA, $e['nombre'] . ($e['obligatorio'] ? '' : ' (opcional)'), 'B', 0, 'L', false, '', 1);
            $this->Cell($anchos[1], self::ALTO_FILA, $e['eje'] === 'X' ? 'Desempeño' : 'Potencial', 'B', 0, 'C');
            $this->Cell($anchos[2], self::ALTO_FILA, $this->numero1($e['peso']) . '%', 'B', 0, 'C');
            // Base 0: a nadie se le exige la evaluacion con los filtros
            $this->Cell($anchos[3], self::ALTO_FILA, $e['base'] === 0 ? 'No aplica' : $e['completas'] . ' de ' . $e['base'], 'B', 0, 'C');
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell($anchos[4], self::ALTO_FILA, $e['base'] === 0 ? '—' : $this->numero1($e['porcentaje']) . '%', 'B', 0, 'C');
            $this->Cell($anchos[5], self::ALTO_FILA, '', 'B', 1);
            if ($e['base'] > 0) {
                $this->barra(self::MARGEN + 148 + 3, $y + 2.6, $anchos[5] - 6, 1.8, $e['porcentaje'], $e['eje'] === 'X' ? self::PRIMARIO : [124, 58, 237]);
            }
        }
        if (array_sum(array_column($evaluaciones, 'noAplica')) > 0) {
            $this->texto('El porcentaje de cada evaluación es sobre los colaboradores a quienes se les exige (p. ej. a los operarios sin evaluador asignado no se les exige esa evaluación).');
        }
    }

    /** Matriz con los conteos; en el PDF de la matriz la cabecera ya tiene el titulo y se agrega la definicion. */
    private function dibujarMatriz($soloMatriz)
    {
        $matriz = $this->tablero['matriz'];
        if (!$soloMatriz) {
            $this->seccion('Matriz 9Box de talento');
        }
        if (!$matriz['configurada']) {
            $this->texto($matriz['mensaje']);
            return;
        }
        $conteos = [];
        foreach ($matriz['cuadrantes'] as $q) {
            $conteos[$q['codigo']] = $q['total'];
        }
        $this->matriz($this->tablero['periodoId'], null, $conteos, $matriz['evaluados']);
        $this->texto($matriz['evaluados'] . ($matriz['evaluados'] === 1 ? ' colaborador' : ' colaboradores') . ' con resultado completo en la matriz.'
            . ($matriz['fueraMatriz'] > 0 ? ' ' . $matriz['fueraMatriz'] . ' con resultado solo de desempeño no se ubican en ella (operarios sin evaluación de competencias en el período).' : ''));
        if ($soloMatriz) {
            $this->seccion('Definición de los cuadrantes');
            $this->definicionCuadrantes($this->tablero['periodoId']);
        }
    }

    /** Tabla de grupos con su cantidad, porcentaje y barra (estados o niveles). */
    private function tablaGrupos($titulo, array $grupos)
    {
        $titulos = ['Grupo', 'Cantidad', '%', ''];
        $anchos = [70, 22, 22, $this->anchoUtil() - 114];
        $this->reservarTabla(count($grupos));
        $this->seccion($titulo);
        $this->cabecera($titulos, $anchos);
        foreach ($grupos as $g) {
            $this->siguienteFila($titulos, $anchos);
            $y = $this->GetY();
            $this->SetFillColor(...$this->rgb($g['color']));
            $this->Circle(self::MARGEN + 2, $y + 3.5, 1.4, 0, 360, 'F');
            $this->SetX(self::MARGEN + 5);
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[0] - 5, self::ALTO_FILA, $g['nombre'], 'B', 0, 'L', false, '', 1);
            $this->Cell($anchos[1], self::ALTO_FILA, (string) $g['total'], 'B', 0, 'C');
            $this->Cell($anchos[2], self::ALTO_FILA, $this->numero1($g['porcentaje']) . '%', 'B', 0, 'C');
            $this->Cell($anchos[3], self::ALTO_FILA, '', 'B', 1);
            $this->barra(self::MARGEN + 114 + 3, $y + 2.6, $anchos[3] - 6, 1.8, $g['porcentaje'], $this->rgb($g['color']));
        }
    }

    /** Cuantos colaboradores no tienen nivel organizacional y por que (debajo de la distribucion por nivel). */
    private function sinNivel()
    {
        $sinNivel = $this->tablero['sinNivel'];
        if ($sinNivel['total'] === 0) {
            return;
        }
        $motivos = array_map(function ($m) {
            return $m['total'] . ' ' . mb_strtolower($m['nombre'], 'UTF-8');
        }, $sinNivel['motivos']);
        $this->texto($sinNivel['total'] . ' sin nivel asignado: ' . implode(', ', $motivos) . '. El nivel de competencias es el del nivel del puesto '
            . '(Configuración > Competencia > Asignación por puesto).');
    }

    /** Campana de Gauss: colaboradores por clase de desempeño, real frente a lo esperado (marca vertical en la barra). */
    private function gauss()
    {
        $gauss = $this->tablero['gauss'];
        if (!$gauss['configurada']) {
            return;
        }
        $titulos = ['Clase', 'Nivel', 'Rango', 'Colab.', 'Real', 'Esperado', 'Dif.', ''];
        $anchos = [14, 50, 22, 16, 18, 20, 20, $this->anchoUtil() - 160];
        $this->reservarTabla(count($gauss['clases']));
        $this->seccion('Campana de Gauss del desempeño');
        $this->cabecera($titulos, $anchos);
        foreach ($gauss['clases'] as $c) {
            $this->siguienteFila($titulos, $anchos);
            $y = $this->GetY();
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell($anchos[0], self::ALTO_FILA, $c['letra'], 'B', 0, 'C');
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[1], self::ALTO_FILA, $c['nombre'], 'B', 0, 'L', false, '', 1);
            $this->Cell($anchos[2], self::ALTO_FILA, $this->numero1($c['minimo']) . ($c['maximo'] === null ? '%+' : '–' . $this->numero1($c['maximo']) . '%'), 'B', 0, 'C');
            $this->Cell($anchos[3], self::ALTO_FILA, (string) $c['total'], 'B', 0, 'C');
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell($anchos[4], self::ALTO_FILA, $gauss['evaluados'] === 0 ? '—' : $this->numero1($c['porcentaje']) . '%', 'B', 0, 'C');
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[5], self::ALTO_FILA, $c['esperado'] === null ? '—' : $this->numero1($c['esperado']) . '%', 'B', 0, 'C');
            $this->Cell($anchos[6], self::ALTO_FILA, $c['diferencia'] === null ? '—'
                : ($c['diferencia'] > 0 ? '+' : '') . $this->numero1($c['diferencia']) . ' pp', 'B', 0, 'C');
            $this->Cell($anchos[7], self::ALTO_FILA, '', 'B', 1);
            $x = self::MARGEN + 160 + 3;
            $ancho = $anchos[7] - 6;
            $this->barra($x, $y + 2.6, $ancho, 1.8, $c['porcentaje'], $this->rgb($c['color']));
            if ($c['esperado'] !== null) {
                $this->SetDrawColor(...self::TEXTO);
                $this->SetLineWidth(0.4);
                $marca = $x + $ancho * min(100, $c['esperado']) / 100;
                $this->Line($marca, $y + 1.6, $marca, $y + 5.4);
                // Vuelve al borde de las filas de la tabla
                $this->SetLineWidth(0.2);
                $this->SetDrawColor(...self::BORDE);
            }
        }
        $promedio = $gauss['promedioClase'] === null ? '' : ' · promedio ' . $this->numero1($gauss['promedio']) . '% ('
            . $gauss['promedioClase']['letra'] . ' · ' . $gauss['promedioClase']['nombre'] . ')';
        $this->texto($gauss['evaluados'] . ' colaboradores con la evaluación de desempeño completa' . $promedio . '. Clases según los rangos de la '
            . 'escala de funciones; la marca vertical es la distribución esperada (parámetro INDICADORES_GAUSS_DISTRIBUCION'
            . ($gauss['esperadaValida'] ? ': ' . $gauss['parametro'] : ', no configurado') . ').');
    }

    /** Comparativo por empresa (consolidado con mas de una empresa). */
    private function empresas()
    {
        $empresas = $this->tablero['empresas'];
        if (count($empresas) < 2) {
            return;
        }
        $titulos = ['Empresa', 'Colab.', 'Avance', 'Feedback', 'PDI activos', 'Críticos', 'Desempeño'];
        $anchos = [56, 16, 20, 20, 22, 18, $this->anchoUtil() - 152];
        $this->reservarTabla(count($empresas));
        $this->seccion('Comparativo por empresa');
        $this->cabecera($titulos, $anchos);
        foreach ($empresas as $e) {
            $k = $e['indicadores'];
            $this->siguienteFila($titulos, $anchos);
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[0], self::ALTO_FILA, $e['nombre'], 'B', 0, 'L', false, '', 1);
            $this->Cell($anchos[1], self::ALTO_FILA, (string) $e['total'], 'B', 0, 'C');
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell($anchos[2], self::ALTO_FILA, $this->numero1($k['evaluaciones']['porcentaje']) . '%', 'B', 0, 'C');
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[3], self::ALTO_FILA, $this->numero1($k['feedback']['porcentaje']) . '%', 'B', 0, 'C');
            $this->Cell($anchos[4], self::ALTO_FILA, (string) $k['pdi']['valor'], 'B', 0, 'C');
            $this->Cell($anchos[5], self::ALTO_FILA, (string) $k['criticos']['valor'], 'B', 0, 'C');
            $this->Cell($anchos[6], self::ALTO_FILA, $e['desempenioPromedio'] === null ? '—'
                : $this->numero1($e['desempenioPromedio']) . '%' . ($e['desempenioClase'] === null ? '' : ' (' . explode(' · ', $e['desempenioClase'])[0] . ')'), 'B', 1, 'C');
        }
        $this->texto('Avance: colaboradores con evaluación completa. Feedback: enviados al colaborador. Desempeño: promedio de los colaboradores con '
            . 'la evaluación de desempeño completa y su clase de la campana de Gauss.');
    }

    private function feedbackPdi()
    {
        $k = $this->tablero['kpis'];
        $pdi = $this->tablero['pdi'];
        $filas = [['Feedback enviados al colaborador', $k['feedback']['valor'],
            $k['feedback']['base'] === 0 ? '—' : $this->numero1($k['feedback']['porcentaje']) . '% de los colaboradores']];
        foreach ($pdi['grupos'] as $g) {
            $filas[] = ['PDI ' . $this->minusculaInicial($g['nombre']), $g['total'],
                $pdi['planes'] === 0 ? '—' : $this->numero1($g['porcentaje']) . '% de los planes'];
        }
        $titulos = ['Indicador', 'Cantidad', ''];
        $anchos = [100, 30, $this->anchoUtil() - 130];
        $this->reservarTabla(count($filas));
        $this->seccion('Feedback y planes de desarrollo');
        $this->cabecera($titulos, $anchos);
        foreach ($filas as $f) {
            $this->siguienteFila($titulos, $anchos);
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[0], self::ALTO_FILA, $f[0], 'B', 0, 'L');
            $this->Cell($anchos[1], self::ALTO_FILA, (string) $f[1], 'B', 0, 'C');
            $this->Cell($anchos[2], self::ALTO_FILA, $f[2], 'B', 1, 'L');
        }
    }

    private function areas()
    {
        $titulos = ['#', 'Gerencia / Área', 'Avance', 'Total', 'Pendientes'];
        $anchos = [8, 82, 24, 22, $this->anchoUtil() - 136];
        $areas = array_slice($this->tablero['areas'], 0, 10);
        $this->reservarTabla(min(count($areas), 4));
        $this->seccion('Gerencias / áreas con menor avance de evaluaciones');
        if (empty($areas)) {
            $this->texto('Sin colaboradores con los filtros seleccionados.');
            return;
        }
        $this->cabecera($titulos, $anchos);
        foreach ($areas as $i => $a) {
            $this->siguienteFila($titulos, $anchos);
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[0], self::ALTO_FILA, (string) ($i + 1), 'B', 0, 'C');
            $this->Cell($anchos[1], self::ALTO_FILA, $a['nombre'], 'B', 0, 'L', false, '', 1);
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell($anchos[2], self::ALTO_FILA, $this->numero1($a['avance']) . '%', 'B', 0, 'C');
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[3], self::ALTO_FILA, (string) $a['total'], 'B', 0, 'C');
            $this->Cell($anchos[4], self::ALTO_FILA, (string) $a['pendientes'], 'B', 1, 'C');
        }
    }

    /** Alertas en una tabla compacta: nivel (color), alerta, cantidad y descripcion. */
    private function alertas()
    {
        $titulos = ['', 'Alerta', 'Cantidad', 'Descripción'];
        $anchos = [7, 62, 20, $this->anchoUtil() - 89];
        $this->reservarTabla(count($this->tablero['alertas']));
        $this->seccion('Alertas y pendientes críticos');
        $this->cabecera($titulos, $anchos);
        foreach ($this->tablero['alertas'] as $a) {
            $this->siguienteFila($titulos, $anchos);
            $y = $this->GetY();
            $this->SetFillColor(...($a['nivel'] === 'alta' ? [239, 100, 97] : [245, 166, 35]));
            $this->Circle(self::MARGEN + 3, $y + 3.5, 1.5, 0, 360, 'F');
            $this->SetX(self::MARGEN + $anchos[0]);
            $this->SetFont('helvetica', '', 9);
            $this->Cell($anchos[1], self::ALTO_FILA, $a['titulo'], 'B', 0, 'L', false, '', 1);
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell($anchos[2], self::ALTO_FILA, (string) $a['cantidad'], 'B', 0, 'C');
            $this->SetFont('helvetica', '', 8);
            $this->SetTextColor(...self::TENUE);
            $this->Cell($anchos[3], self::ALTO_FILA, $a['descripcion'], 'B', 1, 'L', false, '', 1);
            $this->SetTextColor(...self::TEXTO);
        }
    }

    /* Piezas ----------------------------------------------------------------------------------------------- */

    /** Deja juntos el titulo de la seccion, la cabecera y las primeras filas de la tabla (hasta 6). */
    private function reservarTabla($filas)
    {
        $this->asegurarEspacio(16 + 6 + self::ALTO_FILA * min(max($filas, 1), 6));
    }

    /** Si la fila no entra en la pagina, pasa a la siguiente y repite la cabecera de la tabla. */
    private function siguienteFila(array $titulos, array $anchos)
    {
        if ($this->GetY() + self::ALTO_FILA > $this->getPageHeight() - self::PIE) {
            $this->AddPage();
            $this->cabecera($titulos, $anchos);
        }
    }

    private function cabecera(array $titulos, array $anchos)
    {
        $this->SetFont('helvetica', 'B', 8);
        $this->SetTextColor(...self::TENUE);
        $this->SetDrawColor(...self::BORDE);
        foreach ($titulos as $i => $t) {
            // Texto a la izquierda en la primera columna con texto (la segunda si la primera es un numero o un punto)
            $izquierda = $i === 0 || ($i === 1 && in_array($titulos[0], ['#', ''], true));
            $this->Cell($anchos[$i], 6, mb_strtoupper($t, 'UTF-8'), 'B', 0, $izquierda ? 'L' : 'C');
        }
        $this->Ln();
        $this->SetTextColor(...self::TEXTO);
    }

    private function texto($texto)
    {
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(...self::TENUE);
        $this->MultiCell(0, 4.5, $texto, 0, 'L', false, 1);
        $this->SetTextColor(...self::TEXTO);
    }

    private function barra($x, $y, $ancho, $alto, $porcentaje, array $color)
    {
        $this->SetFillColor(237, 241, 247);
        $this->RoundedRect($x, $y, $ancho, $alto, $alto / 2, '1111', 'F');
        $relleno = $ancho * max(0, min(100, (float) $porcentaje)) / 100;
        if ($relleno > 0.3) {
            $this->SetFillColor(...$color);
            $this->RoundedRect($x, $y, max($alto, $relleno), $alto, $alto / 2, '1111', 'F');
        }
    }

    /** Nombre de los filtros elegidos ("Tecnologías de la Información · Funciones del puesto: pendiente"). */
    private function textoFiltros()
    {
        $nombres = [];
        $opciones = $this->tablero['opcionesFiltro'];
        foreach (['empresa' => 'empresas', 'gerencia' => 'gerencias', 'area' => 'areas', 'puesto' => 'puestos', 'nivel' => 'niveles',
                     'estado' => 'estados'] as $filtro => $lista) {
            $valor = $this->tablero['filtros'][$filtro];
            if ($valor === null) {
                continue;
            }
            foreach ($opciones[$lista] as $o) {
                if ((string) $o['value'] === (string) $valor) {
                    $nombres[] = $o['text'];
                }
            }
        }
        if (!empty($this->tablero['filtros']['estrategica'])) {
            $nombres[] = 'Solo posiciones estratégicas';
        }
        return empty($nombres) ? 'Todos los colaboradores del período' : implode(' · ', $nombres);
    }

    /** "Aprobados por TH (vigentes)" -> "aprobados por TH (vigentes)": solo la primera letra, para no cambiar las siglas. */
    private function minusculaInicial($texto)
    {
        return mb_strtolower(mb_substr($texto, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($texto, 1, null, 'UTF-8');
    }

    private function numero1($valor)
    {
        return rtrim(rtrim(number_format((float) $valor, 1, '.', ''), '0'), '.');
    }
}
