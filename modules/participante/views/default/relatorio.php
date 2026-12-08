<?php

use app\assets\ChartAsset;
use yii\helpers\Html;
use yii\helpers\Json;

/* @var $this yii\web\View */
/* @var $filtro app\components\report\RelatorioFiltro */
/* @var $grupos app\models\Grupo[] */
/* @var $dados array */
/* @var $porGrupo array */
/* @var $faixasEtarias array */
/* @var $faixasFrequencia array */
/* @var $idadeMedia float */
/* @var $comRegistro int */
/* @var $mediaPercentual float */

ChartAsset::register($this);

$this->title = 'Relatório de Participantes';
$this->params['breadcrumbs'][] = ['label' => 'Participantes', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Relatório';

$pct = function ($v) {
    return number_format($v * 100, 1, ',', '.') . '%';
};
$num = function ($v) {
    return number_format((int)$v, 0, ',', '.');
};

$comFrequencia = array_values(array_filter($dados, function ($d) {
    return $d['total'] > 0;
}));
usort($comFrequencia, function ($a, $b) {
    if ($a['percentual'] == $b['percentual']) {
        return strcmp($a['nome'], $b['nome']);
    }
    return $a['percentual'] > $b['percentual'] ? -1 : 1;
});
$melhores = array_slice($comFrequencia, 0, 10);

$chartData = [
    'grupos' => ['labels' => array_keys($porGrupo), 'data' => array_values($porGrupo)],
    'faixas' => ['labels' => array_column($faixasEtarias, 'faixa'), 'data' => array_column($faixasEtarias, 'total')],
    'freq'   => ['labels' => array_keys($faixasFrequencia), 'data' => array_values($faixasFrequencia)],
    'top'    => [
        'labels' => array_column($melhores, 'nome'),
        'data'   => array_map(function ($r) { return round($r['percentual'] * 100, 1); }, $melhores),
    ],
];

$this->registerJs('
(function (d) {
    Relatorio.doughnut("chart-grupos", d.grupos.labels, d.grupos.data, null, {pie: true});
    Relatorio.bar("chart-faixas", d.faixas.labels, [{label: "Participantes", data: d.faixas.data, color: "#8E44AD"}]);
    Relatorio.doughnut("chart-frequencia", d.freq.labels, d.freq.data, ["#27AE60", "#F39C12", "#E74C3C", "#BDC3C7"]);
    Relatorio.bar("chart-top", d.top.labels, [
        {label: "% de presença", data: d.top.data, colors: Relatorio.colorByPercent(d.top.data)}
    ], {horizontal: true, percent: true});
})(' . Json::htmlEncode($chartData) . ');
');
?>

<?= $this->render('@app/views/relatorios/_toolbar', ['filtro' => $filtro, 'voltarLabel' => 'Voltar para participantes']) ?>

<?= $this->render('@app/views/relatorios/_filtro', [
    'filtro' => $filtro,
    'campos' => ['periodo', 'grupo', 'nome'],
    'grupos' => $grupos,
]) ?>

<?= $this->render('@app/views/relatorios/_kpi', ['itens' => [
    ['label' => 'Participantes', 'value' => $num(count($dados)), 'icon' => 'fa-user', 'bg' => 'bg-brand'],
    ['label' => 'Idade média', 'value' => number_format($idadeMedia, 1, ',', '.') . ' anos', 'icon' => 'fa-birthday-cake', 'bg' => 'bg-purple'],
    ['label' => 'Com registro de presença', 'value' => $num($comRegistro), 'icon' => 'fa-check-square-o', 'bg' => 'bg-aqua',
        'hint' => 'no período filtrado'],
    ['label' => '% de presença média', 'value' => $pct($mediaPercentual), 'icon' => 'fa-percent', 'bg' => 'bg-green'],
]]) ?>

<div class="row">
    <div class="col-md-4">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Participantes por grupo</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-grupos"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Faixa etária</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-faixas"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="box box-primary chart-box">
            <div class="box-header with-border"><h3 class="box-title">Faixas de frequência</h3></div>
            <div class="box-body"><div class="chart-container"><canvas id="chart-frequencia"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="box box-success chart-box">
            <div class="box-header with-border"><h3 class="box-title">Maior frequência (top 10)</h3></div>
            <div class="box-body"><div class="chart-container chart-lg"><canvas id="chart-top"></canvas></div></div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Participantes</h3>
                <div class="box-tools"><span class="label label-default"><?= $num(count($dados)) ?></span></div>
            </div>
            <div class="box-body table-responsive no-padding" style="max-height: 420px; overflow-y: auto">
                <table class="table table-hover table-condensed relatorio-table">
                    <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Grupo</th>
                        <th class="num">Idade</th>
                        <th class="num">Pres.</th>
                        <th class="num">Faltas</th>
                        <th style="width: 28%">% Presença</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($dados)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Nenhum participante encontrado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($dados as $p): ?>
                        <?php $v = $p['percentual'] * 100; ?>
                        <tr>
                            <td><?= Html::encode($p['nome']) ?><br><small class="text-muted"><?= Html::encode($p['matricula']) ?></small></td>
                            <td><?= Html::encode($p['grupo']) ?></td>
                            <td class="num"><?= (int)$p['idade'] ?></td>
                            <td class="num"><?= $num($p['presentes']) ?></td>
                            <td class="num"><?= $num($p['faltas'] + $p['justificadas']) ?></td>
                            <td>
                                <?php if ($p['total'] > 0): ?>
                                    <div class="progress progress-freq">
                                        <div class="progress-bar <?= $v >= 75 ? 'progress-bar-success' : ($v >= 50 ? 'progress-bar-warning' : 'progress-bar-danger') ?>"
                                             style="width: <?= max(8, round($v)) ?>%"><?= $pct($p['percentual']) ?></div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">sem registros</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
