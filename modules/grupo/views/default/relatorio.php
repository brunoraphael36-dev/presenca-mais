<?php

use app\assets\ChartAsset;
use app\components\report\EstatisticaService;
use yii\helpers\Html;
use yii\helpers\Json;

/* @var $this yii\web\View */
/* @var $filtro app\components\report\RelatorioFiltro */
/* @var $grupos app\models\Grupo[] */
/* @var $linhas array */
/* @var $totais array */
/* @var $totalParticipantes int */

ChartAsset::register($this);

$this->title = 'Relatório de Grupos';
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Relatório';

$pct = function ($v) {
    return number_format($v * 100, 1, ',', '.') . '%';
};
$num = function ($v) {
    return number_format((int)$v, 0, ',', '.');
};

$qtdGrupos = count($linhas);

$chartData = [
    'labels'        => array_column($linhas, 'grupo'),
    'participantes' => array_column($linhas, 'participantes'),
    'idadeMedia'    => array_map(function ($r) { return $r['idadeMedia'] !== null ? (float)$r['idadeMedia'] : 0; }, $linhas),
    'presentes'     => array_column($linhas, 'presentes'),
    'faltas'        => array_column($linhas, 'faltas'),
    'justificadas'  => array_column($linhas, 'justificadas'),
    'percentual'    => array_map(function ($r) { return round($r['percentual'] * 100, 1); }, $linhas),
    'cores'         => [
        'presente'    => '#' . EstatisticaService::$statusColors[1],
        'falta'       => '#' . EstatisticaService::$statusColors[0],
        'justificada' => '#' . EstatisticaService::$statusColors[2],
    ],
];

$this->registerJs('
(function (d) {
    Relatorio.bar("chart-participantes", d.labels, [
        {label: "Participantes", data: d.participantes, color: "#082b49"}
    ]);
    Relatorio.doughnut("chart-distribuicao", d.labels, d.participantes);
    Relatorio.bar("chart-percentual", d.labels, [
        {label: "% de presença", data: d.percentual, colors: Relatorio.colorByPercent(d.percentual)}
    ], {horizontal: true, percent: true});
    Relatorio.bar("chart-status", d.labels, [
        {label: "Presenças", data: d.presentes, color: d.cores.presente},
        {label: "Faltas", data: d.faltas, color: d.cores.falta},
        {label: "Justificadas", data: d.justificadas, color: d.cores.justificada}
    ], {stacked: true});
    Relatorio.bar("chart-idade", d.labels, [
        {label: "Idade média", data: d.idadeMedia, color: "#8E44AD"}
    ]);
})(' . Json::htmlEncode($chartData) . ');
');
?>

<?= $this->render('@app/views/relatorios/_toolbar', ['filtro' => $filtro, 'voltarLabel' => 'Voltar para grupos']) ?>

<?= $this->render('@app/views/relatorios/_filtro', [
    'filtro' => $filtro,
    'campos' => ['periodo', 'grupo', 'descricao'],
    'grupos' => $grupos,
]) ?>

<?= $this->render('@app/views/relatorios/_kpi', ['itens' => [
    ['label' => 'Grupos', 'value' => $num($qtdGrupos), 'icon' => 'fa-users', 'bg' => 'bg-brand'],
    ['label' => 'Participantes', 'value' => $num($totalParticipantes), 'icon' => 'fa-user', 'bg' => 'bg-purple',
        'hint' => $qtdGrupos ? 'Média de ' . number_format($totalParticipantes / $qtdGrupos, 1, ',', '.') . ' por grupo' : null],
    ['label' => 'Registros de presença', 'value' => $num($totais['total']), 'icon' => 'fa-list-alt', 'bg' => 'bg-aqua',
        'hint' => 'Período filtrado'],
    ['label' => '% de presença geral', 'value' => $pct($totais['percentual']), 'icon' => 'fa-percent', 'bg' => 'bg-green'],
]]) ?>

<div class="row">
    <div class="col-md-8">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Participantes por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-participantes"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Distribuição dos participantes</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-distribuicao"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">% de presença por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-percentual"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Presenças e faltas por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-status"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Idade média por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-idade"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="box box-default">
            <div class="box-header with-border"><h3 class="box-title">Resumo dos grupos</h3></div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-bordered table-hover relatorio-table">
                    <thead>
                    <tr>
                        <th>Grupo</th>
                        <th class="num">Partic.</th>
                        <th class="num">Idade média</th>
                        <th class="num">Faixa</th>
                        <th class="num">Pres.</th>
                        <th class="num">Faltas</th>
                        <th class="num">Just.</th>
                        <th class="num">% Presença</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($linhas)): ?>
                        <tr><td colspan="8" class="text-center text-muted">Nenhum grupo encontrado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($linhas as $g): ?>
                        <tr>
                            <td><?= Html::encode($g['grupo']) ?></td>
                            <td class="num"><?= $num($g['participantes']) ?></td>
                            <td class="num"><?= $g['idadeMedia'] !== null ? number_format($g['idadeMedia'], 1, ',', '.') : '-' ?></td>
                            <td class="num"><?= $g['idadeMin'] !== null ? $g['idadeMin'] . '–' . $g['idadeMax'] : '-' ?></td>
                            <td class="num"><?= $num($g['presentes']) ?></td>
                            <td class="num"><?= $num($g['faltas']) ?></td>
                            <td class="num"><?= $num($g['justificadas']) ?></td>
                            <td class="num"><strong><?= $g['total'] > 0 ? $pct($g['percentual']) : '-' ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
