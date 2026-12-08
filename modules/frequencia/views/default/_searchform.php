<?php

use kartik\date\DatePicker;
use kartik\form\ActiveForm;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/* @var $model app\modules\participante\models\ParticipanteSearch */
/* @var $grupos app\models\Grupo[] */
/* @var $dataBr string */
/* @var $erros array grupo|data => mensagem */
?>

<?php $form = ActiveForm::begin([
    'action' => ['criar'],
    'method' => 'get',
    'options' => ['class' => 'form-filtro', 'data-auto-submit' => true, 'id' => 'form-chamada-filtro'],
]) ?>
<div class="row">
    <div class="col-md-5 col-sm-6">
        <div class="form-group<?= isset($erros['grupo']) ? ' has-error' : '' ?>">
            <label class="control-label" for="participante-grupoid">Grupo <span class="obrigatorio" title="Obrigatório">*</span></label>
            <?= Select2::widget([
                'model' => $model,
                'attribute' => 'grupoId',
                'data' => ArrayHelper::map($grupos, 'id', 'descricao'),
                'options' => [
                    'id' => 'participante-grupoid',
                    'placeholder' => 'Selecione o grupo',
                ],
                'pluginOptions' => ['allowClear' => true],
            ]) ?>
            <?php if (isset($erros['grupo'])): ?>
                <p class="help-block"><i class="fa fa-exclamation-circle"></i> <?= Html::encode($erros['grupo']) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="form-group<?= isset($erros['data']) ? ' has-error' : '' ?>">
            <label class="control-label" for="data_frequencia">Data do encontro <span class="obrigatorio" title="Obrigatório">*</span></label>
            <?= DatePicker::widget([
                'name' => 'data_frequencia',
                'value' => $dataBr,
                'options' => [
                    'id' => 'data_frequencia',
                    'placeholder' => 'dd/mm/aaaa',
                    'autocomplete' => 'off',
                ],
                'pluginOptions' => [
                    'format' => 'dd/mm/yyyy',
                    'autoclose' => true,
                    'todayHighlight' => true,
                    'endDate' => '0d',
                ],
            ]) ?>
            <?php if (isset($erros['data'])): ?>
                <p class="help-block"><i class="fa fa-exclamation-circle"></i> <?= Html::encode($erros['data']) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-3 col-sm-12">
        <div class="form-group filtro-acoes filtro-acoes--inline">
            <label class="control-label hidden-xs hidden-sm">&nbsp;</label>
            <div>
                <?= Html::submitButton('<i class="fa fa-list-alt"></i> Carregar chamada', ['class' => 'btn btn-danger']) ?>
                <span class="filtro-carregando" data-auto-submit-status style="display:none">
                    <i class="fa fa-refresh fa-spin"></i> Atualizando…
                </span>
            </div>
        </div>
    </div>
</div>
<p class="text-muted small filtro-nota">
    <i class="fa fa-info-circle"></i> A lista é atualizada automaticamente ao escolher o grupo e a data.
    Campos com <span class="obrigatorio">*</span> são obrigatórios.
</p>
<?php ActiveForm::end() ?>
