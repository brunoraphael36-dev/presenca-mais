<?php

/* @var $this yii\web\View */
/* @var $model app\models\LoginForm */

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Entrar';
$this->params['area'] = 'Área Administrativa';
$this->params['bodyClass'] = 'portal--admin';
?>

<div class="portal-login portal-login--admin">
    <span class="portal-login__selo"><i class="fa fa-shield"></i> Área administrativa</span>

    <?= Html::img(Url::to('@web/uploads/presenca-plus-logo.jpeg'), [
        'alt' => 'Presença+',
        'class' => 'portal-login__logo',
    ]) ?>
    <h1>Acesso do Administrador</h1>
    <p class="portal-login__sub">Gerencie presenças, grupos, participantes e relatórios.</p>

    <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

    <?= $form->field($model, 'username')->textInput([
        'autofocus' => true,
        'autocomplete' => 'username',
        'placeholder' => 'Seu usuário ou e-mail',
    ])->label('Usuário ou e-mail') ?>

    <?= $form->field($model, 'password')->passwordInput([
        'autocomplete' => 'current-password',
    ])->label('Senha') ?>

    <?= $form->field($model, 'rememberMe')->checkbox()->label('Manter conectado') ?>

    <?= Html::submitButton('<i class="fa fa-sign-in"></i> Entrar', ['class' => 'btn btn-portal btn-admin']) ?>

    <?php ActiveForm::end(); ?>

    <div class="portal-login__rodape">
        <i class="fa fa-lock"></i> Acesso restrito a administradores autorizados.<br>
        É participante? <?= Html::a('Acesse o Portal do Participante', ['/portal/auth/login']) ?>
    </div>
</div>
