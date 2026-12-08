<?php

use app\components\helpers\UxHelper;
use kartik\date\DatePicker;
use kartik\form\ActiveForm;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;

/* @var $model \app\modules\frequencia\models\PresencaSearch */
/* @var $grupos app\models\Grupo[] */
/* @var $participantes app\models\Participante[] */

$datePlugin = [
    'autoclose' => true,
    'format' => 'dd/mm/yyyy',
    'todayHighlight' => true,
    'endDate' => '0d',
];

// Participante: nome com o registro entre parênteses, para diferenciar homônimos
$opcoesParticipantes = [];
foreach ($participantes as $p) {
    $opcoesParticipantes[$p->matricula] = $p->nome . ' (' . $p->matricula . ')';
}
?>

<?php $form = ActiveForm::begin([
    'action' => ['index'],
    'method' => 'get',
    'options' => ['class' => 'form-filtro'],
]) ?>
<div class="row">
    <div class="col-md-3 col-sm-6">
        <?= $form->field($model, 'data_inicio')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'dd/mm/aaaa', 'autocomplete' => 'off'],
            'pluginOptions' => $datePlugin,
        ])->label('De') ?>
    </div>
    <div class="col-md-3 col-sm-6">
        <?= $form->field($model, 'data_fim')->widget(DatePicker::class, [
            'options' => ['placeholder' => 'dd/mm/aaaa', 'autocomplete' => 'off'],
            'pluginOptions' => $datePlugin,
        ])->label('Até') ?>
    </div>
    <div class="col-md-3 col-sm-6">
        <?= $form->field($model, 'matricula')->widget(Select2::class, [
            'data' => $opcoesParticipantes,
            'options' => ['placeholder' => 'Todos os participantes'],
            'pluginOptions' => ['allowClear' => true],
        ])->label('Participante') ?>
    </div>
    <div class="col-md-3 col-sm-6">
        <?= $form->field($model, 'grupoId')->widget(Select2::class, [
            'data' => ArrayHelper::map($grupos, 'id', 'descricao'),
            'options' => ['placeholder' => 'Todos os grupos'],
            'pluginOptions' => ['allowClear' => true],
        ])->label('Grupo') ?>
    </div>
</div>
<?= UxHelper::botoesFiltro() ?>
<?php ActiveForm::end() ?>
