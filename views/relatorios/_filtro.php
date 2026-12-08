<?php

use app\components\report\EstatisticaService;
use kartik\date\DatePicker;
use kartik\form\ActiveForm;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $filtro app\components\report\RelatorioFiltro */
/* @var $campos string[] periodo | grupo | participante | status | nome | descricao */
/* @var $grupos app\models\Grupo[] */
/* @var $participantes app\models\Participante[]|null */

$participantes = isset($participantes) ? $participantes : [];
$grupos = isset($grupos) ? $grupos : [];
$datePlugin = [
    'autoclose' => true,
    'format' => 'dd/mm/yyyy',
    'todayHighlight' => true,
];
?>

<div class="panel panel-default">
    <div class="panel-heading"><strong><i class="fa fa-filter"></i> Filtro do relatório</strong></div>
    <div class="panel-body">
        <?php $form = ActiveForm::begin(['action' => ['relatorio'], 'method' => 'get']) ?>
        <div class="row">
            <?php if (in_array('periodo', $campos, true)): ?>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'data_inicio')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'Data inicial', 'autocomplete' => 'off'],
                        'pluginOptions' => $datePlugin,
                    ]) ?>
                </div>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'data_fim')->widget(DatePicker::class, [
                        'options' => ['placeholder' => 'Data final', 'autocomplete' => 'off'],
                        'pluginOptions' => $datePlugin,
                    ]) ?>
                </div>
            <?php endif; ?>

            <?php if (in_array('grupo', $campos, true)): ?>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'grupoId')->widget(Select2::class, [
                        'data' => ArrayHelper::map($grupos, 'id', 'descricao'),
                        'options' => ['placeholder' => 'Todos os grupos'],
                        'pluginOptions' => ['allowClear' => true],
                    ]) ?>
                </div>
            <?php endif; ?>

            <?php if (in_array('participante', $campos, true)): ?>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'matricula')->widget(Select2::class, [
                        'data' => ArrayHelper::map($participantes, 'matricula', 'nome'),
                        'options' => ['placeholder' => 'Todos os participantes'],
                        'pluginOptions' => ['allowClear' => true],
                    ]) ?>
                </div>
            <?php endif; ?>

            <?php if (in_array('status', $campos, true)): ?>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'presenca')->dropDownList(EstatisticaService::$statusLabels, ['prompt' => 'Todos']) ?>
                </div>
            <?php endif; ?>

            <?php if (in_array('nome', $campos, true)): ?>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'nome')->textInput(['placeholder' => 'Nome do participante']) ?>
                </div>
            <?php endif; ?>

            <?php if (in_array('descricao', $campos, true)): ?>
                <div class="col-md-3">
                    <?= $form->field($filtro, 'descricao')->textInput(['placeholder' => 'Descrição do grupo']) ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="form-group" style="margin-bottom: 0">
            <?= Html::submitButton('<i class="fa fa-search-plus"></i> Aplicar filtro', ['class' => 'btn btn-danger']) ?>
            <?php if ($filtro->hasFiltros()): ?>
                <?= Html::a('<i class="fa fa-refresh"></i> Limpar filtro', ['relatorio'], ['class' => 'btn btn-default']) ?>
            <?php endif; ?>
        </div>
        <?php ActiveForm::end() ?>
    </div>
</div>
