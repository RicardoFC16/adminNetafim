<?php

require_once __DIR__ . '/PDFNineBoxBase.php';

/**
 * PDF del PDI 70-20-10 (A4 horizontal). Recibe los datos que prepara PdiFormato: cabecera con el logo, datos del
 * colaborador, indicadores, modelo 70-20-10, plan de accion por dimension, seguimientos, aprobaciones y compromisos.
 */
class PDFPdiControlador extends PDFNineBoxBase
{
    const ROJO = [174, 38, 30];
    const MARGEN_PDI = 12;
    /** Columnas del plan de accion: titulo => ancho (mm); suman el ancho util de A4 horizontal (273 mm). */
    const COLUMNAS = ['#' => 9, 'Competencia a desarrollar' => 40, 'Lineamiento' => 35, 'Actividad 70 - 20 - 10' => 80,
        'Fórmula del indicador' => 53, 'Peso' => 14, "Fecha de\ncumplimiento" => 24, 'Avance' => 18];
    /** Simbolos que la fuente helvetica no tiene, con su equivalente (los textos los escriben los usuarios). */
    const SIMBOLOS = ['≥' => '>=', '≤' => '<=', '≠' => '<>', '≈' => '~', '→' => '->', '←' => '<-', '✓' => '', '✔' => '', '√' => 'raíz ',
        '∑' => 'Suma ', '−' => '-', '∙' => '·', '⋅' => '·', "\u{00A0}" => ' ', "\u{202F}" => ' ', "\u{200B}" => ''];
    const PIE_PAGINA = 16;

    private $datos = [];

