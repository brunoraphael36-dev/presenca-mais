<?php

use app\components\helpers\UxHelper;
use kartik\form\ActiveForm;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;

/* @var $model \app\modules\participante\models\ParticipanteSearch */
/* @var $grupos app\models\Grupo[] */
?>

<?php $form = ActiveForm::begin([
    'action' => ['index'],
    'method' => 'get',
    'options' => ['class' => 'form-filtro'],
]) ?>
<div class="row">
    <div class="col-md-6">
        <?= $form->field($model, 'nome')->textInput(['placeholder' => 'Ex.: Lucas ou 2026001'])->label('Nome ou registro') ?>
    </div>
    <div class="col-md-6">
        <?= $form->field($model, 'grupoId')->widget(Select2::class, [
            'data' => ArrayHelper::map($grupos, 'id', 'descricao'),
            'options' => ['placeholder' => 'Todos os grupos'],
            'pluginOptions' => ['allowClear' => true],
        ])->label('Grupo') ?>
    </div>
</div>
<?= UxHelper::botoesFiltro() ?>
<?php ActiveForm::end() ?>
