<?php

/*
 * Base de los PDF del 9Box (resultado individual y graficos de equipo).
 * Todo lo que se dibuja sale de la configuracion del periodo del reporte (Configuración por período):
 * nombre, maximo y cortes de cada eje, codigo, titulo, color y recomendacion de cada cuadrante, y el
 * nombre de los componentes de cada eje (p. ej. "Funciones del puesto" u "Objetivos").
 * Usa la fuente base helvetica de TCPDF (no se incrusta) y dibuja la cabecera con vectores, incluido el icono de
 * la plataforma (SVG), sin imagenes: el PDF se genera rapido y pesa poco.
 */
require_once __DIR__ . '/../../util/Configuraciones.php';
require_once __DIR__ . '/../../vistas/com/template/icono9box.php';
require_once __DIR__ . '/../../modeloNegocio/9box/NineBoxNegocio.php';
require_once __DIR__ . '/../../modeloNegocio/9box/ResultadoEvaluacionNegocio.php';
require_once __DIR__ . '/../../modelo/9box/Periodo.php';
require_once __DIR__ . '/../commons/tcpdf/config/lang/eng.php';
require_once __DIR__ . '/../commons/tcpdf/tcpdf.php';

class PDFNineBoxBase extends TCPDF
{
    const PRIMARIO = [31, 111, 235];
    const TEXTO = [19, 33, 60];
    const TENUE = [110, 122, 140];
    const BORDE = [227, 232, 240];
    const FONDO = [245, 247, 251];
    const MARGEN = 15;
    const NIVELES = [1 => 'Bajo', 2 => 'Medio', 3 => 'Alto'];

    protected $titulo = '';
    protected $subtitulo = '';
    /** Lector XML que crea ImageSVG de TCPDF; declarado para que PHP 8.2 no avise de propiedad dinamica. */
    protected $parser;