    /** Contenido binario del PDF. */
    public static function generar(array $datos)
    {
        $pdf = new static('L', 'mm', 'A4', true, 'UTF-8', false);
        array_walk_recursive($datos, function (&$valor) {
            if (is_string($valor)) {
                $valor = strtr($valor, self::SIMBOLOS);
            }
        });
        $pdf->datos = $datos;
        $pdf->SetCreator(Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC');
        $pdf->SetAuthor(Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC');
        $pdf->SetTitle('PDI ' . $datos['colaborador'] . ' - ' . $datos['periodo']);
        $pdf->SetMargins(self::MARGEN_PDI, 30, self::MARGEN_PDI);
        $pdf->SetHeaderMargin(0);
        $pdf->SetFooterMargin(10);
        // Sin estas fuentes TCPDF emite avisos al dibujar cabecera y pie, que romperian la respuesta JSON
        $pdf->setHeaderFont(['helvetica', '', 9]);
        $pdf->setFooterFont(['helvetica', '', 7.5]);
        $pdf->SetAutoPageBreak(true, self::PIE_PAGINA);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->setCellPaddings(0, 0, 0, 0);
        $pdf->AddPage();

        $pdf->colaborador();
        $pdf->indicadores();
        $pdf->modelo();
        $pdf->planAccion();
        $pdf->seguimientos();
        $pdf->aprobaciones();
        $pdf->compromisos();
        return $pdf->Output('pdi.pdf', 'S');
    }

    public function Header()
    {
        $ancho = $this->getPageWidth();
        if (is_file(PdiFormato::LOGO)) {
            $this->Image(PdiFormato::LOGO, self::MARGEN_PDI, 7, 46, 0, 'PNG');
        }
        // Logo de la empresa a la izquierda; icono de la plataforma a la derecha, junto al titulo
        $icono = $this->iconoPlataforma($ancho - self::MARGEN_PDI - 12, 6.5, 12);
        $anchoTitulo = $ancho - 70 - self::MARGEN_PDI - $icono;
        $this->SetTextColor(...self::TEXTO);
        $this->SetFont('helvetica', 'B', 15);
        $this->SetXY(70, 6.5);
        $this->Cell($anchoTitulo, 7, 'Plan de Desarrollo Individual', 0, 2, 'R');
        $this->SetFont('helvetica', '', 8.5);
        $this->SetTextColor(...self::TENUE);
        $this->Cell($anchoTitulo, 5, 'Modelo 70 · 20 · 10   |   Período ' . $this->datos['periodo'] . '   |   ' . $this->datos['colaborador'], 0, 0, 'R');
        // Linea de acento: rojo Olympic y gris
        $this->SetFillColor(...self::ROJO);
        $this->Rect(self::MARGEN_PDI, 22, 46, 1.1, 'F');
        $this->SetFillColor(...self::BORDE);
        $this->Rect(self::MARGEN_PDI + 46, 22.35, $ancho - 2 * self::MARGEN_PDI - 46, 0.4, 'F');
        $this->SetTextColor(...self::TEXTO);
    }

    public function Footer()
    {
        $this->SetY(-11);
        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(...self::TENUE);
        $ancho = ($this->getPageWidth() - 2 * self::MARGEN_PDI) / 2;
        $this->Cell($ancho, 5, 'PDI 70-20-10 · ' . Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC · Generado el ' . date('d/m/Y H:i'), 0, 0, 'L');
        $this->Cell($ancho, 5, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
    }

    /* Secciones -------------------------------------------------------------------------------------------- */

    /** Tarjeta del colaborador: iniciales, nombre y puesto, y sus datos en una grilla. */
    private function colaborador()
    {
        $d = $this->datos;
        $x = self::MARGEN_PDI;
        $y = $this->GetY();
        $ancho = $this->anchoUtil();
        $alto = 28;
        $this->SetFillColor(...self::FONDO);
        $this->SetDrawColor(...self::BORDE);
        $this->RoundedRect($x, $y, $ancho, $alto, 3, '1111', 'DF');

        $this->SetFillColor(...self::TEXTO);
        $this->Circle($x + 13, $y + $alto / 2, 8, 0, 360, 'F');
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 12);
        $this->SetXY($x + 5, $y + $alto / 2 - 3.5);
        $this->Cell(16, 7, PdiFormato::iniciales($d['colaborador']), 0, 0, 'C');

        $this->SetTextColor(...self::TEXTO);
        $this->SetFont('helvetica', 'B', 12.5);
        $this->MultiCell(78, 5.5, $d['colaborador'], 0, 'L', false, 1, $x + 26, $y + 8);
        $this->SetFont('helvetica', '', 9);
        $this->SetTextColor(...self::TENUE);
        $this->MultiCell(78, 4.5, $d['puesto'] ?: 'Sin puesto', 0, 'L', false, 1, $x + 26, $this->GetY() + 0.5);

        // Datos: 3 columnas x 2 filas
        $datos = [['Documento', $d['documento']], ['Gerencia / Área', $d['area']], ['Líder directo', $d['lider'] ?: 'Sin líder'],
            ['Período', $d['periodo']], ['Resultado de evaluación', null], ['Estado del plan', null]];
        $x0 = $x + 110;
        $anchoDato = ($ancho - 110 - 6) / 3;
        foreach ($datos as $i => $dato) {
            $dx = $x0 + ($i % 3) * $anchoDato;
            $dy = $y + 5 + intdiv($i, 3) * 12;
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...self::TENUE);
            $this->SetXY($dx, $dy);
            $this->Cell($anchoDato - 3, 4, mb_strtoupper($dato[0], 'UTF-8'), 0, 0, 'L');
            if ($i === 4) {
                $this->chip($dx, $dy + 4.5, $d['resultado']['texto'], $d['resultado']['color'], $anchoDato - 4);
            } elseif ($i === 5) {
                $this->chip($dx, $dy + 4.5, $d['estadoNombre'], $d['estadoColor'], $anchoDato - 4);
            } else {
                $this->SetFont('helvetica', 'B', 8.5);
                $this->SetTextColor(...self::TEXTO);
                $this->SetXY($dx, $dy + 4.2);
                $this->Cell($anchoDato - 3, 4.5, $dato[1] ?: '-', 0, 0, 'L', false, '', 1);
            }
        }
        $this->SetY($y + $alto + 4);
    }

    /** Indicadores: peso total, actividades, avance general y proximo vencimiento. */
    private function indicadores()
    {
        $d = $this->datos;
        $y = $this->GetY();
        $separacion = 4;
        $ancho = ($this->anchoUtil() - 3 * $separacion) / 4;
        $completo = abs($d['pesoTotal'] - 100) < 0.01;
        $tarjetas = [
            ['Peso total del PDI', PdiFormato::porcentaje($d['pesoTotal']), $completo ? 'Plan completo: suma 100%' : 'Debe sumar 100%', $completo ? [46, 158, 106] : [239, 100, 97]],
            ['Actividades', (string) $d['totalActividades'], count($d['dimensiones']) . ' dimensiones del modelo 70-20-10', self::PRIMARIO],
            ['Avance general', PdiFormato::porcentaje($d['avance']), 'Ponderado por el peso de cada actividad', [124, 92, 230]],
            ['Próximo vencimiento', $d['proximo'] ? $d['proximo']['fecha'] : '-', $d['proximo'] ? $this->recortar($d['proximo']['actividad'], 62) : 'Sin actividades pendientes', [245, 166, 35]],
        ];
        foreach ($tarjetas as $i => $t) {
            $this->tarjeta(self::MARGEN_PDI + $i * ($ancho + $separacion), $y, $ancho, 24, $t[0], $t[1], $t[2], $t[3]);
        }
        // Barra del avance general
        $x = self::MARGEN_PDI + 2 * ($ancho + $separacion);
        $this->barra($x + $ancho - 32, $y + 9.5, 27, 2.2, $d['avance'], [124, 92, 230]);
        $this->SetY($y + 24 + 2);
    }

    /** Modelo 70-20-10: barra apilada con el peso de cada dimension y su descripcion. */
    private function modelo()
    {
        $dimensiones = $this->datos['dimensiones'];
        $this->seccionPdi('01', 'Modelo de aprendizaje 70 · 20 · 10');
        $x = self::MARGEN_PDI;
        $y = $this->GetY();
        $total = array_sum(array_column($dimensiones, 'peso')) ?: 1;
        foreach ($dimensiones as $i => $dim) {
            $ancho = $this->anchoUtil() * $dim['peso'] / $total;
            $this->SetFillColor(...$this->rgb($dim['color']));
            $this->Rect($x, $y, $ancho, 8, 'F');
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('helvetica', 'B', 8.5);
            $this->SetXY($x + 3, $y + 1.5);
            // En un tramo angosto solo cabe el porcentaje
            $etiqueta = PdiFormato::porcentaje($dim['peso']) . '  ' . $dim['nombre'];
            if ($this->GetStringWidth($etiqueta) > $ancho - 6) {
                $etiqueta = PdiFormato::porcentaje($dim['peso']);
            }
            $this->Cell(max(1, $ancho - 6), 5, $etiqueta, 0, 0, 'L', false, '', 1);
            $x += $ancho;
        }
        $y += 11;
        $separacion = 6;
        $ancho = ($this->anchoUtil() - 2 * $separacion) / max(1, count($dimensiones));
        $alto = 0;
        foreach ($dimensiones as $i => $dim) {
            $dx = self::MARGEN_PDI + $i * ($ancho + $separacion);
            $this->SetFillColor(...$this->rgb($dim['color']));
            $this->Rect($dx, $y, 10, 0.9, 'F');
            $this->SetXY($dx, $y + 2);
            $this->SetFont('helvetica', 'B', 9);
            $this->SetTextColor(...$this->rgb($dim['color']));
            $this->Cell($ancho, 5, PdiFormato::porcentaje($dim['peso']) . ' · ' . $dim['nombre'], 0, 2, 'L');
            $this->SetFont('helvetica', '', 7.6);
            $this->SetTextColor(...self::TENUE);
            $this->MultiCell($ancho, 3.6, $dim['descripcion'], 0, 'L', false, 1, $dx, $y + 7.5);
            $alto = max($alto, $this->GetY() - $y);
        }
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + $alto + 2);
    }

    /** Plan de accion: una banda por dimension con sus actividades. */
    private function planAccion()
    {
        $this->seccionPdi('02', 'Plan de acción');
        $this->cabeceraTabla();
        foreach ($this->datos['dimensiones'] as $dim) {
            // La banda pasa de pagina junto con su primera actividad
            $this->asegurarFila(9.5 + (empty($dim['actividades']) ? 8 : $this->altoFila($dim['actividades'][0])));
            $this->bandaDimension($dim);
            if (empty($dim['actividades'])) {
                $this->SetFont('helvetica', 'I', 8);
                $this->SetTextColor(...self::TENUE);
                $this->Cell(0, 8, '      Sin actividades registradas en esta dimensión.', 'B', 1, 'L');
                continue;
            }
            foreach ($dim['actividades'] as $i => $a) {
                $this->filaActividad($i + 1, $a, $dim['color']);
            }
        }
        // Total
        $this->asegurarFila(10);
        $completo = abs($this->datos['pesoTotal'] - 100) < 0.01;
        $y = $this->GetY() + 1.5;
        $anchoTotal = 64;
        $x = self::MARGEN_PDI + $this->anchoUtil() - $anchoTotal;
        $this->SetFillColor(...($completo ? [232, 246, 239] : [253, 236, 235]));
        $this->RoundedRect($x, $y, $anchoTotal, 8, 2, '1111', 'F');
        $this->SetXY($x + 4, $y + 1.5);
        $this->SetFont('helvetica', 'B', 8.5);
        $this->SetTextColor(...self::TEXTO);
        $this->Cell($anchoTotal - 28, 5, 'PESO TOTAL DEL PDI', 0, 0, 'L');
        $this->SetTextColor(...($completo ? [46, 158, 106] : [239, 100, 97]));
        $this->SetFont('helvetica', 'B', 11);
        $this->Cell(20, 5, PdiFormato::porcentaje($this->datos['pesoTotal']), 0, 0, 'R');
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + 11);
    }

