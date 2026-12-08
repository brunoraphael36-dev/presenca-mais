<?php

/* @var $this yii\web\View */
/* @var $model app\modules\portal\models\AlterarSenhaForm */

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

$this->title = 'Alterar senha';
?>

<h1 class="portal-page-title">Alterar senha</h1>
<p class="portal-page-subtitle">A nova senha deve ter pelo menos 6 caracteres.</p>

<div class="row">
    <div class="col-md-6 col-lg-5">
        <div class="portal-card">
            <?php $form = ActiveForm::begin(['id' => 'portal-senha-form']); ?>
            <?= $form->field($model, 'senhaAtual')->passwordInput(['autocomplete' => 'current-password', 'autofocus' => true]) ?>
            <?= $form->field($model, 'novaSenha')->passwordInput(['autocomplete' => 'new-password']) ?>
            <?= $form->field($model, 'confirmacao')->passwordInput(['autocomplete' => 'new-password']) ?>
            <?= Html::submitButton('<i class="fa fa-check"></i> Salvar nova senha', ['class' => 'btn btn-portal']) ?>
            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-default']) ?>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
