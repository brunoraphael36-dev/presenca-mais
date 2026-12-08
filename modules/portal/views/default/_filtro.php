<?php

/* @var $filtro app\modules\portal\models\MinhaFrequencia */
/* @var $comStatus bool */

use yii\helpers\Html;

$comStatus = isset($comStatus) ? $comStatus : false;
$acao = Yii::$app->controller->action->id;
?>
<div class="portal-card">
    <?= Html::beginForm([$acao], 'get', ['class' => 'portal-filtro']) ?>
        <div class="form-group">
            <label for="filtro-inicio">De</label>
            <input type="date" id="filtro-inicio" name="inicio" class="form-control" value="<?= Html::encode($filtro->inicio) ?>">
        </div>
        <div class="form-group">
            <label for="filtro-fim">Até</label>
            <input type="date" id="filtro-fim" name="fim" class="form-control" value="<?= Html::encode($filtro->fim) ?>">
        </div>
        <?php if ($comStatus): ?>
            <div class="form-group">
                <label for="filtro-status">Situação</label>
                <?= Html::dropDownList('status', $filtro->status, [
                    1 => 'Presente',
                    0 => 'Faltou',
                    2 => 'Falta justificada',
                ], ['id' => 'filtro-status', 'class' => 'form-control', 'prompt' => 'Todas']) ?>
            </div>
        <?php endif; ?>
        <div class="form-group">
            <button type="submit" class="btn btn-portal"><i class="fa fa-filter"></i> Filtrar</button>
            <?php if ($filtro->temFiltro()): ?>
                <?= Html::a('Limpar', [$acao], ['class' => 'btn btn-default']) ?>
            <?php endif; ?>
        </div>
    <?= Html::endForm() ?>
</div>
