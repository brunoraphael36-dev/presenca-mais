<?php

/* @var $this yii\web\View */
/* @var $model app\modules\portal\models\LoginForm */

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Entrar';
?>

<div class="portal-login">
    <?= Html::img(Url::to('@web/uploads/presenca-plus-logo.jpeg'), [
        'alt' => 'Presença+',
        'class' => 'portal-login__logo',
    ]) ?>
    <h1>Portal do Participante</h1>
    <p class="portal-login__sub">Acompanhe seus eventos e sua frequência.</p>

    <?php $form = ActiveForm::begin(['id' => 'portal-login-form']); ?>

    <?= $form->field($model, 'matricula')->textInput([
        'autofocus' => true,
        'autocomplete' => 'username',
        'placeholder' => 'Seu número de registro',
    ]) ?>

    <?= $form->field($model, 'password')->passwordInput([
        'autocomplete' => 'current-password',
    ]) ?>

    <?= $form->field($model, 'rememberMe')->checkbox() ?>

    <?= Html::submitButton('Entrar', ['class' => 'btn btn-portal']) ?>

    <?php ActiveForm::end(); ?>

    <div class="portal-login__rodape">
        Não tem senha ou esqueceu? Fale com o responsável pelo seu grupo.<br>
        <?= Html::a('Acesso administrativo', ['/site/login']) ?>
    </div>
</div>
