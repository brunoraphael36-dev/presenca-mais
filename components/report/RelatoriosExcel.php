<?php

namespace app\components\report;

use app\models\Grupo;
use app\models\Participante;
use Yii;

/**
 * Monta as planilhas Excel (com gráficos nativos) de cada módulo.
 */
class RelatoriosExcel
{
    const CHART_WIDTH = 8;   // colunas
    const CHART_HEIGHT = 17; // linhas

    // ------------------------------------------------------------------
    // Presença
    // ------------------------------------------------------------------

    /**
     * @param RelatorioFiltro $filtro
     * @return XlsxWriter
     */
    public static function presenca(RelatorioFiltro $filtro)
    {
        $f = $filtro->toFiltros();
        $xlsx = new XlsxWriter();
        $xlsx->title = 'Relatório de Presença';

        $totais = EstatisticaService::totais($f);
        $status = EstatisticaService::porStatus($f);
        $grupos = EstatisticaService::porGrupo($f);
        $participantes = EstatisticaService::porParticipante($f);
        $porData = EstatisticaService::porData($f);
        $porMes = EstatisticaService::porMes($f);

        // ---------------- Resumo ----------------
        $s = $xlsx->addSheet('Resumo');
        $s->setColumnWidths([0 => 34, 1 => 22, 2 => 14, 3 => 14, 4 => 14, 5 => 14, 6 => 14]);
        $s->addTitle('Relatório de Presença', self::subtitulos($filtro), 7);

        $s->addSection('Indicadores');
        self::indicadores($s, [
            ['Total de registros', $totais['total'], 'int'],
            ['Participantes distintos', $totais['participantes'], 'int'],
            ['Dias de chamada', $totais['dias'], 'int'],
            ['Presenças', $totais['presentes'], 'int'],
            ['Faltas', $totais['faltas'], 'int'],
            ['Faltas justificadas', $totais['justificadas'], 'int'],
            ['% de presença', $totais['percentual'], 'percent'],
        ]);
        $s->addEmptyRow();

        $start = $s->nextRow();
        $s->addSection('Distribuição por status');
        $rows = [];
        foreach ($status as $st) {
            $rows[] = [$st['label'], $st['total'], $st['percentual']];
        }
        $t = $s->addTable(['Status', 'Quantidade', '% do total'], $rows, ['text', 'int', 'percent'],
            ['Total', $totais['total'], $totais['total'] > 0 ? 1 : 0]);
        $end = self::chart($s, $start, [
            'type'        => 'doughnut',
            'title'       => 'Distribuição por status',
            'categories'  => call_user_func($t['range'], 0),
            'series'      => [['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1)]],
            'pointColors' => array_values(EstatisticaService::$statusColors),
        ], 'I');
        self::skipTo($s, $end + 2);

        if (!empty($grupos)) {
            $start = $s->nextRow();
            $s->addSection('Frequência por grupo');
            $rows = [];
            $tot = ['participantes' => 0, 'presentes' => 0, 'faltas' => 0, 'justificadas' => 0, 'total' => 0];
            foreach ($grupos as $g) {
                $rows[] = [$g['grupo'], $g['participantes'], $g['presentes'], $g['faltas'], $g['justificadas'], $g['total'], $g['percentual']];
                foreach ($tot as $k => $v) {
                    $tot[$k] += $g[$k];
                }
            }
            $t = $s->addTable(
                ['Grupo', 'Participantes', 'Presenças', 'Faltas', 'Justificadas', 'Total', '% Presença'],
                $rows,
                ['text', 'int', 'int', 'int', 'int', 'int', 'percent'],
                ['Total', $tot['participantes'], $tot['presentes'], $tot['faltas'], $tot['justificadas'], $tot['total'],
                    $tot['total'] > 0 ? $tot['presentes'] / $tot['total'] : 0]
            );
            $end = self::chart($s, $start, [
                'type'       => 'column',
                'stacked'    => true,
                'title'      => 'Presenças e faltas por grupo',
                'categories' => call_user_func($t['range'], 0),
                'series'     => [
                    ['name' => call_user_func($t['header'], 2), 'values' => call_user_func($t['range'], 2), 'color' => EstatisticaService::$statusColors[1]],
                    ['name' => call_user_func($t['header'], 3), 'values' => call_user_func($t['range'], 3), 'color' => EstatisticaService::$statusColors[0]],
                    ['name' => call_user_func($t['header'], 4), 'values' => call_user_func($t['range'], 4), 'color' => EstatisticaService::$statusColors[2]],
                ],
            ], 'I');
            $end2 = self::chart($s, $start, [
                'type'        => 'bar',
                'percentAxis' => true,
                'dataLabels'  => true,
                'title'       => '% de presença por grupo',
                'categories'  => call_user_func($t['range'], 0),
                'series'      => [['name' => call_user_func($t['header'], 6), 'values' => call_user_func($t['range'], 6), 'color' => '2E86DE']],
            ], 'Q');
            self::skipTo($s, max($end, $end2) + 2);
        }

        // Participantes com menor frequência
        $ranking = array_values($participantes);
        usort($ranking, function ($a, $b) {
            if ($a['percentual'] == $b['percentual']) {
                return $b['total'] - $a['total'];
            }
            return $a['percentual'] < $b['percentual'] ? -1 : 1;
        });
        $ranking = array_slice($ranking, 0, 10);
        if (!empty($ranking)) {
            $start = $s->nextRow();
            $s->addSection('Participantes com menor frequência (top 10)');
            $rows = [];
            foreach ($ranking as $p) {
                $rows[] = [$p['nome'], $p['grupo'], $p['presentes'], $p['faltas'] + $p['justificadas'], $p['total'], $p['percentual']];
            }
            $t = $s->addTable(['Participante', 'Grupo', 'Presenças', 'Faltas (total)', 'Registros', '% Presença'], $rows,
                ['text', 'text', 'int', 'int', 'int', 'percent']);
            $end = self::chart($s, $start, [
                'type'        => 'bar',
                'percentAxis' => true,
                'dataLabels'  => true,
                'title'       => 'Menor frequência',
                'categories'  => call_user_func($t['range'], 0),
                'series'      => [['name' => call_user_func($t['header'], 5), 'values' => call_user_func($t['range'], 5), 'color' => 'E74C3C']],
            ], 'I');
            self::skipTo($s, $end + 1);
        }

        // ---------------- Evolução ----------------
        if (!empty($porData)) {
            $e = $xlsx->addSheet('Evolução diária');
            $e->addTitle('Evolução diária da presença', [EstatisticaService::descricaoPeriodo($f)], 7);
            $rows = [];
            foreach ($porData as $d) {
                $rows[] = [$d['data'], $d['presentes'], $d['faltas'], $d['justificadas'], $d['total'], $d['percentual']];
            }
            $headerRow = $e->nextRow();
            $t = $e->addTable(['Data', 'Presenças', 'Faltas', 'Justificadas', 'Total', '% Presença'], $rows,
                ['date', 'int', 'int', 'int', 'int', 'percent'],
                ['Total', $totais['presentes'], $totais['faltas'], $totais['justificadas'], $totais['total'], $totais['percentual']]);
            $e->freezeRows($headerRow);
            $e->setColumnWidths([0 => 14, 1 => 12, 2 => 12, 3 => 13, 4 => 12, 5 => 13]);

            $end = self::chart($e, $headerRow, [
                'type'       => 'column',
                'stacked'    => true,
                'title'      => 'Presenças e faltas por data',
                'categories' => call_user_func($t['range'], 0),
                'series'     => [
                    ['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1), 'color' => EstatisticaService::$statusColors[1]],
                    ['name' => call_user_func($t['header'], 2), 'values' => call_user_func($t['range'], 2), 'color' => EstatisticaService::$statusColors[0]],
                    ['name' => call_user_func($t['header'], 3), 'values' => call_user_func($t['range'], 3), 'color' => EstatisticaService::$statusColors[2]],
                ],
            ], 'H', 12);
            self::chart($e, $end + 2, [
                'type'        => 'line',
                'percentAxis' => true,
                'title'       => '% de presença por data',
                'categories'  => call_user_func($t['range'], 0),
                'series'      => [['name' => call_user_func($t['header'], 5), 'values' => call_user_func($t['range'], 5), 'color' => '2E86DE']],
            ], 'H', 12);
        }

        if (count($porMes) > 1) {
            $m = $xlsx->addSheet('Evolução mensal');
            $m->addTitle('Evolução mensal da presença', [EstatisticaService::descricaoPeriodo($f)], 7);
            $rows = [];
            foreach ($porMes as $d) {
                $rows[] = [self::mesLabel($d['mes']), $d['presentes'], $d['faltas'], $d['justificadas'], $d['total'], $d['percentual']];
            }
            $headerRow = $m->nextRow();
            $t = $m->addTable(['Mês', 'Presenças', 'Faltas', 'Justificadas', 'Total', '% Presença'], $rows,
                ['text', 'int', 'int', 'int', 'int', 'percent']);
            $m->freezeRows($headerRow);
            $end = self::chart($m, $headerRow, [
                'type'       => 'column',
                'stacked'    => true,
                'title'      => 'Presenças e faltas por mês',
                'categories' => call_user_func($t['range'], 0),
                'series'     => [
                    ['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1), 'color' => EstatisticaService::$statusColors[1]],
                    ['name' => call_user_func($t['header'], 2), 'values' => call_user_func($t['range'], 2), 'color' => EstatisticaService::$statusColors[0]],
                    ['name' => call_user_func($t['header'], 3), 'values' => call_user_func($t['range'], 3), 'color' => EstatisticaService::$statusColors[2]],
                ],
            ], 'H', 12);
            self::chart($m, $end + 2, [
                'type'        => 'line',
                'percentAxis' => true,
                'title'       => '% de presença por mês',
                'categories'  => call_user_func($t['range'], 0),
                'series'      => [['name' => call_user_func($t['header'], 5), 'values' => call_user_func($t['range'], 5), 'color' => '2E86DE']],
            ], 'H', 12);
        }

        // ---------------- Por participante ----------------
        $p = $xlsx->addSheet('Por participante');
        $rows = [];
        foreach ($participantes as $row) {
            $rows[] = [
                $row['nome'], ['v' => $row['matricula'], 's' => 'text'], $row['grupo'], $row['idade'] !== null ? (int)$row['idade'] : null,
                $row['presentes'], $row['faltas'], $row['justificadas'], $row['total'], $row['percentual'], $row['ultimaPresenca'],
            ];
        }
        $t = $p->addTable(
            ['Participante', 'Registro', 'Grupo', 'Idade', 'Presenças', 'Faltas', 'Justificadas', 'Total', '% Presença', 'Última presença'],
            $rows,
            ['text', 'text', 'text', 'int', 'int', 'int', 'int', 'int', 'percent', 'date']
        );
        $p->freezeRows(1);
        $p->setAutoFilter('A1:J' . max(1, $t['lastRow']));

        // ---------------- Registros ----------------
        $r = $xlsx->addSheet('Registros');
        $rows = [];
        foreach (EstatisticaService::registros($f) as $row) {
            $rows[] = [
                $row['data'], ['v' => $row['matricula'], 's' => 'text'], $row['nome'], $row['grupo'],
                EstatisticaService::statusLabel($row['presenca']), $row['justificativa'],
            ];
        }
        $t = $r->addTable(['Data', 'Registro', 'Participante', 'Grupo', 'Status', 'Justificativa'], $rows,
            ['date', 'text', 'text', 'text', 'text', 'text']);
        $r->freezeRows(1);
        $r->setAutoFilter('A1:F' . max(1, $t['lastRow']));

        return $xlsx;
    }

    // ------------------------------------------------------------------
    // Grupos
    // ------------------------------------------------------------------

    public static function grupos(RelatorioFiltro $filtro)
    {
        $f = $filtro->toFiltros();
        $xlsx = new XlsxWriter();
        $xlsx->title = 'Relatório de Grupos';

        $resumo = EstatisticaService::resumoGrupos($f);
        $freq = [];
        foreach (EstatisticaService::porGrupo(array_merge($f, ['descricao' => null])) as $row) {
            $freq[(int)$row['grupoId']] = $row;
        }

        $s = $xlsx->addSheet('Grupos');
        $s->addTitle('Relatório de Grupos', self::subtitulos($filtro), 8);

        $rows = [];
        $tot = ['participantes' => 0, 'presentes' => 0, 'faltas' => 0, 'justificadas' => 0, 'total' => 0];
        foreach ($resumo as $id => $g) {
            $fq = isset($freq[$id]) ? $freq[$id] : ['presentes' => 0, 'faltas' => 0, 'justificadas' => 0, 'total' => 0, 'percentual' => 0];
            $rows[] = [
                $g['grupo'], $g['participantes'], $g['idadeMedia'], $g['idadeMin'], $g['idadeMax'],
                $fq['presentes'], $fq['faltas'], $fq['justificadas'], $fq['total'], $fq['percentual'],
            ];
            $tot['participantes'] += $g['participantes'];
            foreach (['presentes', 'faltas', 'justificadas', 'total'] as $k) {
                $tot[$k] += $fq[$k];
            }
        }
        $headerRow = $s->nextRow();
        $t = $s->addTable(
            ['Grupo', 'Participantes', 'Idade média', 'Idade mín.', 'Idade máx.', 'Presenças', 'Faltas', 'Justificadas', 'Registros', '% Presença'],
            $rows,
            ['text', 'int', 'decimal', 'int', 'int', 'int', 'int', 'int', 'int', 'percent'],
            ['Total', $tot['participantes'], '', '', '', $tot['presentes'], $tot['faltas'], $tot['justificadas'], $tot['total'],
                $tot['total'] > 0 ? $tot['presentes'] / $tot['total'] : 0]
        );
        $s->freezeRows($headerRow);
        $s->setColumnWidths([0 => 30]);

        if (!empty($rows)) {
            $chartRow = $s->nextRow() + 1;
            $end1 = self::chart($s, $chartRow, [
                'type'       => 'column',
                'dataLabels' => true,
                'title'      => 'Participantes por grupo',
                'categories' => call_user_func($t['range'], 0),
                'series'     => [['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1), 'color' => '082B49']],
            ], 'A', 4);
            self::chart($s, $chartRow, [
                'type'        => 'bar',
                'percentAxis' => true,
                'dataLabels'  => true,
                'title'       => '% de presença por grupo',
                'categories'  => call_user_func($t['range'], 0),
                'series'      => [['name' => call_user_func($t['header'], 9), 'values' => call_user_func($t['range'], 9), 'color' => '2E86DE']],
            ], 'E', 6);
            self::chart($s, $end1 + 2, [
                'type'       => 'column',
                'stacked'    => true,
                'title'      => 'Presenças e faltas por grupo',
                'categories' => call_user_func($t['range'], 0),
                'series'     => [
                    ['name' => call_user_func($t['header'], 5), 'values' => call_user_func($t['range'], 5), 'color' => EstatisticaService::$statusColors[1]],
                    ['name' => call_user_func($t['header'], 6), 'values' => call_user_func($t['range'], 6), 'color' => EstatisticaService::$statusColors[0]],
                    ['name' => call_user_func($t['header'], 7), 'values' => call_user_func($t['range'], 7), 'color' => EstatisticaService::$statusColors[2]],
                ],
            ], 'A', 10);
        }

        // Participantes de cada grupo
        $porParticipante = EstatisticaService::porParticipante(array_merge($f, ['grupoId' => null, 'descricao' => null]));
        $lista = EstatisticaService::participantes(['grupoId' => $filtro->grupoId]);
        $p = $xlsx->addSheet('Participantes por grupo');
        $rows = [];
        foreach ($lista as $row) {
            if (!isset($resumo[(int)$row['grupoId']])) {
                continue;
            }
            $fq = isset($porParticipante[$row['matricula']]) ? $porParticipante[$row['matricula']] : null;
            $rows[] = [
                $row['grupo'], $row['nome'], ['v' => $row['matricula'], 's' => 'text'], (int)$row['idade'],
                $fq ? $fq['presentes'] : 0, $fq ? $fq['faltas'] + $fq['justificadas'] : 0, $fq ? $fq['total'] : 0,
                $fq && $fq['total'] > 0 ? $fq['percentual'] : null,
            ];
        }
        $t = $p->addTable(['Grupo', 'Participante', 'Registro', 'Idade', 'Presenças', 'Faltas (total)', 'Registros', '% Presença'], $rows,
            ['text', 'text', 'text', 'int', 'int', 'int', 'int', 'percent']);
        $p->freezeRows(1);
        $p->setAutoFilter('A1:H' . max(1, $t['lastRow']));

        return $xlsx;
    }

    // ------------------------------------------------------------------
    // Participantes
    // ------------------------------------------------------------------

    public static function participantes(RelatorioFiltro $filtro)
    {
        $f = $filtro->toFiltros();
        $xlsx = new XlsxWriter();
        $xlsx->title = 'Relatório de Participantes';

        $lista = EstatisticaService::participantes($f);
        $freq = EstatisticaService::porParticipante(array_merge($f, [
            'grupoId' => null, 'nome' => null, 'grupoParticipanteId' => $filtro->grupoId,
        ]));
        $dados = self::participantesComFrequencia($lista, $freq);

        // ---------------- Participantes ----------------
        $s = $xlsx->addSheet('Participantes');
        $rows = [];
        foreach ($dados as $d) {
            $rows[] = [
                $d['nome'], ['v' => $d['matricula'], 's' => 'text'], (int)$d['idade'], $d['grupo'],
                $d['presentes'], $d['faltas'], $d['justificadas'], $d['total'],
                $d['total'] > 0 ? $d['percentual'] : null, $d['ultimaPresenca'],
            ];
        }
        $t = $s->addTable(
            ['Nome', 'Registro', 'Idade', 'Grupo', 'Presenças', 'Faltas', 'Justificadas', 'Registros', '% Presença', 'Última presença'],
            $rows,
            ['text', 'text', 'int', 'text', 'int', 'int', 'int', 'int', 'percent', 'date']
        );
        $s->freezeRows(1);
        $s->setAutoFilter('A1:J' . max(1, $t['lastRow']));

        // ---------------- Resumo ----------------
        $r = $xlsx->addSheet('Resumo');
        $r->setColumnWidths([0 => 42, 1 => 14, 2 => 14]);
        $r->addTitle('Relatório de Participantes', self::subtitulos($filtro), 6);

        $idades = array_map(function ($d) { return (int)$d['idade']; }, $dados);
        $comRegistro = array_filter($dados, function ($d) { return $d['total'] > 0; });
        $somaPerc = 0;
        foreach ($comRegistro as $d) {
            $somaPerc += $d['percentual'];
        }

        $r->addSection('Indicadores');
        self::indicadores($r, [
            ['Participantes', count($dados), 'int'],
            ['Idade média', count($idades) ? round(array_sum($idades) / count($idades), 1) : 0, 'decimal'],
            ['Participantes com registros de presença', count($comRegistro), 'int'],
            ['% de presença média (por participante)', count($comRegistro) ? $somaPerc / count($comRegistro) : 0, 'percent'],
        ]);
        $r->addEmptyRow();

        // Por grupo
        $porGrupo = [];
        foreach ($dados as $d) {
            $porGrupo[$d['grupo']] = isset($porGrupo[$d['grupo']]) ? $porGrupo[$d['grupo']] + 1 : 1;
        }
        ksort($porGrupo);
        $start = $r->nextRow();
        $r->addSection('Participantes por grupo');
        $rows = [];
        foreach ($porGrupo as $g => $qtd) {
            $rows[] = [$g, $qtd, count($dados) ? $qtd / count($dados) : 0];
        }
        $t = $r->addTable(['Grupo', 'Participantes', '% do total'], $rows, ['text', 'int', 'percent'], ['Total', count($dados), count($dados) ? 1 : 0]);
        $end = self::chart($r, $start, [
            'type'       => 'pie',
            'title'      => 'Participantes por grupo',
            'categories' => call_user_func($t['range'], 0),
            'series'     => [['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1)]],
        ], 'F');
        self::skipTo($r, $end + 2);

        // Faixa etária
        $start = $r->nextRow();
        $r->addSection('Faixa etária');
        $rows = [];
        foreach (EstatisticaService::faixasEtarias($dados) as $fx) {
            $rows[] = [$fx['faixa'], $fx['total'], count($dados) ? $fx['total'] / count($dados) : 0];
        }
        $t = $r->addTable(['Faixa etária', 'Participantes', '% do total'], $rows, ['text', 'int', 'percent']);
        $end = self::chart($r, $start, [
            'type'       => 'column',
            'dataLabels' => true,
            'title'      => 'Participantes por faixa etária',
            'categories' => call_user_func($t['range'], 0),
            'series'     => [['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1), 'color' => '8E44AD']],
        ], 'F');
        self::skipTo($r, $end + 2);

        // Faixas de frequência
        $start = $r->nextRow();
        $r->addSection('Faixas de frequência');
        $rows = [];
        foreach (self::faixasFrequencia($dados) as $label => $qtd) {
            $rows[] = [$label, $qtd, count($dados) ? $qtd / count($dados) : 0];
        }
        $t = $r->addTable(['Faixa de presença', 'Participantes', '% do total'], $rows, ['text', 'int', 'percent']);
        self::chart($r, $start, [
            'type'        => 'doughnut',
            'title'       => 'Participantes por faixa de presença',
            'categories'  => call_user_func($t['range'], 0),
            'series'      => [['name' => call_user_func($t['header'], 1), 'values' => call_user_func($t['range'], 1)]],
            'pointColors' => ['27AE60', 'F39C12', 'E74C3C', 'BDC3C7'],
        ], 'F');

        return $xlsx;
    }

    // ------------------------------------------------------------------
    // Auxiliares públicos (também usados nas telas)
    // ------------------------------------------------------------------

    /**
     * Junta cadastro de participantes com estatísticas de frequência.
     */
    public static function participantesComFrequencia(array $lista, array $freq)
    {
        $dados = [];
        foreach ($lista as $row) {
            $fq = isset($freq[$row['matricula']]) ? $freq[$row['matricula']] : null;
            $dados[] = array_merge($row, [
                'presentes'      => $fq ? $fq['presentes'] : 0,
                'faltas'         => $fq ? $fq['faltas'] : 0,
                'justificadas'   => $fq ? $fq['justificadas'] : 0,
                'total'          => $fq ? $fq['total'] : 0,
                'percentual'     => $fq ? $fq['percentual'] : 0,
                'ultimaPresenca' => $fq ? $fq['ultimaPresenca'] : null,
            ]);
        }
        return $dados;
    }

    public static function faixasFrequencia(array $dados)
    {
        $faixas = ['75% ou mais' => 0, 'De 50% a 74%' => 0, 'Abaixo de 50%' => 0, 'Sem registros' => 0];
        foreach ($dados as $d) {
            if ($d['total'] == 0) {
                $faixas['Sem registros']++;
            } elseif ($d['percentual'] >= 0.75) {
                $faixas['75% ou mais']++;
            } elseif ($d['percentual'] >= 0.5) {
                $faixas['De 50% a 74%']++;
            } else {
                $faixas['Abaixo de 50%']++;
            }
        }
        return $faixas;
    }

    public static function mesLabel($mes)
    {
        $nomes = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $parts = explode('-', (string)$mes);
        if (count($parts) !== 2) {
            return (string)$mes;
        }
        return $nomes[(int)$parts[1]] . '/' . $parts[0];
    }

    /**
     * Linhas descritivas dos filtros aplicados.
     */
    public static function descricaoFiltros(RelatorioFiltro $filtro)
    {
        $linhas = [EstatisticaService::descricaoPeriodo($filtro->toFiltros())];
        if ($filtro->grupoId) {
            $g = Grupo::findOne((int)$filtro->grupoId);
            $linhas[] = 'Grupo: ' . ($g ? $g->descricao : $filtro->grupoId);
        }
        if ($filtro->matricula) {
            $p = Participante::findOne(['matricula' => $filtro->matricula]);
            $linhas[] = 'Participante: ' . ($p ? $p->nome . ' (' . $p->matricula . ')' : $filtro->matricula);
        }
        if ($filtro->presenca !== null && $filtro->presenca !== '') {
            $linhas[] = 'Status: ' . EstatisticaService::statusLabel($filtro->presenca);
        }
        if ($filtro->nome) {
            $linhas[] = 'Nome contém: "' . $filtro->nome . '"';
        }
        if ($filtro->descricao) {
            $linhas[] = 'Descrição contém: "' . $filtro->descricao . '"';
        }
        return $linhas;
    }

    // ------------------------------------------------------------------
    // Auxiliares internos
    // ------------------------------------------------------------------

    private static function subtitulos(RelatorioFiltro $filtro)
    {
        $linhas = self::descricaoFiltros($filtro);
        $user = Yii::$app->has('user') && !Yii::$app->user->isGuest ? Yii::$app->user->identity : null;
        $linhas[] = 'Gerado em ' . date('d/m/Y H:i') . ($user && isset($user->username) ? ' por ' . $user->username : '');
        return $linhas;
    }

    private static function indicadores(XlsxSheet $s, array $itens)
    {
        foreach ($itens as $item) {
            $s->addRow([['v' => $item[0], 's' => 'label'], ['v' => $item[1], 's' => $item[2]]]);
        }
    }

    /**
     * Posiciona um gráfico a partir da linha $row (base 1), na coluna $col.
     * Retorna a última linha ocupada pelo gráfico.
     */
    private static function chart(XlsxSheet $s, $row, array $chart, $col = 'I', $width = self::CHART_WIDTH)
    {
        list($c) = XlsxWriter::cellToIndexes($col . '1');
        $endRow = $row + self::CHART_HEIGHT;
        $chart['from'] = $col . $row;
        $chart['to'] = XlsxWriter::columnLetter($c + $width) . $endRow;
        $s->addChart($chart);
        return $endRow;
    }

    private static function skipTo(XlsxSheet $s, $row)
    {
        $missing = $row - $s->nextRow();
        if ($missing > 0) {
            $s->addEmptyRow($missing);
        }
    }
}
