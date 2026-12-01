<?php

require_once __DIR__ . '/../../util/ExcelArchivoUtil.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel del PDI 70-20-10 (una hoja lista para imprimir en A4 horizontal), con los datos que prepara PdiFormato.
 * El peso total, el peso asignado por dimension y el avance general son formulas: si se ajusta un peso o un avance
 * en el archivo, los totales se recalculan.
 */
class PdiFormatoExcel
{
    const TEXTO = '13213C';
    const TENUE = '6E7A8C';
    const BORDE = 'E3E8F0';
    const FONDO = 'F5F7FB';
    const ROJO = 'AE261E';
    const VERDE = '2E9E6A';
    const ALERTA = 'EF6461';
    /** Columnas B a J: #, competencia, lineamiento, actividad, indicador, peso, fecha, estado y avance. */
    const ANCHOS = ['A' => 2, 'B' => 5, 'C' => 24, 'D' => 22, 'E' => 50, 'F' => 34, 'G' => 9, 'H' => 13, 'I' => 14, 'J' => 10, 'K' => 2];

    /**
     * Alto de filas (puntos) que entra en una pagina A4 horizontal ajustada al ancho (las columnas B a J suman 185
     * unidades); medido al imprimir el formato. Sirve para no partir un bloque entre paginas.
     */
    const ALTO_PAGINA = 650;
    const ALTO_FILA_DEFECTO = 12;

    /** @var Worksheet */
    private $hoja;
    private $fila = 1;

    /** ['nombre', 'base64'] del libro. */
    public static function generar(array $datos, $nombreArchivo)
    {
        $libro = new Spreadsheet();
        $libro->getProperties()->setCreator('9Box OLYMPIC')->setTitle('PDI ' . $datos['colaborador'] . ' - ' . $datos['periodo']);
        $libro->getDefaultStyle()->getFont()->setName('Arial')->setSize(9)->getColor()->setRGB(self::TEXTO);
        $libro->getDefaultStyle()->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $formato = new self($libro->getActiveSheet());
        $formato->dibujar($datos);
        return ExcelArchivoUtil::libroABase64($libro, $nombreArchivo);
    }

    private function __construct(Worksheet $hoja)
    {
        $this->hoja = $hoja;
    }

    private function dibujar(array $d)
    {
        $h = $this->hoja;
        $h->setTitle('PDI');
        $h->setShowGridlines(false);
        $h->getSheetView()->setZoomScale(90);
        $h->getTabColor()->setRGB(self::ROJO);
        foreach (self::ANCHOS as $columna => $ancho) {
            $h->getColumnDimension($columna)->setWidth($ancho);
        }

        $this->cabecera($d);
        $this->colaborador($d);
        $filaIndicadores = $this->fila;
        $this->fila += 4;
        $this->modelo($d);
        $rango = $this->planAccion($d);
        $this->indicadores($d, $filaIndicadores, $rango);
        $numero = 4;
        if (!empty($d['seguimientos'])) {
            $this->seguimientos($d['seguimientos']);
            $numero = 5;
        }
        $this->aprobaciones($d, $numero);
        $this->notas($d['notas']);
        $this->imprimir($d);
    }

    /* Secciones --------------------------------------------------------------------------------------------- */

    private function cabecera(array $d)
    {
        $h = $this->hoja;
        $h->getRowDimension(1)->setRowHeight(8);
        $h->getRowDimension(2)->setRowHeight(30);
        $h->getRowDimension(3)->setRowHeight(18);
        $h->getRowDimension(4)->setRowHeight(4);
        if (is_file(PdiFormato::LOGO)) {
            $logo = new Drawing();
            $logo->setName('Olympic');
            $logo->setPath(PdiFormato::LOGO);
            $logo->setCoordinates('B2');
            $logo->setHeight(44);
            $logo->setOffsetX(2);
            $logo->setOffsetY(4);
            $logo->setWorksheet($h);
        }
        $this->texto('E2:J2', 'PLAN DE DESARROLLO INDIVIDUAL', ['bold' => true, 'size' => 18], Alignment::HORIZONTAL_RIGHT);
        $this->texto('E3:J3', 'Modelo 70 · 20 · 10   |   Período ' . $d['periodo'] . '   |   ' . $d['colaborador'],
            ['size' => 9.5, 'color' => self::TENUE], Alignment::HORIZONTAL_RIGHT);
        $this->relleno('B4:D4', self::ROJO);
        $this->relleno('E4:J4', self::BORDE);
        $this->fila = 6;
    }

