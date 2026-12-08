<?php

/* @var $this yii\web\View */
/* @var $model app\modules\participante\models\ParticipanteForm */
/* @var $grupos app\models\Grupo[] */

use kartik\select2\Select2;
use yii\bootstrap\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

$criando = Yii::$app->controller->action->id === 'criar';
$this->title = $criando ? 'Adicionar Participante' : 'Editar Participante';
$this->params['breadcrumbs'][] = ['label' => 'Participantes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $criando ? 'Adicionar' : 'Editar';
?>

<?php if (empty($grupos)): ?>
    <div class="alert alert-warning">
        <i class="fa fa-exclamation-triangle"></i> Nenhum grupo cadastrado. Todo participante precisa de um grupo.
        <?= Html::a('Cadastrar o primeiro grupo', ['/grupo/default/criar'], ['class' => 'alert-link']) ?>.
    </div>
<?php endif; ?>

<?php $form = ActiveForm::begin(['options' => ['data-alteracoes' => true]]); ?>

<div class="panel panel-default">
    <div class="panel-heading"><strong>Dados do participante</strong></div>
    <div class="panel-body">
        <p class="text-muted small"><span class="obrigatorio">*</span> Campos obrigatórios</p>
        <div class="row">
            <div class="col-md-6">
                <?= $form->field($model, 'nome')
                    ->textInput(['maxlength' => 255, 'autofocus' => $criando, 'placeholder' => 'Ex.: Maria da Silva Souza'])
                    ->label('Nome completo <span class="obrigatorio">*</span>') ?>
            </div>
            <div class="col-md-6">
                <?= $form->field($model, 'matricula')
                    ->textInput(['maxlength' => 50, 'placeholder' => 'Ex.: 2026017', 'autocomplete' => 'off'])
                    ->label('Número de registro <span class="obrigatorio">*</span>')
                    ->hint('Código único do participante. Também é o login dele no Portal do Participante.') ?>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3 col-sm-4">
                <?= $form->field($model, 'idade')
                    ->input('number', ['min' => 1, 'max' => 120, 'step' => 1, 'placeholder' => 'Ex.: 12'])
                    ->label('Idade <span class="obrigatorio">*</span>') ?>
            </div>
            <div class="col-md-6 col-md-offset-3 col-sm-8 col-sm-offset-0">
                <?= $form->field($model, 'grupoId')->widget(Select2::class, [
                    'data' => ArrayHelper::map($grupos, 'id', 'descricao'),
                    'options' => ['placeholder' => 'Selecione o grupo'],
                    'pluginOptions' => ['allowClear' => true],
                ])->label('Grupo <span class="obrigatorio">*</span>')
                    ->hint('Grupo em que o participante faz a chamada.') ?>
            </div>
        </div>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading painel-titulo-acao">
        <strong><i class="fa fa-id-card-o"></i> Acesso ao Portal do Participante <small class="text-muted">(opcional)</small></strong>
        <?php if ($model->temAcessoPortal): ?>
            <span class="label label-success"><i class="fa fa-check"></i> Acesso ativo</span>
        <?php else: ?>
            <span class="label label-default">Sem acesso</span>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <p class="text-muted">
            Com uma senha, o participante consulta os próprios eventos e frequências em
            <?= Html::a(Url::to(['/portal/auth/login'], true), ['/portal/auth/login'], ['target' => '_blank']) ?>,
            entrando com o número de registro.
        </p>
        <div class="row">
            <div class="col-md-6">
                <?= $form->field($model, 'senhaPortal')
                    ->passwordInput(['autocomplete' => 'new-password', 'value' => ''])
                    ->hint($model->temAcessoPortal ? 'Deixe em branco para manter a senha atual.' : 'Mínimo de 6 caracteres. Deixe em branco para não liberar o acesso.') ?>
            </div>
            <?php if ($model->temAcessoPortal): ?>
                <div class="col-md-6 campo-alinhado">
                    <?= $form->field($model, 'removerAcessoPortal')->checkbox() ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="form-rodape form-rodape--fixo">
    <?= Html::submitButton('<i class="fa fa-floppy-o"></i> Salvar', ['class' => 'btn btn-danger']) ?>
    <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-default']) ?>
    <span class="indicador-alteracoes" data-indicador-alteracoes style="display:none">
        <i class="fa fa-circle"></i> Alterações não salvas
    </span>
</div>

<?php ActiveForm::end(); ?>