    /** Seguimientos registrados del plan (solo si tiene). */
    private function seguimientos()
    {
        $seguimientos = $this->datos['seguimientos'];
        if (empty($seguimientos)) {
            return;
        }
        $this->seccionPdi('03', 'Seguimientos');
        $anchos = [26, 22, $this->anchoUtil() - 26 - 22 - 40, 40];
        $this->SetFont('helvetica', 'B', 7.5);
        $this->SetTextColor(...self::TENUE);
        foreach (['FECHA', 'AVANCE', 'COMENTARIO', 'REGISTRADO POR'] as $i => $t) {
            $this->Cell($anchos[$i], 6, $t, 'B', 0, 'L');
        }
        $this->Ln();
        foreach ($seguimientos as $s) {
            $this->SetFont('helvetica', '', 8);
            $alto = max(7, $this->getStringHeight($anchos[2] - 2, $s['comentario'] ?: '-') + 3);
            $this->asegurarFila($alto);
            $y = $this->GetY();
            $this->SetTextColor(...self::TEXTO);
            $this->MultiCell($anchos[0], $alto, $s['fecha'], 'B', 'L', false, 0, self::MARGEN_PDI, $y, true, 0, false, true, $alto, 'M');
            $this->SetFont('helvetica', 'B', 8);
            $this->MultiCell($anchos[1], $alto, PdiFormato::porcentaje($s['avance']), 'B', 'L', false, 0, '', '', true, 0, false, true, $alto, 'M');
            $this->SetFont('helvetica', '', 8);
            $this->MultiCell($anchos[2], $alto, $s['comentario'] ?: '-', 'B', 'L', false, 0, '', '', true, 0, false, true, $alto, 'M');
            $this->SetTextColor(...self::TENUE);
            $this->MultiCell($anchos[3], $alto, $s['usuario'], 'B', 'L', false, 1, '', '', true, 0, false, true, $alto, 'M');
        }
        $this->Ln(2);
    }

