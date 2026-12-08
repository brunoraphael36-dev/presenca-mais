<?php

namespace app\components\report;

/**
 * Gerador leve de planilhas XLSX (Office Open XML) sem dependências externas.
 *
 * Suporta: múltiplas abas, estilos pré-definidos, largura de colunas automática,
 * linhas congeladas, autofiltro, células mescladas e gráficos nativos do Excel
 * (colunas, barras, linhas, pizza e rosca).
 *
 * Compatível com PHP 5.6+ (requer a extensão zip).
 *
 * Exemplo:
 *   $xlsx  = new XlsxWriter();
 *   $sheet = $xlsx->addSheet('Resumo');
 *   $sheet->addTitle('Relatório', 'Gerado em 01/01/2026');
 *   $t = $sheet->addTable(['Status', 'Qtd'], [['Presente', 10]], ['text', 'int']);
 *   $sheet->addChart(['type' => 'pie', 'title' => 'Status',
 *       'categories' => $t['range'](0), 'series' => [['name' => $t['header'](1), 'values' => $t['range'](1)]],
 *       'from' => 'E2', 'to' => 'L18']);
 *   $xlsx->send('relatorio.xlsx');
 */
class XlsxWriter
{
    /** @var XlsxSheet[] */
    private $sheets = [];

    /** @var string */
    public $title = '';

    /** @var string */
    public $creator = 'Presença+';

    /**
     * Índices dos estilos (cellXfs) definidos em styles.xml.
     */
    public static $styles = [
        'default'      => 0,
        'header'       => 1,
        'text'         => 2,
        'int'          => 3,
        'percent'      => 4,
        'date'         => 5,
        'title'        => 6,
        'subtitle'     => 7,
        'totalText'    => 8,
        'totalInt'     => 9,
        'totalPercent' => 10,
        'decimal'      => 11,
        'totalDecimal' => 12,
        'section'      => 13,
        'label'        => 14,
    ];

