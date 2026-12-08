<?php

use app\components\helpers\UxHelper;
use kartik\form\ActiveForm;

/* @var $model \app\modules\grupo\models\GrupoSearch */
?>

<?php $form = ActiveForm::begin([
    'action' => ['index'],
    'method' => 'get',
    'options' => ['class' => 'form-filtro'],
]) ?>
<div class="row">
    <div class="col-md-6">
        <?= $form->field($model, 'descricao')->textInput(['placeholder' => 'Ex.: Aventura'])->label('Nome do grupo') ?>
    </div>
</div>
<?= UxHelper::botoesFiltro() ?>
<?php ActiveForm::end() ?>
