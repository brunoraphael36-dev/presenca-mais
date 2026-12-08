<?php

/* @var $this yii\web\View */
/* @var $cfg array */
/* @var $dias int */
/* @var $grupoId int|null */
/* @var $classe string|null */
/* @var $grupos app\models\Grupo[] */
/* @var $contagem array */
/* @var $atencao array */
/* @var $destaques array */
/* @var $lista array */

use app\components\report\ElegibilidadeService as E;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

\app\assets\ElegibilidadeAsset::register($this);

$this->title = 'Elegibilidade';
$this->params['breadcrumbs'][] = ['label' => 'Participantes', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Elegibilidade';

$pct = function ($v) {
    return number_format($v * 100, 0, ',', '.') . '%';
};
$data = function ($d) {
    return $d ? date('d/m/Y', strtotime($d)) : '—';
};
$filtros = array_filter(['dias' => $dias, 'grupoId' => $grupoId], function ($v) {
    return $v !== null;
});

/** @var \app\models\User|null $user */
$user = Yii::$app->user->identity;
$podeVerPresencas = $user && $user->hasPermission('presenca.access');
$linkHistorico = function ($item) use ($podeVerPresencas) {
    if (!$podeVerPresencas) {
        return '';
    }
    return Html::a('<i class="fa fa-history"></i> Histórico', [
        '/frequencia/default/index', 'PresencaSearch[matricula]' => $item['matricula'],
    ], ['class' => 'btn btn-default btn-xs', 'title' => 'Ver registros de presença']);
};
$barra = function ($item) use ($pct) {
    if ($item['total'] == 0) {
        return '<span class="text-muted">—</span>';
    }
    if ($item['classe'] === E::SEM_DADOS) {
        // Poucos registros: o percentual não é representativo
        return '<span class="text-muted" title="Poucos registros para avaliar">' . $pct($item['percentual'])
            . ' <small>(' . (int)$item['total'] . ' registro' . ($item['total'] > 1 ? 's' : '') . ')</small></span>';
    }
    $v = $item['percentual'] * 100;
    $cor = $item['classe'] === E::ATENCAO ? 'progress-bar-danger'
        : ($item['classe'] === E::DESTAQUE ? 'progress-bar-success' : 'progress-bar-info');
    return '<div class="progress progress-freq"><div class="progress-bar ' . $cor . '" style="width: ' . max(8, round($v)) . '%">'
        . $pct($item['percentual']) . '</div></div>';
};
?>

<div class="panel panel-default relatorio-toolbar">
    <div class="panel-body">
        <?= Html::a('<i class="fa fa-arrow-left"></i> Voltar para participantes', ['index'], ['class' => 'btn btn-default']) ?>
        <?= Html::a('<i class="fa fa-bar-chart"></i> Relatório de participantes', ['relatorio'], ['class' => 'btn btn-default']) ?>
        <?= Html::button('<i class="fa fa-print"></i> Imprimir', ['class' => 'btn btn-default', 'onclick' => 'window.print()']) ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-body">
        <?= Html::beginForm(['elegibilidade'], 'get', ['class' => 'elegibilidade-filtro']) ?>
            <div class="form-group">
                <label for="eleg-dias">Período analisado</label>
                <?= Html::dropDownList('dias', $dias, E::$periodos, ['id' => 'eleg-dias', 'class' => 'form-control']) ?>
            </div>
            <div class="form-group">
                <label for="eleg-grupo">Grupo</label>
                <?= Html::dropDownList('grupoId', $grupoId, ArrayHelper::map($grupos, 'id', 'descricao'), [
                    'id' => 'eleg-grupo', 'class' => 'form-control', 'prompt' => 'Todos os grupos',
                ]) ?>
            </div>
            <?php if ($classe !== null): ?>
                <?= Html::hiddenInput('classe', $classe) ?>
            <?php endif; ?>
            <div class="form-group">
                <button type="submit" class="btn btn-danger"><i class="fa fa-filter"></i> Aplicar</button>
            </div>
        <?= Html::endForm() ?>

        <p class="elegibilidade-regras text-muted">
            <i class="fa fa-info-circle"></i>
            <strong class="text-success">Destaque</strong>: frequência a partir de <?= $pct($cfg['destaque']) ?>.
            <strong class="text-danger">Atenção</strong>: frequência abaixo de <?= $pct($cfg['atencao']) ?>
            ou <?= (int)$cfg['faltasSeguidas'] ?> faltas seguidas sem justificativa.
            <strong>Dados insuficientes</strong>: menos de <?= (int)$cfg['minimoRegistros'] ?> registros no período.
            Faltas justificadas não contam como faltas seguidas.
        </p>
    </div>
</div>

<div class="kpi-grid">
    <?php foreach ([E::DESTAQUE, E::REGULAR, E::ATENCAO, E::SEM_DADOS] as $c): ?>
        <?php
        $info = E::$classes[$c];
        $ativo = $classe === $c;
        $url = array_merge(['elegibilidade'], $filtros, $ativo ? [] : ['classe' => $c]);
        ?>
        <a href="<?= Url::to($url) ?>#lista"
           class="info-box kpi-box elegibilidade-kpi<?= $ativo ? ' is-active' : '' ?>"
           title="<?= $ativo ? 'Mostrar todos' : 'Filtrar a lista por ' . Html::encode($info['label']) ?>">
            <span class="info-box-icon" style="background: <?= $info['color'] ?>; color: #fff"><i class="fa <?= $info['icon'] ?>"></i></span>
            <div class="info-box-content">
                <span class="info-box-text"><?= Html::encode($info['label']) ?></span>
                <span class="info-box-number"><?= (int)$contagem[$c] ?></span>
                <span class="kpi-hint"><?= $ativo ? 'filtro ativo · clique para limpar' : 'participante(s)' ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-exclamation-triangle text-danger"></i> Pontos de atenção</h3>
                <span class="label label-danger pull-right"><?= count($atencao) ?></span>
            </div>
            <div class="box-body no-padding">
                <?php if (empty($atencao)): ?>
                    <p class="elegibilidade-vazio"><i class="fa fa-smile-o"></i> Nenhum participante precisa de atenção neste período.</p>
                <?php else: ?>
                    <ul class="elegibilidade-lista">
                        <?php foreach ($atencao as $i): ?>
                            <li>
                                <div class="elegibilidade-lista__topo">
                                    <div>
                                        <strong><?= Html::encode($i['nome']) ?></strong>
                                        <small class="text-muted"><?= Html::encode($i['matricula']) ?> · <?= Html::encode($i['grupo'] ?: '—') ?></small>
                                    </div>
                                    <span class="elegibilidade-pct text-danger"><?= $pct($i['percentual']) ?></span>
                                </div>
                                <ul class="elegibilidade-motivos">
                                    <?php foreach ($i['motivos'] as $m): ?>
                                        <li><?= Html::encode($m) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="elegibilidade-lista__rodape">
                                    <span>
                                        <?= (int)$i['presentes'] ?> presença(s) · <?= (int)$i['faltas'] ?> falta(s) · <?= (int)$i['justificadas'] ?> justificada(s)
                                        · última presença: <strong><?= $data($i['ultimaPresenca']) ?></strong>
                                    </span>
                                    <?= $linkHistorico($i) ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="box box-success">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-star text-success"></i> Destaques</h3>
                <span class="label label-success pull-right"><?= count($destaques) ?></span>
            </div>
            <div class="box-body no-padding">
                <?php if (empty($destaques)): ?>
                    <p class="elegibilidade-vazio">Nenhum participante atingiu <?= $pct($cfg['destaque']) ?> de frequência neste período.</p>
                <?php else: ?>
                    <ul class="elegibilidade-lista">
                        <?php foreach ($destaques as $i): ?>
                            <li>
                                <div class="elegibilidade-lista__topo">
                                    <div>
                                        <strong><?= Html::encode($i['nome']) ?></strong>
                                        <small class="text-muted"><?= Html::encode($i['matricula']) ?> · <?= Html::encode($i['grupo'] ?: '—') ?></small>
                                    </div>
                                    <span class="elegibilidade-pct text-success"><?= $pct($i['percentual']) ?></span>
                                </div>
                                <ul class="elegibilidade-motivos elegibilidade-motivos--ok">
                                    <?php foreach ($i['motivos'] as $m): ?>
                                        <li><?= Html::encode($m) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="elegibilidade-lista__rodape">
                                    <span>
                                        <?= (int)$i['presentes'] ?> de <?= (int)$i['total'] ?> encontros
                                        · última presença: <strong><?= $data($i['ultimaPresenca']) ?></strong>
                                    </span>
                                    <?= $linkHistorico($i) ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="box box-default" id="lista">
    <div class="box-header with-border">
        <h3 class="box-title">
            Todos os participantes
            <?php if ($classe !== null): ?>
                · <?= E::selo($classe) ?>
                <?= Html::a('limpar filtro', array_merge(['elegibilidade'], $filtros, ['#' => 'lista']), ['class' => 'small']) ?>
            <?php endif; ?>
        </h3>
        <span class="label label-default pull-right"><?= count($lista) ?></span>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover relatorio-table elegibilidade-tabela">
            <thead>
            <tr>
                <th>Participante</th>
                <th>Situação</th>
                <th class="num col-registros">Registros</th>
                <th class="num">Pres.</th>
                <th class="num">Faltas</th>
                <th class="num">Just.</th>
                <th class="num" title="Faltas seguidas sem justificativa, a partir do registro mais recente">Faltas seguidas</th>
                <th>Última presença</th>
                <th class="col-freq">% Presença</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($lista)): ?>
                <tr><td colspan="9" class="text-center text-muted">Nenhum participante encontrado.</td></tr>
            <?php endif; ?>
            <?php foreach ($lista as $i): ?>
                <tr class="elegibilidade-linha--<?= $i['classe'] ?>">
                    <td>
                        <?= Html::encode($i['nome']) ?><br>
                        <small class="text-muted"><?= Html::encode($i['matricula']) ?> · <?= Html::encode($i['grupo'] ?: '—') ?></small>
                    </td>
                    <td><?= E::selo($i['classe'], implode("\n", $i['motivos'])) ?></td>
                    <td class="num col-registros"><?= (int)$i['total'] ?></td>
                    <td class="num"><?= (int)$i['presentes'] ?></td>
                    <td class="num"><?= (int)$i['faltas'] ?></td>
                    <td class="num"><?= (int)$i['justificadas'] ?></td>
                    <td class="num<?= $i['faltasSeguidas'] >= $cfg['faltasSeguidas'] ? ' text-danger' : '' ?>">
                        <?= $i['faltasSeguidas'] >= $cfg['faltasSeguidas'] ? '<strong>' . (int)$i['faltasSeguidas'] . '</strong>' : (int)$i['faltasSeguidas'] ?>
                    </td>
                    <td><?= $data($i['ultimaPresenca']) ?></td>
                    <td><?= $barra($i) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