    /**
     * @param string $name
     * @return XlsxSheet
     */
    public function addSheet($name)
    {
        $name = self::sanitizeSheetName($name);
        $base = $name;
        $i = 2;
        while ($this->hasSheet($name)) {
            $suffix = ' (' . $i++ . ')';
            $name = mb_substr($base, 0, 31 - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
        }
        $sheet = new XlsxSheet($name);
        $this->sheets[] = $sheet;
        return $sheet;
    }

    private function hasSheet($name)
    {
        foreach ($this->sheets as $sheet) {
            if (mb_strtolower($sheet->getName(), 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                return true;
            }
        }
        return false;
    }

    public static function sanitizeSheetName($name)
    {
        $name = str_replace(['[', ']', ':', '*', '?', '/', '\\'], '-', (string)$name);
        $name = trim($name, "' ");
        if ($name === '') {
            $name = 'Planilha';
        }
        return mb_substr($name, 0, 31, 'UTF-8');
    }

    /**
     * Gera o arquivo em disco.
     *
     * @param string $path
     * @throws \RuntimeException
     */
    public function save($path)
    {
        if (!class_exists('ZipArchive')) {
            throw new \RuntimeException('A extensão PHP "zip" é necessária para gerar arquivos Excel.');
        }
        if (empty($this->sheets)) {
            $this->addSheet('Planilha1');
        }

        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Não foi possível criar o arquivo Excel.');
        }

        $chartNumber = 0;
        $drawingNumber = 0;
        $overrides = [];

        foreach ($this->sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $charts = $sheet->getCharts();
            $drawingRelId = null;

            if (!empty($charts)) {
                $drawingNumber++;
                $drawingRelId = 'rId1';
                $anchors = '';
                $drawingRels = '';
                foreach ($charts as $chartIndex => $chart) {
                    $chartNumber++;
                    $relId = 'rId' . ($chartIndex + 1);
                    $zip->addFromString('xl/charts/chart' . $chartNumber . '.xml', $this->chartXml($sheet, $chart));
                    $overrides[] = ['/xl/charts/chart' . $chartNumber . '.xml', 'application/vnd.openxmlformats-officedocument.drawingml.chart+xml'];
                    $drawingRels .= '<Relationship Id="' . $relId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/chart' . $chartNumber . '.xml"/>';
                    $anchors .= $this->anchorXml($chart, $chartIndex + 2, $relId);
                }
                $zip->addFromString(
                    'xl/drawings/drawing' . $drawingNumber . '.xml',
                    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                    . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
                    . $anchors . '</xdr:wsDr>'
                );
                $zip->addFromString(
                    'xl/drawings/_rels/drawing' . $drawingNumber . '.xml.rels',
                    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $drawingRels . '</Relationships>'
                );
                $zip->addFromString(
                    'xl/worksheets/_rels/sheet' . $sheetNumber . '.xml.rels',
                    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing' . $drawingNumber . '.xml"/>'
                    . '</Relationships>'
                );
                $overrides[] = ['/xl/drawings/drawing' . $drawingNumber . '.xml', 'application/vnd.openxmlformats-officedocument.drawing+xml'];
            }

            $zip->addFromString('xl/worksheets/sheet' . $sheetNumber . '.xml', $sheet->toXml($index === 0, $drawingRelId));
            $overrides[] = ['/xl/worksheets/sheet' . $sheetNumber . '.xml', 'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml'];
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml($overrides));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->coreXml());
        $zip->addFromString('docProps/app.xml', $this->appXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        $zip->close();
    }

    /**
     * Retorna o conteúdo binário do arquivo XLSX.
     *
     * @return string
     */
    public function getContent()
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        try {
            $this->save($tmp);
            return file_get_contents($tmp);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    /**
     * Envia o arquivo para download através do componente de resposta do Yii.
     *
     * @param string $filename
     * @return \yii\web\Response
     */
    public function send($filename)
    {
        return \Yii::$app->response->sendContentAsFile($this->getContent(), $filename, [
            'mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ------------------------------------------------------------------
    // XML do pacote
    // ------------------------------------------------------------------

    private function contentTypesXml(array $overrides)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>';
        foreach ($overrides as $o) {
            $xml .= '<Override PartName="' . $o[0] . '" ContentType="' . $o[1] . '"/>';
        }
        return $xml . '</Types>';
    }

    private function rootRelsXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function coreXml()
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>' . self::esc($this->title) . '</dc:title>'
            . '<dc:creator>' . self::esc($this->creator) . '</dc:creator>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified>'
            . '</cp:coreProperties>';
    }

    private function appXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>Microsoft Excel</Application></Properties>';
    }

    private function workbookXml()
    {
        $sheets = '';
        $names = '';
        foreach ($this->sheets as $i => $sheet) {
            $sheets .= '<sheet name="' . self::esc($sheet->getName()) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
            $filter = $sheet->getAutoFilter();
            if ($filter) {
                list($a, $b) = explode(':', $filter);
                $names .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">'
                    . self::esc(self::quoteSheet($sheet->getName()) . '!' . self::absRef($a) . ':' . self::absRef($b))
                    . '</definedName>';
            }
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="0"/></bookViews>'
            . '<sheets>' . $sheets . '</sheets>'
            . ($names !== '' ? '<definedNames>' . $names . '</definedNames>' : '')
            . '</workbook>';
    }

    private function workbookRelsXml()
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $count = count($this->sheets);
        for ($i = 1; $i <= $count; $i++) {
            $xml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $xml .= '<Relationship Id="rId' . ($count + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return $xml . '</Relationships>';
    }

    private function stylesXml()
    {
        $border = 'borderId="1" applyBorder="1"';
        $xfs = [
            /* 0 default      */ '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>',
            /* 1 header       */ '<xf numFmtId="0" fontId="1" fillId="2" ' . $border . ' xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>',
            /* 2 text         */ '<xf numFmtId="0" fontId="0" fillId="0" ' . $border . ' xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>',
            /* 3 int          */ '<xf numFmtId="3" fontId="0" fillId="0" ' . $border . ' xfId="0" applyNumberFormat="1"/>',
            /* 4 percent      */ '<xf numFmtId="164" fontId="0" fillId="0" ' . $border . ' xfId="0" applyNumberFormat="1"/>',
            /* 5 date         */ '<xf numFmtId="165" fontId="0" fillId="0" ' . $border . ' xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center"/></xf>',
            /* 6 title        */ '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>',
            /* 7 subtitle     */ '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>',
            /* 8 totalText    */ '<xf numFmtId="0" fontId="4" fillId="3" ' . $border . ' xfId="0" applyFont="1" applyFill="1"/>',
            /* 9 totalInt     */ '<xf numFmtId="3" fontId="4" fillId="3" ' . $border . ' xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/>',
            /* 10 totalPercent*/ '<xf numFmtId="164" fontId="4" fillId="3" ' . $border . ' xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/>',
            /* 11 decimal     */ '<xf numFmtId="166" fontId="0" fillId="0" ' . $border . ' xfId="0" applyNumberFormat="1"/>',
            /* 12 totalDecimal*/ '<xf numFmtId="166" fontId="4" fillId="3" ' . $border . ' xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/>',
            /* 13 section     */ '<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1"/>',
            /* 14 label       */ '<xf numFmtId="0" fontId="4" fillId="3" ' . $border . ' xfId="0" applyFont="1" applyFill="1"/>',
        ];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3">'
            . '<numFmt numFmtId="164" formatCode="0.0%"/>'
            . '<numFmt numFmtId="165" formatCode="dd/mm/yyyy"/>'
            . '<numFmt numFmtId="166" formatCode="0.0"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'
            . '<font><b/><sz val="16"/><color rgb="FF082B49"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF666666"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'
            . '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF082B49"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF082B49"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2F6"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD0D7DE"/></left><right style="thin"><color rgb="FFD0D7DE"/></right>'
            . '<top style="thin"><color rgb="FFD0D7DE"/></top><bottom style="thin"><color rgb="FFD0D7DE"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . count($xfs) . '">' . implode('', $xfs) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '<dxfs count="0"/><tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            . '</styleSheet>';
    }

    // ------------------------------------------------------------------
    // Gráficos
    // ------------------------------------------------------------------

    private function anchorXml(array $chart, $id, $relId)
    {
        list($fc, $fr) = self::cellToIndexes($chart['from']);
        list($tc, $tr) = self::cellToIndexes($chart['to']);
        $name = self::esc(isset($chart['title']) ? $chart['title'] : 'Gráfico ' . ($id - 1));

        return '<xdr:twoCellAnchor editAs="oneCell">'
            . '<xdr:from><xdr:col>' . $fc . '</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>' . $fr . '</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from>'
            . '<xdr:to><xdr:col>' . $tc . '</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>' . $tr . '</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to>'
            . '<xdr:graphicFrame macro="">'
            . '<xdr:nvGraphicFramePr><xdr:cNvPr id="' . $id . '" name="' . $name . '"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr>'
            . '<xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm>'
            . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart">'
            . '<c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="' . $relId . '"/>'
            . '</a:graphicData></a:graphic>'
            . '</xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor>';
    }

    private function chartXml(XlsxSheet $sheet, array $chart)
    {
        $type = isset($chart['type']) ? $chart['type'] : 'column';
        $stacked = !empty($chart['stacked']);
        $percentAxis = !empty($chart['percentAxis']);
        $palette = ['2E86DE', 'E74C3C', 'F39C12', '27AE60', '8E44AD', '16A085', '34495E', 'D35400'];

        $sheetRef = self::quoteSheet($sheet->getName());
        $catRange = $chart['categories'];
        $categories = $sheet->getRangeValues($catRange);
        $ptCount = count($categories);

        $catXml = '<c:cat><c:strRef><c:f>' . self::esc($sheetRef . '!' . self::absRange($catRange)) . '</c:f><c:strCache><c:ptCount val="' . $ptCount . '"/>';
        foreach ($categories as $i => $v) {
            $catXml .= '<c:pt idx="' . $i . '"><c:v>' . self::esc(self::displayValue($v)) . '</c:v></c:pt>';
        }
        $catXml .= '</c:strCache></c:strRef></c:cat>';

        $seriesXml = '';
        foreach ($chart['series'] as $i => $serie) {
            $color = isset($serie['color']) ? $serie['color'] : $palette[$i % count($palette)];
            $values = $sheet->getRangeValues($serie['values']);

            $txXml = '';
            if (!empty($serie['name'])) {
                $nameValues = $sheet->getRangeValues($serie['name']);
                $txXml = '<c:tx><c:strRef><c:f>' . self::esc($sheetRef . '!' . self::absRange($serie['name'])) . '</c:f>'
                    . '<c:strCache><c:ptCount val="1"/><c:pt idx="0"><c:v>' . self::esc(self::displayValue(reset($nameValues))) . '</c:v></c:pt></c:strCache>'
                    . '</c:strRef></c:tx>';
            }

            $valXml = '<c:val><c:numRef><c:f>' . self::esc($sheetRef . '!' . self::absRange($serie['values'])) . '</c:f><c:numCache><c:formatCode>General</c:formatCode><c:ptCount val="' . count($values) . '"/>';
            foreach ($values as $j => $v) {
                if (is_numeric($v)) {
                    $valXml .= '<c:pt idx="' . $j . '"><c:v>' . $v . '</c:v></c:pt>';
                }
            }
            $valXml .= '</c:numCache></c:numRef></c:val>';

            $seriesXml .= '<c:ser><c:idx val="' . $i . '"/><c:order val="' . $i . '"/>' . $txXml;

            if ($type === 'pie' || $type === 'doughnut') {
                $seriesXml .= '<c:spPr><a:ln w="12700"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill></a:ln></c:spPr>';
                $pointColors = isset($chart['pointColors']) ? $chart['pointColors'] : $palette;
                for ($p = 0; $p < $ptCount; $p++) {
                    $seriesXml .= '<c:dPt><c:idx val="' . $p . '"/><c:bubble3D val="0"/><c:spPr><a:solidFill><a:srgbClr val="' . $pointColors[$p % count($pointColors)] . '"/></a:solidFill>'
                        . '<a:ln w="12700"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill></a:ln></c:spPr></c:dPt>';
                }
                $seriesXml .= '<c:dLbls><c:spPr><a:noFill/><a:ln><a:noFill/></a:ln></c:spPr>'
                    . '<c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="1000" b="1"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill></a:defRPr></a:pPr><a:endParaRPr lang="pt-BR"/></a:p></c:txPr>'
                    . '<c:showLegendKey val="0"/><c:showVal val="0"/><c:showCatName val="0"/><c:showSerName val="0"/><c:showPercent val="1"/><c:showBubbleSize val="0"/><c:showLeaderLines val="1"/></c:dLbls>';
            } elseif ($type === 'line') {
                $seriesXml .= '<c:spPr><a:ln w="28575" cap="rnd"><a:solidFill><a:srgbClr val="' . $color . '"/></a:solidFill><a:round/></a:ln></c:spPr>'
                    . '<c:marker><c:symbol val="circle"/><c:size val="5"/><c:spPr><a:solidFill><a:srgbClr val="' . $color . '"/></a:solidFill></c:spPr></c:marker>';
            } else {
                $seriesXml .= '<c:spPr><a:solidFill><a:srgbClr val="' . $color . '"/></a:solidFill></c:spPr><c:invertIfNegative val="0"/>';
                if (!empty($chart['dataLabels'])) {
                    $seriesXml .= '<c:dLbls>'
                        . ($percentAxis ? '<c:numFmt formatCode="0.0%" sourceLinked="0"/>' : '')
                        . '<c:spPr><a:noFill/><a:ln><a:noFill/></a:ln></c:spPr>'
                        . '<c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="900"/></a:pPr><a:endParaRPr lang="pt-BR"/></a:p></c:txPr>'
                        . '<c:dLblPos val="' . ($stacked ? 'ctr' : 'outEnd') . '"/>'
                        . '<c:showLegendKey val="0"/><c:showVal val="1"/><c:showCatName val="0"/><c:showSerName val="0"/><c:showPercent val="0"/><c:showBubbleSize val="0"/></c:dLbls>';
                }
            }

            $seriesXml .= $catXml . $valXml;
            if ($type === 'line') {
                $seriesXml .= '<c:smooth val="0"/>';
            }
            $seriesXml .= '</c:ser>';
        }

        $axes = '<c:axId val="500000001"/><c:axId val="500000002"/>';
        switch ($type) {
            case 'pie':
                $plot = '<c:pieChart><c:varyColors val="1"/>' . $seriesXml . '<c:firstSliceAng val="0"/></c:pieChart>';
                break;
            case 'doughnut':
                $plot = '<c:doughnutChart><c:varyColors val="1"/>' . $seriesXml . '<c:firstSliceAng val="0"/><c:holeSize val="55"/></c:doughnutChart>';
                break;
            case 'line':
                $plot = '<c:lineChart><c:grouping val="standard"/><c:varyColors val="0"/>' . $seriesXml . '<c:marker val="1"/>' . $axes . '</c:lineChart>';
                break;
            default:
                $plot = '<c:barChart><c:barDir val="' . ($type === 'bar' ? 'bar' : 'col') . '"/>'
                    . '<c:grouping val="' . ($stacked ? 'stacked' : 'clustered') . '"/><c:varyColors val="0"/>'
                    . $seriesXml
                    . '<c:gapWidth val="60"/>' . ($stacked ? '<c:overlap val="100"/>' : '')
                    . $axes . '</c:barChart>';
        }

        $hasAxes = !in_array($type, ['pie', 'doughnut'], true);
        if ($hasAxes) {
            $catPos = $type === 'bar' ? 'l' : 'b';
            $valPos = $type === 'bar' ? 'b' : 'l';
            $axisText = '<c:txPr><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="900"><a:solidFill><a:srgbClr val="595959"/></a:solidFill></a:defRPr></a:pPr><a:endParaRPr lang="pt-BR"/></a:p></c:txPr>';
            $plot .= '<c:catAx><c:axId val="500000001"/><c:scaling><c:orientation val="' . ($type === 'bar' ? 'maxMin' : 'minMax') . '"/></c:scaling>'
                . '<c:delete val="0"/><c:axPos val="' . $catPos . '"/><c:numFmt formatCode="General" sourceLinked="1"/>'
                . '<c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/>'
                . '<c:spPr><a:ln w="9525"><a:solidFill><a:srgbClr val="BFBFBF"/></a:solidFill></a:ln></c:spPr>' . $axisText
                . '<c:crossAx val="500000002"/><c:crosses val="autoZero"/><c:auto val="0"/><c:lblAlgn val="ctr"/><c:lblOffset val="100"/><c:noMultiLvlLbl val="0"/></c:catAx>'
                . '<c:valAx><c:axId val="500000002"/><c:scaling><c:orientation val="minMax"/>'
                . ($percentAxis ? '<c:max val="1"/><c:min val="0"/>' : '<c:min val="0"/>')
                . '</c:scaling><c:delete val="0"/><c:axPos val="' . $valPos . '"/>'
                . '<c:majorGridlines><c:spPr><a:ln w="9525"><a:solidFill><a:srgbClr val="E5E5E5"/></a:solidFill></a:ln></c:spPr></c:majorGridlines>'
                . '<c:numFmt formatCode="' . ($percentAxis ? '0%' : '#,##0') . '" sourceLinked="0"/>'
                . '<c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/>'
                . '<c:spPr><a:ln><a:noFill/></a:ln></c:spPr>' . $axisText
                . '<c:crossAx val="500000001"/><c:crosses val="' . ($type === 'bar' ? 'max' : 'autoZero') . '"/><c:crossBetween val="between"/></c:valAx>';
        }

        $showLegend = isset($chart['legend']) ? (bool)$chart['legend'] : (count($chart['series']) > 1 || !$hasAxes);
        $title = isset($chart['title']) ? $chart['title'] : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<c:lang val="pt-BR"/><c:roundedCorners val="0"/>'
            . '<c:chart>'
            . ($title !== ''
                ? '<c:title><c:tx><c:rich><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr sz="1200" b="1"/></a:pPr><a:r><a:rPr lang="pt-BR" sz="1200" b="1"><a:solidFill><a:srgbClr val="082B49"/></a:solidFill></a:rPr><a:t>' . self::esc($title) . '</a:t></a:r></a:p></c:rich></c:tx><c:overlay val="0"/></c:title><c:autoTitleDeleted val="0"/>'
                : '<c:autoTitleDeleted val="1"/>')
            . '<c:plotArea><c:layout/>' . $plot . '</c:plotArea>'
            . ($showLegend ? '<c:legend><c:legendPos val="' . ($hasAxes ? 'b' : 'r') . '"/><c:overlay val="0"/></c:legend>' : '')
            . '<c:plotVisOnly val="1"/><c:dispBlanksAs val="gap"/>'
            . '</c:chart>'
            . '<c:spPr><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill><a:ln w="9525"><a:solidFill><a:srgbClr val="D9D9D9"/></a:solidFill></a:ln></c:spPr>'
            . '</c:chartSpace>';
    }

    // ------------------------------------------------------------------
    // Utilitários
    // ------------------------------------------------------------------

    public static function esc($value)
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$value);
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function displayValue($v)
    {
        if (is_array($v)) {
            if (isset($v['s']) && $v['s'] === 'date' && is_numeric($v['v'])) {
                return gmdate('d/m/Y', (int)round(($v['v'] - 25569) * 86400));
            }
            return isset($v['v']) ? (string)$v['v'] : '';
        }
        return (string)$v;
    }

    public static function quoteSheet($name)
    {
        return "'" . str_replace("'", "''", $name) . "'";
    }

    public static function columnLetter($index)
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int)(($index - $mod) / 26);
        }
        return $letter;
    }

