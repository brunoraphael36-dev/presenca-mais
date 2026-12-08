<?php

/* @var $this yii\web\View */
/* @var $participante app\models\ParticipanteIdentity */
/* @var $filtro app\modules\portal\models\MinhaFrequencia */
/* @var $dataProvider yii\data\ActiveDataProvider */

use yii\helpers\Html;
use yii\widgets\LinkPager;

$this->title = 'Meus eventos';
$eventos = $dataProvider->getModels();
?>

<h1 class="portal-page-title">Meus eventos</h1>
<p class="portal-page-subtitle">
    Encontros do <?= Html::encode($participante->grupo ? $participante->grupo->descricao : 'seu grupo') ?>
    e atividades de outros grupos em que você participou, com a sua situação em cada um.
</p>

<?= $this->render('_filtro', ['filtro' => $filtro]) ?>

<div class="portal-card">
    <h2 class="portal-card__title">
        <?= $dataProvider->getTotalCount() ?> evento(s)
    </h2>
    <?php if (empty($eventos)): ?>
        <div class="portal-vazio"><i class="fa fa-calendar-o"></i>Nenhum evento encontrado<?= $filtro->temFiltro() ? ' para o período informado' : '' ?>.</div>
    <?php else: ?>
        <ul class="portal-eventos">
            <?php foreach ($eventos as $evento): ?>
                <?= $this->render('_evento', ['evento' => $evento]) ?>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?= LinkPager::widget(['pagination' => $dataProvider->getPagination()]) ?>
