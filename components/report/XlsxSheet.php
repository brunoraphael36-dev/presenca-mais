<?php

namespace app\components\report;

/**
 * Uma aba da planilha.
 */
class XlsxSheet
{
    private $name;
    private $rows = [];
    private $currentRow = 0;
    private $widths = [];
    private $autoWidths = [];
    private $freezeRow = 0;
    private $autoFilter = null;
    private $merges = [];
    private $charts = [];
    private $rowHeights = [];

    public function __construct($name)
    {
        $this->name = $name;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getCharts()
    {
        return $this->charts;
    }

    public function getAutoFilter()
    {
        return $this->autoFilter;
    }

    /**
     * Número (base 1) da próxima linha que será escrita.
     */
    public function nextRow()
    {
        return $this->currentRow + 1;
    }

    /**
     * Adiciona uma linha. Cada célula pode ser um valor escalar ou
     * ['v' => valor, 's' => 'estilo'].
     *
     * @param array $cells
     * @param string|string[]|null $style estilo padrão da linha (ou um por coluna)
     * @return int número (base 1) da linha escrita
     */
    public function addRow(array $cells, $style = null)
    {
        $row = [];
        $col = 0;
        foreach ($cells as $cell) {
            $s = is_array($style) ? (isset($style[$col]) ? $style[$col] : null) : $style;
            if (is_array($cell)) {
                $value = array_key_exists('v', $cell) ? $cell['v'] : null;
                if (isset($cell['s'])) {
                    $s = $cell['s'];
                }
            } else {
                $value = $cell;
            }
            if ($s === 'date' || $s === 'totalDate') {
                $value = XlsxWriter::excelDate($value);
            }
            $row[$col] = ['v' => $value, 's' => $s];
            $this->trackWidth($col, $value, $s);
            $col++;
        }
        $this->rows[$this->currentRow] = $row;
        $this->currentRow++;
        return $this->currentRow;
    }

    public function addEmptyRow($count = 1)
    {
        $this->currentRow += $count;
        return $this->currentRow;
    }

    /**
     * Título e subtítulo no topo da aba.
     */
    public function addTitle($title, $subtitle = null, $mergeColumns = 6)
    {
        $r = $this->addRow([['v' => $title, 's' => 'title']]);
        $this->rowHeights[$r - 1] = 24;
        $this->mergeCells('A' . $r . ':' . XlsxWriter::columnLetter(max(0, $mergeColumns - 1)) . $r);
        if ($subtitle !== null && $subtitle !== '') {
            foreach ((array)$subtitle as $line) {
                $r = $this->addRow([['v' => $line, 's' => 'subtitle']]);
                $this->mergeCells('A' . $r . ':' . XlsxWriter::columnLetter(max(0, $mergeColumns - 1)) . $r);
            }
        }
        $this->addEmptyRow();
        return $r;
    }

    public function addSection($text)
    {
        $r = $this->addRow([['v' => $text, 's' => 'section']]);
        return $r;
    }

    /**
     * Escreve uma tabela (cabeçalho + linhas + total opcional).
     *
     * @param string[] $headers
     * @param array $rows
     * @param string[] $types estilo de cada coluna (text, int, percent, date, decimal)
     * @param array|null $totalRow valores da linha de total (aceita fórmulas: ['f' => 'SUM(B5:B9)'])
     * @param int $startCol coluna inicial (base zero)
     * @return array informações da tabela: headerRow, firstRow, lastRow, columns e closures range()/header()
     */
    public function addTable(array $headers, array $rows, array $types = [], $totalRow = null, $startCol = 0)
    {
        $pad = array_fill(0, $startCol, null);
        $headerRow = $this->addRow(array_merge($pad, $headers), array_merge($pad, array_fill(0, count($headers), 'header')));
        $this->rowHeights[$headerRow - 1] = 30;
        $styles = array_merge($pad, $types);
        foreach ($rows as $row) {
            $this->addRow(array_merge($pad, array_values($row)), $styles);
        }
        $firstRow = $headerRow + 1;
        $lastRow = $headerRow + count($rows);

        if ($totalRow !== null) {
            $totalStyles = [];
            foreach ($types as $i => $t) {
                $map = ['int' => 'totalInt', 'percent' => 'totalPercent', 'decimal' => 'totalDecimal'];
                $totalStyles[] = isset($map[$t]) ? $map[$t] : 'totalText';
            }
            $this->addRow(array_merge($pad, $totalRow), array_merge($pad, $totalStyles));
        }

        $col0 = $startCol;
        $range = function ($colIndex) use ($col0, $firstRow, $lastRow) {
            $letter = XlsxWriter::columnLetter($col0 + $colIndex);
            return $letter . $firstRow . ':' . $letter . max($firstRow, $lastRow);
        };
        $header = function ($colIndex) use ($col0, $headerRow) {
            return XlsxWriter::columnLetter($col0 + $colIndex) . $headerRow;
        };

        return [
            'headerRow' => $headerRow,
            'firstRow'  => $firstRow,
            'lastRow'   => $lastRow,
            'startCol'  => $startCol,
            'endCol'    => $startCol + count($headers) - 1,
            'count'     => count($rows),
            'range'     => $range,
            'header'    => $header,
        ];
    }

    public function setColumnWidths(array $widths)
    {
        foreach ($widths as $col => $w) {
            $this->widths[$col] = $w;
        }
    }

    public function freezeRows($rows)
    {
        $this->freezeRow = (int)$rows;
    }

    public function setAutoFilter($range)
    {
        $this->autoFilter = $range;
    }

    public function mergeCells($range)
    {
        $this->merges[] = $range;
    }

    /**
     * Adiciona um gráfico nativo do Excel.
     *
     * @param array $chart [
     *   'type'        => 'column'|'bar'|'line'|'pie'|'doughnut',
     *   'title'       => string,
     *   'categories'  => 'A5:A10',
     *   'series'      => [['name' => 'B4', 'values' => 'B5:B10', 'color' => '27AE60'], ...],
     *   'stacked'     => bool,
     *   'percentAxis' => bool,
     *   'dataLabels'  => bool,
     *   'pointColors' => ['27AE60', ...] (pizza/rosca),
     *   'from'        => 'H2', 'to' => 'P20',
     * ]
     */
    public function addChart(array $chart)
    {
        if (empty($chart['series']) || empty($chart['categories'])) {
            return;
        }
        $this->charts[] = $chart;
    }

    /**
     * Valores de um intervalo (linha ou coluna única) para o cache do gráfico.
     */
    public function getRangeValues($range)
    {
        $parts = explode(':', $range);
        list($c1, $r1) = XlsxWriter::cellToIndexes($parts[0]);
        list($c2, $r2) = isset($parts[1]) ? XlsxWriter::cellToIndexes($parts[1]) : [$c1, $r1];
        $values = [];
        for ($r = $r1; $r <= $r2; $r++) {
            for ($c = $c1; $c <= $c2; $c++) {
                $cell = isset($this->rows[$r][$c]) ? $this->rows[$r][$c] : null;
                if ($cell === null) {
                    $values[] = null;
                } elseif ($cell['s'] === 'date') {
                    $values[] = $cell;
                } else {
                    $values[] = is_array($cell['v']) ? null : $cell['v'];
                }
            }
        }
        return $values;
    }

    private function trackWidth($col, $value, $style)
    {
        if ($style === 'title' || $style === 'subtitle' || $style === 'section') {
            return;
        }
        if ($style === 'date') {
            $len = 11;
        } elseif ($style === 'percent' || $style === 'totalPercent') {
            $len = 8;
        } elseif (is_array($value)) {
            $len = 10;
        } else {
            $len = mb_strlen((string)$value, 'UTF-8');
            if ($style === 'header') {
                $len = min($len, 22) + 2;
            }
        }
        if (!isset($this->autoWidths[$col]) || $this->autoWidths[$col] < $len) {
            $this->autoWidths[$col] = $len;
        }
    }

    /**
     * @param bool $selected
     * @param string|null $drawingRelId
     * @return string
     */
    public function toXml($selected, $drawingRelId)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        $maxCol = 0;
        foreach ($this->rows as $row) {
            $maxCol = max($maxCol, count($row) ? max(array_keys($row)) : 0);
        }
        $dimension = 'A1:' . XlsxWriter::columnLetter($maxCol) . max(1, $this->currentRow);
        $xml .= '<dimension ref="' . $dimension . '"/>';

        $xml .= '<sheetViews><sheetView showGridLines="0" workbookViewId="0"' . ($selected ? ' tabSelected="1"' : '') . '>';
        if ($this->freezeRow > 0) {
            $top = 'A' . ($this->freezeRow + 1);
            $xml .= '<pane ySplit="' . $this->freezeRow . '" topLeftCell="' . $top . '" activePane="bottomLeft" state="frozen"/>'
                . '<selection pane="bottomLeft" activeCell="' . $top . '" sqref="' . $top . '"/>';
        }
        $xml .= '</sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="15"/>';

        $cols = '';
        for ($c = 0; $c <= $maxCol; $c++) {
            if (isset($this->widths[$c])) {
                $w = $this->widths[$c];
            } elseif (isset($this->autoWidths[$c])) {
                $w = min(60, max(10, $this->autoWidths[$c] + 3));
            } else {
                $w = 12;
            }
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $xml .= '<cols>' . $cols . '</cols>';

        $xml .= '<sheetData>';
        ksort($this->rows);
        foreach ($this->rows as $r => $row) {
            $rowNumber = $r + 1;
            $xml .= '<row r="' . $rowNumber . '"'
                . (isset($this->rowHeights[$r]) ? ' ht="' . $this->rowHeights[$r] . '" customHeight="1"' : '')
                . '>';
            foreach ($row as $c => $cell) {
                $ref = XlsxWriter::columnLetter($c) . $rowNumber;
                $styleId = ($cell['s'] !== null && isset(XlsxWriter::$styles[$cell['s']])) ? XlsxWriter::$styles[$cell['s']] : 0;
                $s = $styleId ? ' s="' . $styleId . '"' : '';
                $v = $cell['v'];

                if (is_array($v) && isset($v['f'])) {
                    $xml .= '<c r="' . $ref . '"' . $s . '><f>' . XlsxWriter::esc($v['f']) . '</f></c>';
                } elseif ($v === null || $v === '') {
                    if ($styleId) {
                        $xml .= '<c r="' . $ref . '"' . $s . '/>';
                    }
                } elseif (is_bool($v)) {
                    $xml .= '<c r="' . $ref . '"' . $s . ' t="b"><v>' . ($v ? 1 : 0) . '</v></c>';
                } elseif ((is_int($v) || is_float($v)) && is_finite($v)) {
                    $xml .= '<c r="' . $ref . '"' . $s . '><v>' . $this->formatNumber($v) . '</v></c>';
                } elseif (is_string($v) && $cell['s'] !== 'text' && $cell['s'] !== 'header' && preg_match('/^-?\d{1,15}(\.\d+)?$/', $v) && !preg_match('/^-?0\d/', $v)) {
                    $xml .= '<c r="' . $ref . '"' . $s . '><v>' . $v . '</v></c>';
                } else {
                    $xml .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . XlsxWriter::esc($v) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if ($this->autoFilter) {
            $xml .= '<autoFilter ref="' . $this->autoFilter . '"/>';
        }
        if (!empty($this->merges)) {
            $xml .= '<mergeCells count="' . count($this->merges) . '">';
            foreach ($this->merges as $m) {
                $xml .= '<mergeCell ref="' . $m . '"/>';
            }
            $xml .= '</mergeCells>';
        }
        $xml .= '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
        $xml .= '<pageSetup paperSize="9" orientation="landscape" fitToHeight="0"/>';
        if ($drawingRelId) {
            $xml .= '<drawing r:id="' . $drawingRelId . '"/>';
        }

        return $xml . '</worksheet>';
    }

    private function formatNumber($v)
    {
        if (is_int($v)) {
            return (string)$v;
        }
        $s = rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
        return $s === '-0' ? '0' : $s;
    }
}
