<?php

use app\assets\ChartAsset;
use app\components\report\EstatisticaService;
use app\components\report\RelatoriosExcel;
use yii\helpers\Html;
use yii\helpers\Json;

/* @var $this yii\web\View */
/* @var $filtro app\components\report\RelatorioFiltro */
/* @var $grupos app\models\Grupo[] */
/* @var $participantes app\models\Participante[] */
/* @var $totais array */
/* @var $porStatus array */
/* @var $porGrupo array */
/* @var $porData array */
/* @var $porMes array */
/* @var $menorFrequencia array */

ChartAsset::register($this);

$this->title = 'Relatório de Presença';
$this->params['breadcrumbs'][] = ['label' => 'Presença', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Relatório';

$pct = function ($v) {
    return number_format($v * 100, 1, ',', '.') . '%';
};
$num = function ($v) {
    return number_format((int)$v, 0, ',', '.');
};
$color = function ($hex) {
    return '#' . $hex;
};

// Muitas datas: o gráfico de evolução usa agregação mensal.
$usarMes = count($porData) > 45 && count($porMes) > 1;
$evolucao = $usarMes ? $porMes : $porData;
$evolucaoLabels = array_map(function ($r) use ($usarMes) {
    return $usarMes ? RelatoriosExcel::mesLabel($r['mes']) : date('d/m/Y', strtotime($r['data']));
}, $evolucao);

$chartData = [
    'status' => [
        'labels' => array_column($porStatus, 'label'),
        'data'   => array_column($porStatus, 'total'),
        'colors' => array_map($color, array_values(EstatisticaService::$statusColors)),
    ],
    'evolucao' => [
        'labels'       => $evolucaoLabels,
        'presentes'    => array_column($evolucao, 'presentes'),
        'faltas'       => array_column($evolucao, 'faltas'),
        'justificadas' => array_column($evolucao, 'justificadas'),
        'percentual'   => array_map(function ($r) { return round($r['percentual'] * 100, 1); }, $evolucao),
    ],
    'grupos' => [
        'labels'       => array_column($porGrupo, 'grupo'),
        'presentes'    => array_column($porGrupo, 'presentes'),
        'faltas'       => array_column($porGrupo, 'faltas'),
        'justificadas' => array_column($porGrupo, 'justificadas'),
        'percentual'   => array_map(function ($r) { return round($r['percentual'] * 100, 1); }, $porGrupo),
    ],
    'menor' => [
        'labels'     => array_column($menorFrequencia, 'nome'),
        'percentual' => array_map(function ($r) { return round($r['percentual'] * 100, 1); }, $menorFrequencia),
    ],
    'cores' => [
        'presente'    => $color(EstatisticaService::$statusColors[1]),
        'falta'       => $color(EstatisticaService::$statusColors[0]),
        'justificada' => $color(EstatisticaService::$statusColors[2]),
    ],
];

$this->registerJs('
(function (d) {
    Relatorio.doughnut("chart-status", d.status.labels, d.status.data, d.status.colors);
    Relatorio.bar("chart-evolucao", d.evolucao.labels, [
        {label: "Presenças", data: d.evolucao.presentes, color: d.cores.presente},
        {label: "Faltas", data: d.evolucao.faltas, color: d.cores.falta},
        {label: "Justificadas", data: d.evolucao.justificadas, color: d.cores.justificada}
    ], {stacked: true});
    Relatorio.line("chart-percentual", d.evolucao.labels, [
        {label: "% de presença", data: d.evolucao.percentual, color: "#2E86DE", fill: true}
    ], {percent: true});
    Relatorio.bar("chart-grupos", d.grupos.labels, [
        {label: "Presenças", data: d.grupos.presentes, color: d.cores.presente},
        {label: "Faltas", data: d.grupos.faltas, color: d.cores.falta},
        {label: "Justificadas", data: d.grupos.justificadas, color: d.cores.justificada}
    ], {stacked: true});
    Relatorio.bar("chart-grupos-pct", d.grupos.labels, [
        {label: "% de presença", data: d.grupos.percentual, colors: Relatorio.colorByPercent(d.grupos.percentual)}
    ], {horizontal: true, percent: true});
    Relatorio.bar("chart-menor", d.menor.labels, [
        {label: "% de presença", data: d.menor.percentual, colors: Relatorio.colorByPercent(d.menor.percentual)}
    ], {horizontal: true, percent: true});
})(' . Json::htmlEncode($chartData) . ');
');
?>

<?= $this->render('@app/views/relatorios/_toolbar', ['filtro' => $filtro, 'voltarLabel' => 'Voltar para presenças']) ?>

<?= $this->render('@app/views/relatorios/_filtro', [
    'filtro' => $filtro,
    'campos' => ['periodo', 'grupo', 'participante', 'status'],
    'grupos' => $grupos,
    'participantes' => $participantes,
]) ?>

<?= $this->render('@app/views/relatorios/_kpi', ['itens' => [
    ['label' => 'Registros', 'value' => $num($totais['total']), 'icon' => 'fa-list-alt', 'bg' => 'bg-brand',
        'hint' => $num($totais['dias']) . ' dia(s) de chamada'],
    ['label' => 'Presenças', 'value' => $num($totais['presentes']), 'icon' => 'fa-check', 'bg' => 'bg-green'],
    ['label' => 'Faltas', 'value' => $num($totais['faltas']), 'icon' => 'fa-times', 'bg' => 'bg-red'],
    ['label' => 'Justificadas', 'value' => $num($totais['justificadas']), 'icon' => 'fa-file-text-o', 'bg' => 'bg-yellow'],
    ['label' => '% de presença', 'value' => $pct($totais['percentual']), 'icon' => 'fa-percent', 'bg' => 'bg-aqua',
        'hint' => $num($totais['participantes']) . ' participante(s)'],
]]) ?>

<div class="row">
    <div class="col-md-4">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Distribuição por status</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-status"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="box box-primary chart-box">
            <div class="box-header with-border">
                <h3 class="box-title">Evolução <?= $usarMes ? 'mensal' : 'por data' ?></h3>
            </div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-evolucao"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">% de presença <?= $usarMes ? 'por mês' : 'por data' ?></h3></div>
            <div class="box-body"><div class="chart-container chart-sm"><canvas id="chart-percentual"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Presenças e faltas por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-grupos"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">% de presença por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-grupos-pct"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="box box-danger chart-box">
            <div class="box-header with-border"><h3 class="box-title">Participantes com menor frequência</h3></div>
            <div class="box-body"><div class="chart-container chart-lg"><canvas id="chart-menor"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="box box-danger">
            <div class="box-header with-border"><h3 class="box-title">Top 10 — menor frequência</h3></div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-condensed relatorio-table">
                    <thead>
                    <tr>
                        <th>Participante</th>
                        <th class="num">Pres.</th>
                        <th class="num">Faltas</th>
                        <th class="num">Just.</th>
                        <th class="col-freq">% Presença</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($menorFrequencia)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Sem dados para o filtro selecionado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($menorFrequencia as $p): ?>
                        <?php $v = $p['percentual'] * 100; ?>
                        <tr>
                            <td>
                                <?= Html::encode($p['nome']) ?><br>
                                <small class="text-muted"><?= Html::encode($p['matricula']) ?> · <?= Html::encode($p['grupo']) ?></small>
                            </td>
                            <td class="num"><?= $num($p['presentes']) ?></td>
                            <td class="num"><?= $num($p['faltas']) ?></td>
                            <td class="num"><?= $num($p['justificadas']) ?></td>
                            <td>
                                <div class="progress progress-freq">
                                    <div class="progress-bar <?= $v >= 75 ? 'progress-bar-success' : ($v >= 50 ? 'progress-bar-warning' : 'progress-bar-danger') ?>"
                                         style="width: <?= max(8, round($v)) ?>%"><?= $pct($p['percentual']) ?></div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="box box-default">
    <div class="box-header with-border"><h3 class="box-title">Resumo por grupo</h3></div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-hover relatorio-table">
            <thead>
            <tr>
                <th>Grupo</th>
                <th class="num">Participantes</th>
                <th class="num">Presenças</th>
                <th class="num">Faltas</th>
                <th class="num">Justificadas</th>
                <th class="num">Registros</th>
                <th class="num">% Presença</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($porGrupo)): ?>
                <tr><td colspan="7" class="text-center text-muted">Sem dados para o filtro selecionado.</td></tr>
            <?php endif; ?>
            <?php foreach ($porGrupo as $g): ?>
                <tr>
                    <td><?= Html::encode($g['grupo']) ?></td>
                    <td class="num"><?= $num($g['participantes']) ?></td>
                    <td class="num"><?= $num($g['presentes']) ?></td>
                    <td class="num"><?= $num($g['faltas']) ?></td>
                    <td class="num"><?= $num($g['justificadas']) ?></td>
                    <td class="num"><?= $num($g['total']) ?></td>
                    <td class="num"><strong><?= $pct($g['percentual']) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if (!empty($porGrupo)): ?>
                <tfoot>
                <tr class="active">
                    <th>Total</th>
                    <th class="num"><?= $num($totais['participantes']) ?></th>
                    <th class="num"><?= $num($totais['presentes']) ?></th>
                    <th class="num"><?= $num($totais['faltas']) ?></th>
                    <th class="num"><?= $num($totais['justificadas']) ?></th>
                    <th class="num"><?= $num($totais['total']) ?></th>
                    <th class="num"><?= $pct($totais['percentual']) ?></th>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