    /**
     * 'B3' => [1, 2] (coluna, linha) base zero.
     */
    public static function cellToIndexes($cell)
    {
        if (!preg_match('/^\$?([A-Z]+)\$?(\d+)$/', strtoupper($cell), $m)) {
            throw new \InvalidArgumentException('Referência de célula inválida: ' . $cell);
        }
        $col = 0;
        $len = strlen($m[1]);
        for ($i = 0; $i < $len; $i++) {
            $col = $col * 26 + (ord($m[1][$i]) - 64);
        }
        return [$col - 1, (int)$m[2] - 1];
    }

    public static function absRef($cell)
    {
        list($c, $r) = self::cellToIndexes($cell);
        return '$' . self::columnLetter($c) . '$' . ($r + 1);
    }

    public static function absRange($range)
    {
        $parts = explode(':', $range);
        return count($parts) === 2
            ? self::absRef($parts[0]) . ':' . self::absRef($parts[1])
            : self::absRef($parts[0]);
    }

    /**
     * Converte data (string Y-m-d, timestamp ou DateTime) para número serial do Excel.
     */
    public static function excelDate($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTime) {
            $dt = $value;
        } elseif (is_numeric($value)) {
            $dt = new \DateTime('@' . (int)$value);
        } else {
            $dt = new \DateTime(substr((string)$value, 0, 10), new \DateTimeZone('UTC'));
        }
        $base = new \DateTime('1899-12-30', new \DateTimeZone('UTC'));
        $day = new \DateTime($dt->format('Y-m-d'), new \DateTimeZone('UTC'));
        return (int)$base->diff($day)->days;
    }
}