    /** Aprobaciones del colaborador, el lider y Talento Humano, con espacio para la firma. */
    private function aprobaciones()
    {
        $numero = empty($this->datos['seguimientos']) ? '03' : '04';
        // Aprobaciones y compromisos van juntos en la misma pagina
        $this->asegurarEspacio(56);
        $this->seccionPdi($numero, 'Aprobaciones y firmas');
        if ($this->datos['observacion'] !== '') {
            $this->nota('Observación de Talento Humano: ' . $this->datos['observacion'], [239, 100, 97], [253, 236, 235]);
            $this->Ln(3);
        }
        $separacion = 6;
        $ancho = ($this->anchoUtil() - 2 * $separacion) / 3;
        $y = $this->GetY();
        $alto = 28;
        foreach ($this->datos['aprobaciones'] as $i => $a) {
            $x = self::MARGEN_PDI + $i * ($ancho + $separacion);
            $this->SetDrawColor(...self::BORDE);
            $this->SetFillColor(255, 255, 255);
            $this->RoundedRect($x, $y, $ancho, $alto, 3, '1111', 'DF');
            $this->SetXY($x + 5, $y + 4);
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...self::TENUE);
            $this->Cell($ancho - 10, 4, mb_strtoupper($a['rol'], 'UTF-8'), 0, 2, 'L');
            $this->SetFont('helvetica', 'B', 9.5);
            $this->SetTextColor(...self::TEXTO);
            $this->Cell($ancho - 10, 5.5, $a['nombre'], 0, 2, 'L', false, '', 1);
            // Estado de la aprobacion con su punto de color
            $color = $a['aprobado'] ? [46, 158, 106] : (empty($a['observado']) ? [245, 166, 35] : [239, 100, 97]);
            $this->SetFillColor(...$color);
            $this->Circle($x + 6.3, $y + 16.1, 1.3, 0, 360, 'F');
            $this->SetXY($x + 9, $y + 14);
            $this->SetFont('helvetica', 'B', 8);
            $this->SetTextColor(...$color);
            $this->Cell($ancho - 14, 4.5, $a['texto'], 0, 0, 'L');
            // Firma
            $this->SetDrawColor(...self::TENUE);
            $this->Line($x + 5, $y + $alto - 8, $x + $ancho - 5, $y + $alto - 8);
            $this->SetXY($x + 5, $y + $alto - 7);
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...self::TENUE);
            $this->Cell($ancho - 10, 4, 'Firma', 0, 0, 'C');
        }
        $this->SetDrawColor(...self::BORDE);
        $this->SetY($y + $alto + 4);
    }

    private function compromisos()
    {
        $this->nota(implode("\n", array_map(function ($nota) {
            return '•  ' . $nota;
        }, $this->datos['notas'])), self::ROJO, self::FONDO);
    }

    /** Recuadro de texto con barra de color a la izquierda. */
    private function nota($texto, array $colorBarra, array $fondo)
    {
        $this->SetFont('helvetica', '', 7.8);
        $alto = $this->getStringHeight($this->anchoUtil() - 12, $texto) + 6;
        $this->asegurarEspacio($alto + 2);
        $x = self::MARGEN_PDI;
        $y = $this->GetY();
        $this->SetFillColor(...$fondo);
        $this->RoundedRect($x, $y, $this->anchoUtil(), $alto, 2.5, '1111', 'F');
        $this->SetFillColor(...$colorBarra);
        $this->Rect($x, $y + 2, 1.3, $alto - 4, 'F');
        $this->SetTextColor(...self::TENUE);
        $this->MultiCell($this->anchoUtil() - 12, 3.8, $texto, 0, 'L', false, 1, $x + 6, $y + 3);
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + $alto);
    }

    /* Piezas del plan de accion ------------------------------------------------------------------------------- */

    private function cabeceraTabla()
    {
        $this->SetFillColor(...self::TEXTO);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 7.5);
        $x = self::MARGEN_PDI;
        $y = $this->GetY();
        $this->RoundedRect($x, $y, $this->anchoUtil(), 8, 1.5, '1111', 'F');
        foreach (self::COLUMNAS as $titulo => $ancho) {
            $alinear = in_array($titulo, ['#', 'Peso', "Fecha de
cumplimiento", 'Avance'], true) ? 'C' : 'L';
            $this->MultiCell($ancho, 8, mb_strtoupper($titulo, 'UTF-8'), 0, $alinear, false, 0, $x, $y, true, 0, false, true, 8, 'M');
            $x += $ancho;
        }
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + 9);
    }

    private function bandaDimension(array $dim)
    {
        $x = self::MARGEN_PDI;
        $y = $this->GetY() + 1;
        $this->SetFillColor(...$this->rgb(PdiFormato::tono($dim['color'], 0.88)));
        $this->Rect($x, $y, $this->anchoUtil(), 7.5, 'F');
        $this->SetFillColor(...$this->rgb($dim['color']));
        $this->Rect($x, $y, 1.6, 7.5, 'F');
        $this->SetXY($x + 5, $y + 1.3);
        $this->SetFont('helvetica', 'B', 9);
        $this->SetTextColor(...$this->rgb($dim['color']));
        $titulo = PdiFormato::porcentaje($dim['peso']) . '  ' . mb_strtoupper($dim['nombre'], 'UTF-8');
        $this->Cell($this->GetStringWidth($titulo) + 4, 5, $titulo, 0, 0, 'L');
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(...self::TENUE);
        $cantidad = count($dim['actividades']);
        $this->Cell(80, 5, $cantidad . ($cantidad === 1 ? ' actividad' : ' actividades'), 0, 0, 'L');
        // Peso asignado frente al de la dimension
        $cuadra = abs($dim['asignado'] - $dim['peso']) < 0.01;
        $this->SetFont('helvetica', 'B', 8);
        $this->SetTextColor(...($cuadra ? [46, 158, 106] : [239, 100, 97]));
        $this->SetXY($x + $this->anchoUtil() - 64, $y + 1.3);
        $this->Cell(60, 5, 'Asignado ' . PdiFormato::porcentaje($dim['asignado']) . ' de ' . PdiFormato::porcentaje($dim['peso']), 0, 0, 'R');
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + 7.5);
    }

    /** Textos de la fila de una actividad por columna (indice de COLUMNAS). */
    private function textosFila(array $a)
    {
        return [1 => $a['competencia'], 2 => $a['lineamiento'] ?: '-', 3 => $a['actividad'], 4 => $a['indicador'] ?: '-'];
    }

    private function altoFila(array $a)
    {
        $anchos = array_values(self::COLUMNAS);
        $alto = 12;
        foreach ($this->textosFila($a) as $i => $texto) {
            $this->SetFont('helvetica', $i === 1 ? 'B' : '', 8);
            $alto = max($alto, $this->getStringHeight($anchos[$i] - 3, $texto) + 4);
        }
        return $alto;
    }

    private function filaActividad($numero, array $a, $color)
    {
        $anchos = array_values(self::COLUMNAS);
        $textos = $this->textosFila($a);
        $alto = $this->altoFila($a);
        $this->asegurarFila($alto);
        $x = self::MARGEN_PDI;
        $y = $this->GetY();

        // Numero en un circulo del color de la dimension
        $this->SetFillColor(...$this->rgb($color));
        $this->Circle($x + 4.5, $y + 5, 2.6, 0, 360, 'F');
        $this->SetFont('helvetica', 'B', 7.5);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY($x + 1.9, $y + 3);
        $this->Cell(5.2, 4, (string) $numero, 0, 0, 'C');

        $cx = $x + $anchos[0];
        foreach ($textos as $i => $texto) {
            $this->SetFont('helvetica', $i === 1 ? 'B' : '', 8);
            $this->SetTextColor(...($i === 2 || $i === 4 ? self::TENUE : self::TEXTO));
            $this->MultiCell($anchos[$i] - 3, 3.8, $texto, 0, 'L', false, 0, $cx, $y + 2);
            $cx += $anchos[$i];
        }
        $this->SetFont('helvetica', 'B', 9);
        $this->SetTextColor(...self::TEXTO);
        $this->SetXY($cx, $y + 2);
        $this->Cell($anchos[5], 5, PdiFormato::porcentaje($a['peso']), 0, 0, 'C');
        $cx += $anchos[5];
        $this->SetFont('helvetica', '', 8);
        $this->SetXY($cx, $y + 2);
        $this->Cell($anchos[6], 5, $a['fecha'] ?: '-', 0, 0, 'C');
        $cx += $anchos[6];
        // Avance: porcentaje, barra y estado de la actividad
        $this->SetFont('helvetica', 'B', 8);
        $this->SetXY($cx, $y + 1.6);
        $this->Cell($anchos[7], 4, $a['avance'] . '%', 0, 0, 'C');
        $this->barra($cx + 2.5, $y + 6.2, $anchos[7] - 5, 1.6, $a['avance'], $a['completada'] ? [46, 158, 106] : $this->rgb($color));
        $this->SetFont('helvetica', '', 6.5);
        $this->SetTextColor(...self::TENUE);
        $this->SetXY($cx, $y + 8.3);
        $this->Cell($anchos[7], 3, $a['estado'], 0, 0, 'C', false, '', 1);

        $this->SetDrawColor(...self::BORDE);
        $this->Line(self::MARGEN_PDI, $y + $alto, self::MARGEN_PDI + $this->anchoUtil(), $y + $alto);
        $this->SetTextColor(...self::TEXTO);
        $this->SetY($y + $alto);
    }

    /** Salta de pagina si la fila no entra y repite la cabecera de la tabla. */
    private function asegurarFila($alto)
    {
        if ($this->GetY() + $alto > $this->getPageHeight() - self::PIE_PAGINA) {
            $this->AddPage();
            $this->cabeceraTabla();
        }
    }

    /** Salta de pagina si no quedan $alto mm sobre el pie. */
    protected function asegurarEspacio($alto)
    {
        if ($this->GetY() + $alto > $this->getPageHeight() - self::PIE_PAGINA) {
            $this->AddPage();
        }
    }

    /* Piezas generales ------------------------------------------------------------------------------------------ */

    protected function anchoUtil()
    {
        return $this->getPageWidth() - 2 * self::MARGEN_PDI;
    }

    /** Titulo de seccion con su numero en rojo Olympic. */
    private function seccionPdi($numero, $titulo)
    {
        $this->asegurarEspacio(26);
        $this->Ln(2);
        $y = $this->GetY();
        $this->SetFont('helvetica', 'B', 10);
        $this->SetTextColor(...self::ROJO);
        $this->SetXY(self::MARGEN_PDI, $y);
        $this->Cell(9, 6, $numero, 0, 0, 'L');
        $this->SetTextColor(...self::TEXTO);
        $this->SetFont('helvetica', 'B', 10.5);
        $this->Cell(0, 6, mb_strtoupper($titulo, 'UTF-8'), 0, 1, 'L');
        $this->SetY($y + 8.5);
    }

    /** Etiqueta redondeada con el color de fondo suave y el texto del color. */
    private function chip($x, $y, $texto, $colorHex, $anchoMaximo)
    {
        $this->SetFont('helvetica', 'B', 7.8);
        $ancho = min($anchoMaximo, $this->GetStringWidth($texto) + 6);
        $this->SetFillColor(...$this->rgb(PdiFormato::tono($colorHex, 0.82)));
        $this->RoundedRect($x, $y, $ancho, 5.2, 2.6, '1111', 'F');
        $this->SetTextColor(...$this->rgb(PdiFormato::oscuro($colorHex, 0.3)));
        $this->SetXY($x, $y + 0.2);
        $this->Cell($ancho, 4.8, $texto, 0, 0, 'C', false, '', 1);
        $this->SetTextColor(...self::TEXTO);
    }

    private function barra($x, $y, $ancho, $alto, $porcentaje, array $color)
    {
        $this->SetFillColor(...self::BORDE);
        $this->RoundedRect($x, $y, $ancho, $alto, $alto / 2, '1111', 'F');
        $relleno = $ancho * max(0, min(100, (float) $porcentaje)) / 100;
        if ($relleno > 0.3) {
            $this->SetFillColor(...$color);
            $this->RoundedRect($x, $y, max($alto, $relleno), $alto, $alto / 2, '1111', 'F');
        }
    }

    private function recortar($texto, $largo)
    {
        return mb_strlen($texto, 'UTF-8') > $largo ? mb_substr($texto, 0, $largo - 3, 'UTF-8') . '...' : $texto;
    }
}
