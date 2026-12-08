<?php

/* @var $this yii\web\View */
/* @var $model app\modules\grupo\models\GrupoForm */
/* @var $participantes app\models\Participante[] */

use app\components\helpers\UxHelper;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

$criando = Yii::$app->controller->action->id === 'criar';
$this->title = $criando ? 'Adicionar Grupo' : 'Editar Grupo';
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $criando ? 'Adicionar' : 'Editar';
?>

<div class="row">
    <div class="<?= $criando ? 'col-lg-8' : 'col-lg-6' ?>">
        <div class="panel panel-default">
            <div class="panel-heading"><strong><?= $criando ? 'Dados do novo grupo' : 'Dados do grupo' ?></strong></div>
            <div class="panel-body">
                <?php $form = ActiveForm::begin(['options' => ['data-alteracoes' => true]]); ?>

                <?= $form->field($model, 'descricao')
                    ->textInput(['maxlength' => 255, 'autofocus' => $criando, 'placeholder' => 'Ex.: Grupo Aventura'])
                    ->hint('Nome pelo qual o grupo é conhecido. Não pode repetir o nome de outro grupo.') ?>

                <div class="form-rodape">
                    <?= Html::submitButton('<i class="fa fa-floppy-o"></i> Salvar', ['class' => 'btn btn-danger']) ?>
                    <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-default']) ?>
                    <span class="indicador-alteracoes" data-indicador-alteracoes style="display:none">
                        <i class="fa fa-circle"></i> Alterações não salvas
                    </span>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>

    <?php if (!$criando): ?>
        <div class="col-lg-6">
            <div class="panel panel-default">
                <div class="panel-heading painel-titulo-acao">
                    <strong><i class="fa fa-users"></i> Participantes deste grupo (<?= count($participantes) ?>)</strong>
                    <?= Html::a('<i class="fa fa-user-plus"></i> Adicionar participante',
                        ['/participante/default/criar', 'grupoId' => $model->id], ['class' => 'btn btn-default btn-xs']) ?>
                </div>
                <?php if (empty($participantes)): ?>
                    <div class="panel-body">
                        <p class="text-muted" style="margin:0">Nenhum participante neste grupo ainda.</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group lista-vinculos">
                        <?php foreach ($participantes as $p): ?>
                            <li class="list-group-item">
                                <?= Html::a(UxHelper::nomeComCodigo($p->nome, $p->matricula), ['/participante/default/editar', 'id' => $p->id]) ?>
                                <span class="text-muted small"><?= (int)$p->idade ?> anos</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
