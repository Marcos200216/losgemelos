<?php

namespace App\Services;

use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class ReportExcel
{
    public function crear(array $tabla, CarbonInterface $desde, CarbonInterface $hasta): Spreadsheet
    {
        $libro = new Spreadsheet();
        $libro->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle(mb_substr($tabla['titulo'], 0, 31));
        $hoja->setShowGridlines(false);

        $columnas = $tabla['columnas'];
        $ultima = Coordinate::stringFromColumnIndex(max(count($columnas), 2));
        $azul = ['fillType' => 'solid', 'startColor' => ['argb' => 'FF0B4F8A']];
        $celeste = ['fillType' => 'solid', 'startColor' => ['argb' => 'FFD6EEFC']];
        $linea = ['bottom' => ['borderStyle' => 'thin', 'color' => ['argb' => 'FFD6EEFC']]];

        // Títulos
        $titulos = [
            'Cevichería Los Gemelos',
            'Reporte de ' . mb_strtolower($tabla['titulo']),
            'Del ' . $desde->format('d/m/Y') . ' al ' . $hasta->format('d/m/Y') . ' · Generado el ' . now()->format('d/m/Y g:i a'),
        ];
        foreach ($titulos as $i => $texto) {
            $hoja->setCellValue([1, $i + 1], $texto);
            $hoja->mergeCells('A' . ($i + 1) . ':' . $ultima . ($i + 1));
        }
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(18)->getColor()->setARGB('FF0B4F8A');
        $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(13);

        // Resumen
        $fila = 5;
        foreach ($tabla['resumen'] as [$nombre, $valor, $tipo]) {
            $hoja->setCellValue([1, $fila], $nombre);
            $this->celda($hoja, 2, $fila, $valor, $tipo);
            $hoja->getStyle("A{$fila}:B{$fila}")->applyFromArray(['fill' => $celeste, 'font' => ['bold' => true]]);
            $fila++;
        }

        // Encabezado
        $encabezado = $fila + 1;
        foreach ($columnas as $c => [$nombre, $tipo]) {
            $hoja->setCellValue([$c + 1, $encabezado], $nombre);
        }
        $hoja->getStyle("A{$encabezado}:{$ultima}{$encabezado}")->applyFromArray([
            'fill' => $azul,
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'alignment' => ['vertical' => 'center'],
        ]);
        $hoja->getRowDimension($encabezado)->setRowHeight(22);

        // Datos
        $fila = $encabezado;
        foreach ($tabla['filas'] as $datos) {
            $fila++;
            foreach ($datos as $c => $valor) {
                $this->celda($hoja, $c + 1, $fila, $valor, $columnas[$c][1]);
            }
            $hoja->getStyle("A{$fila}:{$ultima}{$fila}")->applyFromArray(['borders' => $linea]);
        }
        $finDatos = $fila;

        if ($tabla['total'] && count($tabla['filas'])) {
            $fila++;
            foreach ($tabla['total'] as $c => $valor) {
                $this->celda($hoja, $c + 1, $fila, $valor, $columnas[$c][1]);
            }
            $hoja->getStyle("A{$fila}:{$ultima}{$fila}")->applyFromArray(['fill' => $celeste, 'font' => ['bold' => true]]);
        }

        // Anchos de columna
        foreach ($columnas as $c => [$nombre, $tipo]) {
            $largo = mb_strlen($nombre);
            foreach ($tabla['filas'] as $datos) {
                $largo = max($largo, mb_strlen((string) $datos[$c]));
            }
            if ($c === 0) {
                foreach ($tabla['resumen'] as [$etiqueta]) {
                    $largo = max($largo, mb_strlen($etiqueta));
                }
            }
            $letra = Coordinate::stringFromColumnIndex($c + 1);
            $hoja->getColumnDimension($letra)->setWidth(min(max($largo + 4, 14), 45));
        }
        $hoja->getStyle("A{$encabezado}:{$ultima}{$fila}")->getAlignment()->setWrapText(true)->setVertical('center');

        // Filtros, encabezado fijo e impresión
        if (count($tabla['filas'])) {
            $hoja->setAutoFilter("A{$encabezado}:{$ultima}{$finDatos}");
        }
        $hoja->freezePane('A' . ($encabezado + 1));
        $hoja->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($encabezado, $encabezado);

        return $libro;
    }

    private function celda($hoja, int $columna, int $fila, $valor, string $tipo): void
    {
        if ($valor === null || $valor === '') {
            return;
        }

        // El texto se guarda como texto, nunca como fórmula
        if ($tipo === 'texto' || ! is_numeric($valor)) {
            $hoja->setCellValueExplicit([$columna, $fila], (string) $valor, DataType::TYPE_STRING);
            return;
        }

        $numero = (float) $valor;
        $formato = match ($tipo) {
            'dinero' => '"₡"#,##0;-"₡"#,##0',
            'usd'    => '"US$"#,##0.00;-"US$"#,##0.00',
            'pct'    => '0.0"%"',
            default  => floor($numero) == $numero ? '#,##0' : '#,##0.000',
        };

        $hoja->setCellValue([$columna, $fila], $numero);
        $hoja->getStyle([$columna, $fila])->getNumberFormat()->setFormatCode($formato);
    }
}