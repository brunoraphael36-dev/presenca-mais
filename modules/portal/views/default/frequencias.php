<?php

/* @var $this yii\web\View */
/* @var $participante app\models\ParticipanteIdentity */
/* @var $filtro app\modules\portal\models\MinhaFrequencia */
/* @var $totais array */
/* @var $porMes array */
/* @var $dataProvider yii\data\ActiveDataProvider */

use app\modules\portal\helpers\PortalHelper;
use yii\helpers\Html;
use yii\widgets\LinkPager;

$this->title = 'Frequências';
/** @var app\models\Presenca[] $registros */
$registros = $dataProvider->getModels();
?>

<h1 class="portal-page-title">Minhas frequências</h1>
<p class="portal-page-subtitle">Histórico completo das suas presenças, faltas e justificativas.</p>

<?= $this->render('_filtro', ['filtro' => $filtro, 'comStatus' => true]) ?>

<div class="portal-kpis">
    <div class="portal-kpi portal-kpi--destaque">
        <div class="portal-kpi__label">Frequência no período</div>
        <div class="portal-kpi__value"><?= $totais['total'] > 0 ? PortalHelper::percentual($totais['percentual']) : '—' ?></div>
        <div class="portal-kpi__hint"><?= (int)$totais['total'] ?> registro(s)</div>
    </div>
    <div class="portal-kpi portal-kpi--presente">
        <div class="portal-kpi__label">Presenças</div>
        <div class="portal-kpi__value"><?= (int)$totais['presentes'] ?></div>
    </div>
    <div class="portal-kpi portal-kpi--falta">
        <div class="portal-kpi__label">Faltas</div>
        <div class="portal-kpi__value"><?= (int)$totais['faltas'] ?></div>
    </div>
    <div class="portal-kpi portal-kpi--justificada">
        <div class="portal-kpi__label">Faltas justificadas</div>
        <div class="portal-kpi__value"><?= (int)$totais['justificadas'] ?></div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="portal-card">
            <h2 class="portal-card__title">Registros</h2>
            <?php if (empty($registros)): ?>
                <div class="portal-vazio"><i class="fa fa-list"></i>Nenhum registro encontrado.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table portal-table">
                        <thead>
                        <tr>
                            <th>Data</th>
                            <th>Grupo</th>
                            <th>Situação</th>
                            <th>Justificativa</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($registros as $r): ?>
                            <tr>
                                <td>
                                    <?= PortalHelper::data($r->data) ?><br>
                                    <small class="text-muted"><?= PortalHelper::diaSemana($r->data) ?></small>
                                </td>
                                <td><?= Html::encode($r->grupo ? $r->grupo->descricao : '—') ?></td>
                                <td><?= PortalHelper::status($r->presenca) ?></td>
                                <td><?= $r->justificativa !== null && $r->justificativa !== '' ? Html::encode($r->justificativa) : '<span class="text-muted">—</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?= LinkPager::widget(['pagination' => $dataProvider->getPagination()]) ?>
    </div>
    <div class="col-md-4">
        <div class="portal-card">
            <h2 class="portal-card__title">Por mês</h2>
            <?= $this->render('_meses', ['porMes' => $porMes]) ?>
        </div>
    </div>
</div>