    /** Documento A4 vertical con la cabecera y el pie del 9Box. */
    public static function crear($titulo, $subtitulo)
    {
        $pdf = new static('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->titulo = $titulo;
        $pdf->subtitulo = $subtitulo;
        $pdf->SetCreator(Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC');
        $pdf->SetAuthor(Configuraciones::NOMBRE_PLATAFORMA . ' OLYMPIC');
        $pdf->SetTitle($titulo);
        $pdf->SetMargins(self::MARGEN, 32, self::MARGEN);
        $pdf->SetHeaderMargin(0);
        $pdf->SetFooterMargin(12);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->AddPage();
        return $pdf;
    }

    public function Header()
    {
        $ancho = $this->getPageWidth();
        $this->SetFillColor(...self::PRIMARIO);
        $this->Rect(0, 0, $ancho, 22, 'F');
        // Icono en su version para fondos oscuros: la franja es azul
        $x = self::MARGEN + $this->iconoPlataforma(self::MARGEN, 4, 14, 'oscuro');
        $this->SetTextColor(255, 255, 255);
        // La marca de la derecha ocupa lo que mide su texto (el nombre de la plataforma es configurable)
        $this->SetFont('helvetica', '', 8);
        $marca = Configuraciones::NOMBRE_PLATAFORMA . ' · OLYMPIC PERÚ';
        $anchoMarca = $this->GetStringWidth($marca) + 4;
        $this->SetXY($x, 5);
        $this->SetFont('helvetica', 'B', 14);
        $this->Cell($ancho - self::MARGEN - $x - $anchoMarca, 7, $this->titulo, 0, 0, 'L');
        $this->SetFont('helvetica', '', 8);
        $this->Cell($anchoMarca, 7, $marca, 0, 0, 'R');
        $this->SetXY($x, 12);
        $this->SetFont('helvetica', '', 9.5);
        $this->Cell($ancho - self::MARGEN - $x, 6, $this->subtitulo, 0, 0, 'L');
        $this->SetTextColor(...self::TEXTO);
    }

    /**
     * Dibuja el icono de la plataforma (ver icono9box.php) de lado $lado en (x, y). $variante: 'claro' para
     * fondos claros u 'oscuro' para fondos oscuros. Devuelve el ancho ocupado con su separacion (0 si no esta).
     * Se usa el SVG: el PNG tiene transparencia y TCPDF la procesaria pixel a pixel (lento y con avisos en PHP 8).
     */
    protected function iconoPlataforma($x, $y, $lado, $variante = 'claro')
    {
        $archivo = ICONO_9BOX_RUTA . 'icono-' . $variante . '.svg';
        if (!is_file($archivo)) {
            return 0;
        }
        $this->ImageSVG($archivo, $x, $y, $lado, $lado);
        return $lado + 4;
    }

    public function Footer()
    {
        $this->SetY(-12);
        $this->SetDrawColor(...self::BORDE);
        $this->Line(self::MARGEN, $this->GetY(), $this->getPageWidth() - self::MARGEN, $this->GetY());
        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(...self::TENUE);
        $this->Cell(0, 6, 'Generado el ' . date('d/m/Y H:i'), 0, 0, 'L');
        $this->Cell(0, 6, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
    }

    /* Datos del periodo ------------------------------------------------------------------------------ */

    /** Id del periodo: el indicado, el que tiene ese nombre (p. ej. "2025-1" o "2025") o el abierto. */
    public static function resolverPeriodo($periodoId, $nombre = null)
    {
        if (!ObjectUtil::isEmpty($periodoId)) {
            return (int) $periodoId;
        }
        foreach ((array) Periodo::create()->obtenerPeriodos() as $periodo) {
            if ($nombre !== null && in_array((string) $nombre, [(string) $periodo['periodo'], (string) $periodo['anio']], true)) {
                return (int) $periodo['id'];
            }
        }
        return NineBoxNegocio::create()->resolverPeriodo(null);
    }

    /** Nombre del periodo (p. ej. "2026-1") y su modelo de evaluacion. */
    public static function nombrePeriodo($periodoId)
    {
        foreach ((array) Periodo::create()->obtenerPeriodos() as $periodo) {
            if ((int) $periodo['id'] === (int) $periodoId) {
                return 'Período ' . $periodo['periodo'] . (empty($periodo['modelo_evaluacion']) ? '' : ' · ' . $periodo['modelo_evaluacion']);
            }
        }
        return '';
    }

    /* Piezas de diseño -------------------------------------------------------------------------------- */

    protected function anchoUtil()
    {
        return $this->getPageWidth() - 2 * self::MARGEN;
    }

    protected function seccion($titulo)
    {
        $this->asegurarEspacio(20);
        $this->Ln(4);
        $this->SetFont('helvetica', 'B', 11.5);
        $this->SetTextColor(...self::TEXTO);
        $this->Cell(0, 7, $titulo, 0, 1, 'L');
        $this->SetDrawColor(...self::PRIMARIO);
        $this->SetLineWidth(0.6);
        $this->Line(self::MARGEN, $this->GetY(), self::MARGEN + 18, $this->GetY());
        $this->SetLineWidth(0.2);
        $this->Ln(3);
    }

    /** Salta de pagina si no quedan $alto mm. */
    protected function asegurarEspacio($alto)
    {
        if ($this->GetY() + $alto > $this->getPageHeight() - 20) {
            $this->AddPage();
        }
    }

    /** Tarjeta con etiqueta, valor grande y detalle. */
    protected function tarjeta($x, $y, $ancho, $alto, $etiqueta, $valor, $detalle = '', $colorBarra = null)
    {
        $this->SetFillColor(...self::FONDO);
        $this->SetDrawColor(...self::BORDE);
        $this->RoundedRect($x, $y, $ancho, $alto, 2.5, '1111', 'DF');
        if ($colorBarra !== null) {
            $this->SetFillColor(...$colorBarra);
            $this->Rect($x, $y + 2, 1.4, $alto - 4, 'F');
        }
        $this->SetXY($x + 4, $y + 3);
        $this->SetFont('helvetica', '', 8);
        $this->SetTextColor(...self::TENUE);
        $this->Cell($ancho - 8, 4, $etiqueta, 0, 2, 'L');
        $this->SetFont('helvetica', 'B', 14);
        $this->SetTextColor(...self::TEXTO);
        $this->Cell($ancho - 8, 8, $valor, 0, 2, 'L');
        if ($detalle !== '') {
            $this->SetFont('helvetica', '', 7.5);
            $this->SetTextColor(...self::TENUE);
            $this->MultiCell($ancho - 8, 3.5, $detalle, 0, 'L', false, 1, $x + 4, $this->GetY());
        }
        $this->SetTextColor(...self::TEXTO);
    }

    /**
     * Matriz 9Box del periodo segun su orientacion (NineBoxNegocio::matriz): el eje vertical de alto a bajo en filas y
     * el horizontal de bajo a alto en columnas (Talento Humano: desempeño en vertical y potencial en horizontal).
     *
     * @param string|null $resaltado codigo del cuadrante a destacar (resultado individual)
     * @param array $conteos codigo => cantidad de colaboradores (graficos de equipo)
     */
    protected function matriz($periodoId, $resaltado = null, array $conteos = [], $total = 0)
    {
        $matriz = NineBoxNegocio::create()->matriz($periodoId);
        $ejeVertical = $matriz['vertical'];
        $ejeHorizontal = $matriz['horizontal'];
        $resultados = ResultadoEvaluacionNegocio::create();
        $tituloVertical = $resultados->tituloEje($periodoId, $ejeVertical['eje']) ?: $ejeVertical['nombre'];
        $tituloHorizontal = $resultados->tituloEje($periodoId, $ejeHorizontal['eje']) ?: $ejeHorizontal['nombre'];

        $anchoEtiqueta = 30;
        $anchoCelda = ($this->anchoUtil() - $anchoEtiqueta - 8) / 3;
        $altoCelda = 27;
        $this->asegurarEspacio(3 * $altoCelda + 26);
        $x0 = self::MARGEN + 8 + $anchoEtiqueta;
        $y0 = $this->GetY() + 2;

        // Eje vertical: nombre girado (de abajo hacia arriba, centrado en la matriz) y nivel de cada fila con su rango
        $nombreVertical = mb_strtoupper($this->nombreEje($ejeVertical['nombre'], $tituloVertical), 'UTF-8');
        $this->SetFont('helvetica', 'B', 9);
        $this->SetTextColor(...self::PRIMARIO);
        // Se gira alrededor del inicio del texto: TCPDF toma una x negativa como medida desde el borde derecho
        $inicioX = self::MARGEN + 3;
        $inicioY = $y0 + 1.5 * $altoCelda + $this->GetStringWidth($nombreVertical) / 2;
        $this->StartTransform();
        $this->Rotate(90, $inicioX, $inicioY);
        $this->Text($inicioX, $inicioY - 2.2, $nombreVertical);
        $this->StopTransform();

        foreach ($matriz['filas'] as $f => $fila) {
            $y = $y0 + $f * $altoCelda;
            $this->SetXY(self::MARGEN + 8, $y + $altoCelda / 2 - 5);
            $this->SetFont('helvetica', 'B', 8.5);
            $this->SetTextColor(...self::TEXTO);
            $this->Cell($anchoEtiqueta - 2, 4.5, self::NIVELES[$fila['nivel']], 0, 2, 'R');
            $this->SetFont('helvetica', '', 7.5);
            $this->SetTextColor(...self::TENUE);
            $this->Cell($anchoEtiqueta - 2, 4, $this->rango($ejeVertical, $fila['nivel']), 0, 0, 'R');

            foreach ($fila['celdas'] as $columna => $celda) {
                $cuadrante = $celda['cuadrante'];
                $this->celdaCuadrante($x0 + $columna * $anchoCelda, $y, $anchoCelda, $altoCelda, $cuadrante,
                    $resaltado === $cuadrante['codigo'], isset($conteos[$cuadrante['codigo']]) ? $conteos[$cuadrante['codigo']] : null, $total);
            }
        }

        // Eje horizontal: nivel de cada columna con su rango y nombre del eje
        $yEje = $y0 + 3 * $altoCelda + 1.5;
        foreach ([1, 2, 3] as $columna => $nivel) {
            $this->SetXY($x0 + $columna * $anchoCelda, $yEje);
            $this->SetFont('helvetica', 'B', 8.5);
            $this->SetTextColor(...self::TEXTO);
            $this->Cell($anchoCelda, 4.5, self::NIVELES[$nivel], 0, 2, 'C');
            $this->SetFont('helvetica', '', 7.5);
            $this->SetTextColor(...self::TENUE);
            $this->Cell($anchoCelda, 4, $this->rango($ejeHorizontal, $nivel), 0, 0, 'C');
        }
        $this->SetXY($x0, $yEje + 10);
        $this->SetFont('helvetica', 'B', 9);
        $this->SetTextColor(...self::PRIMARIO);
        $this->Cell(3 * $anchoCelda, 5, mb_strtoupper($this->nombreEje($ejeHorizontal['nombre'], $tituloHorizontal), 'UTF-8'), 0, 1, 'C');
        $this->SetTextColor(...self::TEXTO);
        $this->Ln(2);
    }

    private function celdaCuadrante($x, $y, $ancho, $alto, array $cuadrante, $resaltado, $cantidad, $total)
    {
        $color = $this->rgb($cuadrante['color']);
        $texto = $this->textoSobre($color);
        $this->SetFillColor(...$color);
        $this->SetDrawColor(255, 255, 255);
        $this->SetLineWidth(1.2);
        $this->Rect($x, $y, $ancho, $alto, 'DF');
        if ($resaltado) {
            $this->SetDrawColor(...self::TEXTO);
            $this->SetLineWidth(1.1);
            $this->Rect($x + 1.2, $y + 1.2, $ancho - 2.4, $alto - 2.4, 'D');
        }
        $this->SetLineWidth(0.2);
        // Numero y nombre, como la matriz de Talento Humano ("6. Profesional Alto"); el codigo queda debajo, pequeño
        $this->SetTextColor(...$texto);
        $this->SetFont('helvetica', 'B', $resaltado ? 10 : 9);
        $this->MultiCell($ancho - 4, 4, NineBoxNegocio::create()->etiqueta($cuadrante), 0, 'C', false, 1, $x + 2, $y + 3);
        $this->SetFont('helvetica', '', 7);
        $this->MultiCell($ancho - 4, 3.4, $cuadrante['codigo'], 0, 'C', false, 1, $x + 2, $this->GetY());
        if ($cantidad !== null) {
            $this->SetXY($x + 2, $y + $alto - 8);
            $this->SetFont('helvetica', 'B', 9.5);
            $this->Cell($ancho - 4, 5, $cantidad . ($total > 0 ? '  (' . $this->porcentaje($cantidad, $total) . '%)' : ''), 0, 0, 'C');
        }
        $this->SetTextColor(...self::TEXTO);
    }

    /** "Desempeño · Funciones del puesto"; sin repetir el titulo si ya esta en el nombre del eje ("Potencial / Competencias"). */
    protected function nombreEje($nombre, $titulo)
    {
        return $titulo === '' || stripos($nombre, $titulo) !== false ? $nombre : $nombre . ' · ' . $titulo;
    }

    /** Rango del nivel segun los cortes del eje: Bajo "0 a <41", Medio "41 a <71", Alto "71 a 80". */
    protected function rango(array $eje, $nivel)
    {
        $n = function ($valor) {
            return rtrim(rtrim(number_format((float) $valor, 2, '.', ''), '0'), '.');
        };
        if ($nivel === 1) {
            return '0 a <' . $n($eje['limite_medio']);
        }
        return $nivel === 2 ? $n($eje['limite_medio']) . ' a <' . $n($eje['limite_alto']) : $n($eje['limite_alto']) . ' a ' . $n($eje['maximo']);
    }

    /** Recomendacion de cada cuadrante con su color (definicion de la matriz del periodo). */
    protected function definicionCuadrantes($periodoId, $soloCodigo = null)
    {
        $cuadrantes = array_values(NineBoxNegocio::create()->obtenerConfiguracion($periodoId)['cuadrantes']);
        usort($cuadrantes, function ($a, $b) {
            return strcmp($a['codigo'], $b['codigo']);
        });
        foreach ($cuadrantes as $cuadrante) {
            if ($soloCodigo !== null && $cuadrante['codigo'] !== $soloCodigo) {
                continue;
            }
            $this->bloqueColor($cuadrante['color'], $cuadrante['codigo'] . ' · ' . $cuadrante['titulo'], (string) $cuadrante['recomendacion']);
        }
    }

    /** Bloque con barra de color, titulo y texto. */
    protected function bloqueColor($colorHex, $titulo, $texto)
    {
        $this->asegurarEspacio(18);
        $y = $this->GetY();
        $paginaInicio = $this->getPage();
        $this->SetX(self::MARGEN + 4);
        $this->SetFont('helvetica', 'B', 9.5);
        $this->SetTextColor(...self::TEXTO);
        $this->MultiCell($this->anchoUtil() - 4, 5, $titulo, 0, 'L', false, 1);
        if ($texto !== '') {
            $this->SetX(self::MARGEN + 4);
            $this->SetFont('helvetica', '', 8.5);
            $this->SetTextColor(...self::TENUE);
            $this->MultiCell($this->anchoUtil() - 4, 4.2, $texto, 0, 'L', false, 1);
        }
        // Barra de color en cada pagina que ocupe el bloque (las listas largas pasan a la pagina siguiente)
        $paginaFin = $this->getPage();
        $yFin = $this->GetY();
        $this->SetFillColor(...$this->rgb($colorHex));
        for ($pagina = $paginaInicio; $pagina <= $paginaFin; $pagina++) {
            $this->setPage($pagina);
            $desde = $pagina === $paginaInicio ? $y : $this->tMargin;
            $hasta = $pagina === $paginaFin ? $yFin : $this->getPageHeight() - $this->bMargin;
            $this->Rect(self::MARGEN, $desde + 0.5, 1.6, max(0, $hasta - $desde - 1), 'F');
        }
        $this->setPage($paginaFin);
        $this->SetY($yFin);
        $this->SetTextColor(...self::TEXTO);
        $this->Ln(2.5);
    }

    protected function porcentaje($parte, $total)
    {
        return $total > 0 ? number_format($parte * 100 / $total, 1) : '0';
    }

    protected function numero($valor)
    {
        return $valor === null ? '-' : number_format((float) $valor, 2);
    }

    protected function rgb($hex)
    {
        $hex = ltrim((string) $hex, '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [200, 205, 215];
        }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** Texto oscuro sobre colores claros y blanco sobre colores oscuros. */
    protected function textoSobre(array $rgb)
    {
        $luz = (0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2]) / 255;
        return $luz > 0.6 ? self::TEXTO : [255, 255, 255];
    }
}