    private function colaborador(array $d)
    {
        $this->seccion('01', 'Datos del colaborador');
        $inicio = $this->fila;
        $pares = [
            ['Colaborador', $d['colaborador'], 'Gerencia / Área', $d['area']],
            ['Puesto', $d['puesto'], 'Líder directo', $d['lider'] ?: 'Sin líder'],
            ['Documento', $d['documento'], 'Período', $d['periodo']],
            ['Resultado de evaluación', null, 'Estado del plan', null],
        ];
        foreach ($pares as $par) {
            $f = $this->fila;
            $this->hoja->getRowDimension($f)->setRowHeight(21);
            $this->texto('C' . $f, mb_strtoupper($par[0], 'UTF-8'), ['size' => 7.5, 'color' => self::TENUE, 'bold' => true]);
            $this->texto('F' . $f, mb_strtoupper($par[2], 'UTF-8'), ['size' => 7.5, 'color' => self::TENUE, 'bold' => true], Alignment::HORIZONTAL_RIGHT);
            if ($par[1] === null) {
                $this->chip('D' . $f . ':E' . $f, $d['resultado']['texto'], $d['resultado']['color']);
                $this->chip('G' . $f . ':J' . $f, $d['estadoNombre'], $d['estadoColor']);
            } else {
                $this->texto('D' . $f . ':E' . $f, $par[1] ?: '-', ['bold' => true, 'size' => 10]);
                $this->texto('G' . $f . ':J' . $f, $par[3] ?: '-', ['bold' => true, 'size' => 10]);
            }
            $this->fila++;
        }
        $fin = $this->fila - 1;
        $h = $this->hoja;
        // Tarjeta: fondo suave, barra de acento a la izquierda y lineas divisorias
        $h->getStyle('C' . $inicio . ':J' . $fin)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::FONDO);
        $this->relleno('B' . $inicio . ':B' . $fin, self::TEXTO);
        $h->mergeCells('B' . $inicio . ':B' . $fin);
        $h->getStyle('C' . $inicio . ':J' . $fin)->applyFromArray(['borders' => ['horizontal' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BORDE]]]]);
        $h->getStyle('D' . $fin . ':E' . $fin)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(PdiFormato::tono($d['resultado']['color'], 0.82));
        $h->getStyle('G' . $fin . ':J' . $fin)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(PdiFormato::tono($d['estadoColor'], 0.82));
        $this->fila++;
    }

    /** Indicadores con formulas sobre el plan de accion (se dibujan al final, cuando ya se conocen sus filas). */
    private function indicadores(array $d, $f, array $rango)
    {
        $h = $this->hoja;
        $h->getRowDimension($f)->setRowHeight(16);
        $h->getRowDimension($f + 1)->setRowHeight(28);
        $h->getRowDimension($f + 2)->setRowHeight(16);
        $peso = 'G' . $rango[0] . ':G' . $rango[1];
        $avance = 'J' . $rango[0] . ':J' . $rango[1];
        $tarjetas = [
            ['B', 'D', 'Peso total del PDI', '=SUM(' . $peso . ')', '0%', '=IF(ROUND(B' . ($f + 1) . ',4)=1,"Plan completo: suma 100%","Debe sumar 100%")', self::VERDE],
            ['E', 'E', 'Actividades', '=COUNTA(E' . $rango[0] . ':E' . $rango[1] . ')', '0', count($d['dimensiones']) . ' dimensiones del modelo 70-20-10', '1F6FEB'],
            ['F', 'G', 'Avance general', '=IFERROR(SUMPRODUCT(' . $peso . ',' . $avance . ')/SUM(' . $peso . '),0)', '0%', 'Ponderado por el peso de cada actividad', '7C5CE6'],
            ['H', 'J', 'Próximo vencimiento', $d['proximo'] ? $d['proximo']['fecha'] : '-', '@',
                $d['proximo'] ? $d['proximo']['actividad'] : 'Sin actividades pendientes', 'F5A623'],
        ];
        foreach ($tarjetas as $t) {
            $this->texto($t[0] . $f . ':' . $t[1] . $f, mb_strtoupper($t[2], 'UTF-8'), ['size' => 7.5, 'bold' => true, 'color' => self::TENUE]);
            $celda = $t[0] . ($f + 1);
            $this->hoja->mergeCells($celda . ':' . $t[1] . ($f + 1));
            if (strpos($t[3], '=') === 0) {
                $h->setCellValue($celda, $t[3]);
            } else {
                $h->setCellValueExplicit($celda, $t[3], DataType::TYPE_STRING);
            }
            $h->getStyle($celda)->applyFromArray(['numberFormat' => ['formatCode' => $t[4]],
                'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => $t[6]]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1]]);
            $detalle = $t[0] . ($f + 2) . ':' . $t[1] . ($f + 2);
            if (strpos($t[5], '=') === 0) {
                $h->mergeCells($detalle);
                $h->setCellValue($t[0] . ($f + 2), $t[5]);
                $h->getStyle($detalle)->applyFromArray(['font' => ['size' => 7.5, 'color' => ['rgb' => self::TENUE]], 'alignment' => ['indent' => 1]]);
            } else {
                $this->texto($detalle, $t[5], ['size' => 7.5, 'color' => self::TENUE], Alignment::HORIZONTAL_LEFT, false);
            }
            $h->getStyle($t[0] . $f . ':' . $t[1] . ($f + 2))->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::FONDO]],
                'borders' => ['left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => $t[6]]],
                    'right' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => 'FFFFFF']]],
            ]);
        }
        // El peso total en rojo si no suma 100%
        $this->condicional('B' . ($f + 1), 'ROUND($B$' . ($f + 1) . ',4)<>1', self::ALERTA, null);
    }

    private function modelo(array $d)
    {
        $this->seccion('02', 'Modelo de aprendizaje 70 · 20 · 10');
        foreach ($d['dimensiones'] as $dim) {
            $f = $this->fila;
            $this->texto('B' . $f . ':C' . $f, PdiFormato::porcentaje($dim['peso']), ['bold' => true, 'size' => 16, 'color' => 'FFFFFF'], Alignment::HORIZONTAL_CENTER);
            $this->relleno('B' . $f . ':C' . $f, $dim['color']);
            $texto = new RichText();
            $titulo = $texto->createTextRun($dim['nombre'] . ':  ');
            $titulo->getFont()->setBold(true)->setName('Arial')->setSize(9.5)->getColor()->setRGB($dim['color']);
            $texto->createTextRun($dim['descripcion'])->getFont()->setName('Arial')->setSize(9)->getColor()->setRGB(self::TENUE);
            $this->hoja->mergeCells('D' . $f . ':J' . $f);
            $this->hoja->setCellValue('D' . $f, $texto);
            $this->hoja->getStyle('D' . $f)->getAlignment()->setWrapText(true)->setIndent(1);
            $this->relleno('D' . $f . ':J' . $f, PdiFormato::tono($dim['color'], 0.92));
            $this->hoja->getRowDimension($f)->setRowHeight($this->alto([[$dim['nombre'] . ': ' . $dim['descripcion'], 152]], 13, 30));
            $this->separador();
        }
        $this->fila++;
    }

    /** Plan de accion por dimension; devuelve [primera, ultima] fila del plan (para los totales). */
    private function planAccion(array $d)
    {
        $h = $this->hoja;
        // Titulo, cabecera, primera banda y primera actividad en la misma pagina
        $primera = empty($d['dimensiones'][0]['actividades']) ? 20 : $this->altoActividad($d['dimensiones'][0]['actividades'][0]);
        $this->mantenerJunto(34 + 30 + 22 + $primera);
        $this->seccion('03', 'Plan de acción');
        $f = $this->fila;
        $titulos = ['B' => '#', 'C' => 'Competencia a desarrollar', 'D' => 'Lineamientos', 'E' => 'Actividades 70 - 20 - 10',
            'F' => 'Fórmula del indicador', 'G' => 'Peso', 'H' => 'Fecha de cumplimiento', 'I' => 'Estado', 'J' => 'Avance'];
        foreach ($titulos as $columna => $titulo) {
            $centrado = in_array($columna, ['B', 'G', 'H', 'I', 'J'], true);
            $this->texto($columna . $f, mb_strtoupper($titulo, 'UTF-8'), ['bold' => true, 'size' => 8, 'color' => 'FFFFFF'],
                $centrado ? Alignment::HORIZONTAL_CENTER : Alignment::HORIZONTAL_LEFT);
        }
        $this->relleno('B' . $f . ':J' . $f, self::TEXTO);
        $h->getRowDimension($f)->setRowHeight(30);
        $this->fila++;
        $inicio = $this->fila;

        foreach ($d['dimensiones'] as $dim) {
            // La banda de la dimension no queda sola al final de una pagina
            $this->mantenerJunto(22 + (empty($dim['actividades']) ? 20 : $this->altoActividad($dim['actividades'][0])));
            $banda = $this->fila;
            $cantidad = count($dim['actividades']);
            $this->texto('B' . $banda . ':F' . $banda, PdiFormato::porcentaje($dim['peso']) . '   ' . mb_strtoupper($dim['nombre'], 'UTF-8')
                . '   ·   ' . $cantidad . ($cantidad === 1 ? ' actividad' : ' actividades'), ['bold' => true, 'size' => 9.5, 'color' => $dim['color']]);
            $this->relleno('B' . $banda . ':J' . $banda, PdiFormato::tono($dim['color'], 0.88));
            $h->getStyle('B' . $banda)->applyFromArray(['borders' => ['left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => $dim['color']]]]]);
            $h->getRowDimension($banda)->setRowHeight(22);
            $this->fila++;

            if ($cantidad === 0) {
                $this->texto('B' . $this->fila . ':J' . $this->fila, 'Sin actividades registradas en esta dimensión.', ['italic' => true, 'color' => self::TENUE]);
                $h->getRowDimension($this->fila)->setRowHeight(20);
                $this->lineaInferior('B' . $this->fila . ':J' . $this->fila);
                $this->fila++;
            }
            foreach ($dim['actividades'] as $i => $a) {
                $this->filaActividad($i + 1, $a, $dim['color']);
            }
            // Peso asignado en la dimension frente al que le corresponde
            $suma = $cantidad === 0 ? '0' : 'SUM(G' . ($banda + 1) . ':G' . ($this->fila - 1) . ')';
            $meta = round($dim['peso'] / 100, 4);
            $h->mergeCells('G' . $banda . ':J' . $banda);
            $h->setCellValue('G' . $banda, '="Asignado "&TEXT(' . $suma . ',"0%")&" de ' . PdiFormato::porcentaje($dim['peso']) . '"');
            $h->getStyle('G' . $banda)->applyFromArray(['font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => self::VERDE]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'indent' => 1]]);
            $this->condicional('G' . $banda, 'ROUND(' . $suma . ',4)<>' . $meta, self::ALERTA, null);
        }
        $fin = $this->fila - 1;

        // Total del plan
        $f = $this->fila;
        $h->getRowDimension($f)->setRowHeight(26);
        $this->texto('B' . $f . ':F' . $f, 'PESO TOTAL DEL PDI', ['bold' => true, 'size' => 10], Alignment::HORIZONTAL_RIGHT);
        $h->setCellValue('G' . $f, '=SUM(G' . $inicio . ':G' . $fin . ')');
        $h->mergeCells('H' . $f . ':J' . $f);
        $h->setCellValue('H' . $f, '=IF(ROUND(G' . $f . ',4)=1,"✔ Plan completo","Debe sumar 100%")');
        $this->relleno('B' . $f . ':J' . $f, 'E8F6EF');
        $h->getStyle('G' . $f . ':J' . $f)->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => self::VERDE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $h->getStyle('G' . $f)->applyFromArray(['numberFormat' => ['formatCode' => '0%'], 'font' => ['size' => 12]]);
        $this->condicional('B' . $f . ':J' . $f, 'ROUND($G$' . $f . ',4)<>1', self::ALERTA, 'FDECEB');
        $this->fila += 2;
        return [$inicio, $fin];
    }

    private function filaActividad($numero, array $a, $color)
    {
        $h = $this->hoja;
        $f = $this->fila;
        // Toda la fila: borde inferior, texto arriba y ajustado; luego cada columna con lo suyo
        $h->getStyle('B' . $f . ':J' . $f)->applyFromArray([
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BORDE]]],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true, 'indent' => 1],
        ]);
        $h->setCellValueExplicit('C' . $f, $a['competencia'], DataType::TYPE_STRING);
        $h->setCellValueExplicit('D' . $f, $a['lineamiento'] ?: '-', DataType::TYPE_STRING);
        $h->setCellValueExplicit('E' . $f, $a['actividad'], DataType::TYPE_STRING);
        $h->setCellValueExplicit('F' . $f, $a['indicador'] ?: '-', DataType::TYPE_STRING);
        $h->setCellValueExplicit('I' . $f, $a['estado'], DataType::TYPE_STRING);
        $h->setCellValue('B' . $f, $numero);
        $h->setCellValue('G' . $f, round($a['peso'] / 100, 4));
        $h->setCellValue('J' . $f, round($a['avance'] / 100, 4));
        $fecha = $a['fecha'] === '' ? false : DateTime::createFromFormat('!d/m/Y', $a['fecha']);
        $h->setCellValue('H' . $f, $fecha ? Date::PHPToExcel($fecha) : '-');

        $centro = ['horizontal' => Alignment::HORIZONTAL_CENTER, 'indent' => 0];
        $estilos = [
            'B' => ['font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $color]], 'alignment' => $centro],
            'C' => ['font' => ['bold' => true]],
            'D' => ['font' => ['color' => ['rgb' => self::TENUE]]],
            'F' => ['font' => ['color' => ['rgb' => self::TENUE]]],
            'G' => ['font' => ['bold' => true, 'size' => 10], 'numberFormat' => ['formatCode' => '0%'], 'alignment' => $centro],
            'H' => ['numberFormat' => ['formatCode' => 'dd/mm/yyyy'], 'alignment' => $centro],
            'I' => ['font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => $a['completada'] ? self::VERDE : self::TENUE]], 'alignment' => $centro],
            'J' => ['font' => ['bold' => true, 'color' => ['rgb' => $a['completada'] ? self::VERDE : $color]], 'numberFormat' => ['formatCode' => '0%'], 'alignment' => $centro],
        ];
        foreach ($estilos as $columna => $estilo) {
            $h->getStyle($columna . $f)->applyFromArray($estilo);
        }
        $h->getRowDimension($f)->setRowHeight($this->altoActividad($a));
        $this->fila++;
    }

    private function altoActividad(array $a)
    {
        return $this->alto([[$a['competencia'], 24], [$a['lineamiento'], 22], [$a['actividad'], 50], [$a['indicador'], 34]], 12, 24);
    }

    private function seguimientos(array $seguimientos)
    {
        $h = $this->hoja;
        $this->mantenerJunto(34 + 12 + $this->alto([[$seguimientos[0]['comentario'], 84]], 12, 20));
        $this->seccion('04', 'Seguimientos');
        $f = $this->fila;
        foreach ([['B', 'C', 'Fecha'], ['D', 'D', 'Avance del plan'], ['E', 'F', 'Comentario'], ['G', 'J', 'Registrado por']] as $c) {
            $this->texto($c[0] . $f . ':' . $c[1] . $f, mb_strtoupper($c[2], 'UTF-8'), ['bold' => true, 'size' => 8, 'color' => self::TENUE]);
        }
        $this->lineaInferior('B' . $f . ':J' . $f, self::TEXTO);
        $this->fila++;
        foreach ($seguimientos as $s) {
            $f = $this->fila;
            $this->texto('B' . $f . ':C' . $f, $s['fecha'], [], Alignment::HORIZONTAL_LEFT, true, true);
            $h->setCellValue('D' . $f, round($s['avance'] / 100, 4));
            $h->getStyle('D' . $f)->getNumberFormat()->setFormatCode('0%');
            $h->getStyle('D' . $f)->getFont()->setBold(true);
            $h->getStyle('D' . $f)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
            $this->texto('E' . $f . ':F' . $f, $s['comentario'] ?: '-', [], Alignment::HORIZONTAL_LEFT, true, true);
            $this->texto('G' . $f . ':J' . $f, $s['usuario'], ['color' => self::TENUE], Alignment::HORIZONTAL_LEFT, true, true);
            $h->getRowDimension($f)->setRowHeight($this->alto([[$s['comentario'], 84]], 12, 20));
            $this->lineaInferior('B' . $f . ':J' . $f);
            $this->fila++;
        }
        $this->fila++;
    }

    private function aprobaciones(array $d, $numero)
    {
        $h = $this->hoja;
        // Aprobaciones, firmas y compromisos en la misma pagina
        $this->mantenerJunto(34 + ($d['observacion'] === '' ? 0 : $this->alto([[$d['observacion'], 170]], 12, 22) + 12) + 108 + 12 + 18 * count($d['notas']));
        $this->seccion('0' . $numero, 'Aprobaciones y firmas');
        if ($d['observacion'] !== '') {
            $f = $this->fila;
            $this->texto('B' . $f . ':J' . $f, 'Observación de Talento Humano: ' . $d['observacion'], ['color' => self::ALERTA, 'bold' => true]);
            $this->relleno('B' . $f . ':J' . $f, 'FDECEB');
            $h->getRowDimension($f)->setRowHeight($this->alto([[$d['observacion'], 170]], 12, 22));
            $this->fila += 2;
        }
        $bloques = [['B', 'D'], ['E', 'E'], ['F', 'J']];
        $f = $this->fila;
        foreach ($d['aprobaciones'] as $i => $a) {
            list($desde, $hasta) = $bloques[$i];
            $color = $a['aprobado'] ? self::VERDE : (empty($a['observado']) ? 'F5A623' : self::ALERTA);
            $this->texto($desde . $f . ':' . $hasta . $f, mb_strtoupper($a['rol'], 'UTF-8'), ['size' => 7.5, 'bold' => true, 'color' => self::TENUE]);
            $this->texto($desde . ($f + 1) . ':' . $hasta . ($f + 1), $a['nombre'], ['bold' => true, 'size' => 10]);
            $this->texto($desde . ($f + 2) . ':' . $hasta . ($f + 2), ($a['aprobado'] ? '✔ ' : '● ') . $a['texto'], ['bold' => true, 'size' => 8.5, 'color' => $color]);
            $h->mergeCells($desde . ($f + 3) . ':' . $hasta . ($f + 3));
            $this->texto($desde . ($f + 4) . ':' . $hasta . ($f + 4), 'Firma', ['size' => 7.5, 'color' => self::TENUE], Alignment::HORIZONTAL_CENTER);
            $h->getStyle($desde . ($f + 4) . ':' . $hasta . ($f + 4))->applyFromArray(['borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::TENUE]]]]);
            $h->getStyle($desde . $f . ':' . $hasta . ($f + 4))->applyFromArray(['borders' => [
                'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BORDE]],
                'left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => $color]],
            ]]);
        }
        foreach ([16, 20, 18, 38, 16] as $i => $alto) {
            $h->getRowDimension($f + $i)->setRowHeight($alto);
        }
        $this->fila = $f + 6;
    }

    private function notas(array $notas)
    {
        foreach ($notas as $nota) {
            $f = $this->fila;
            $this->texto('B' . $f . ':J' . $f, '•  ' . $nota, ['size' => 8, 'color' => self::TENUE]);
            $this->relleno('B' . $f . ':J' . $f, self::FONDO);
            $h = $this->hoja;
            $h->getStyle('B' . $f)->getBorders()->getLeft()->setBorderStyle(Border::BORDER_THICK)->getColor()->setRGB(self::ROJO);
            $h->getRowDimension($f)->setRowHeight(18);
            $this->fila++;
        }
    }

    private function imprimir(array $d)
    {
        $h = $this->hoja;
        $h->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setHorizontalCentered(true)->setPrintArea('A1:K' . ($this->fila - 1));
        $h->getPageMargins()->setTop(0.4)->setBottom(0.5)->setLeft(0.3)->setRight(0.3)->setFooter(0.25);
        $h->getHeaderFooter()->setOddFooter('&L&8PDI 70-20-10 · ' . $d['colaborador'] . ' · Período ' . $d['periodo']
            . '&R&8Página &P de &N');
        $h->setSelectedCell('A1');
    }

    /* Piezas -------------------------------------------------------------------------------------------------- */

    private function seccion($numero, $titulo)
    {
        $f = $this->fila;
        $this->texto('B' . $f, $numero, ['bold' => true, 'size' => 11, 'color' => self::ROJO], Alignment::HORIZONTAL_LEFT, false);
        $this->texto('C' . $f . ':J' . $f, mb_strtoupper($titulo, 'UTF-8'), ['bold' => true, 'size' => 11]);
        $this->hoja->getStyle('B' . $f . ':J' . $f)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::BORDE);
        $this->hoja->getRowDimension($f)->setRowHeight(22);
        $this->fila += 2;
    }

    /** Escribe texto (siempre como texto, aunque empiece con "=") en una celda o rango combinado, con su estilo. */
    private function texto($rango, $valor, array $fuente = [], $alinear = Alignment::HORIZONTAL_LEFT, $ajustar = true, $arriba = false)
    {
        $h = $this->hoja;
        $celda = explode(':', $rango)[0];
        if (strpos($rango, ':') !== false) {
            $h->mergeCells($rango);
        }
        $h->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
        if (isset($fuente['color'])) {
            $fuente['color'] = ['rgb' => $fuente['color']];
        }
        // Un solo applyFromArray por rango: cada setter por separado recorre otra vez todas las celdas y estilos
        $h->getStyle($rango)->applyFromArray([
            'font' => $fuente,
            'alignment' => ['horizontal' => $alinear, 'wrapText' => $ajustar, 'indent' => $alinear === Alignment::HORIZONTAL_CENTER ? 0 : 1,
                'vertical' => $arriba ? Alignment::VERTICAL_TOP : Alignment::VERTICAL_CENTER],
        ]);
    }

    /** Valor en un rango con fondo suave del color y texto del mismo color, mas oscuro. */
    private function chip($rango, $texto, $color)
    {
        $this->texto($rango, $texto, ['bold' => true, 'color' => PdiFormato::oscuro($color, 0.3)]);
    }

    private function relleno($rango, $color)
    {
        $this->hoja->getStyle($rango)->applyFromArray(['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]]]);
    }

    private function lineaInferior($rango, $color = self::BORDE)
    {
        $this->hoja->getStyle($rango)->applyFromArray(['borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $color]]]]);
    }

    /**
     * Si un bloque de $alto puntos que empieza en la fila actual no entra en lo que queda de la pagina, inserta un salto
     * antes. Simula los saltos automaticos de Excel sumando el alto de las filas desde el ultimo salto.
     */
    private function mantenerJunto($alto)
    {
        $usado = 0;
        $saltos = $this->hoja->getRowBreaks();
        for ($r = 1; $r < $this->fila; $r++) {
            $h = $this->hoja->getRowDimension($r)->getRowHeight();
            $h = $h > 0 ? $h : self::ALTO_FILA_DEFECTO;
            $usado = $usado + $h > self::ALTO_PAGINA ? $h : $usado + $h;
            if (isset($saltos['A' . $r])) {
                $usado = 0;
            }
        }
        if ($usado > 0 && $usado + $alto > self::ALTO_PAGINA) {
            $this->hoja->setBreak('A' . ($this->fila - 1), Worksheet::BREAK_ROW);
        }
    }

    private function separador()
    {
        $this->fila++;
        $this->hoja->getRowDimension($this->fila)->setRowHeight(4);
        $this->fila++;
    }

    /** Formato condicional: si la formula es verdadera, texto $color y (opcional) fondo $fondo. */
    private function condicional($rango, $formula, $color, $fondo)
    {
        $regla = new Conditional();
        $regla->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition($formula);
        $regla->getStyle()->getFont()->getColor()->setRGB($color);
        if ($fondo !== null) {
            $regla->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB($fondo);
        }
        $reglas = $this->hoja->getStyle($rango)->getConditionalStyles();
        $reglas[] = $regla;
        $this->hoja->getStyle($rango)->setConditionalStyles($reglas);
    }

    /**
     * Alto de fila (puntos) para textos ajustados: [[texto, ancho de la columna], ...]. Excel no ajusta solo el alto de
     * las celdas combinadas, por eso se estima con ~1.15 caracteres por unidad de ancho.
     */
    private function alto(array $textos, $altoLinea, $minimo)
    {
        $lineas = 1;
        foreach ($textos as $t) {
            $porLinea = max(1, (int) floor($t[1] * 1.15));
            $cuenta = 0;
            foreach (preg_split('/\R/u', (string) $t[0]) as $parrafo) {
                $cuenta += max(1, (int) ceil(mb_strlen($parrafo, 'UTF-8') / $porLinea));
            }
            $lineas = max($lineas, $cuenta);
        }
        return max($minimo, $lineas * $altoLinea + 8);
    }
}
