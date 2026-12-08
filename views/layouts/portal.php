<?php

use app\assets\PortalAsset;
use app\widgets\Alert;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */

PortalAsset::register($this);

/** @var \app\models\ParticipanteIdentity|null $participante */
$participante = Yii::$app->participante->identity;
$rota = Yii::$app->controller->getRoute();

$menu = [
    ['label' => 'Início', 'icon' => 'fa-home', 'route' => 'portal/default/index'],
    ['label' => 'Meus eventos', 'icon' => 'fa-calendar', 'route' => 'portal/default/eventos'],
    ['label' => 'Frequências', 'icon' => 'fa-check-square-o', 'route' => 'portal/default/frequencias'],
];
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> | Portal do Participante | Presença+</title>
    <?php $this->head() ?>
</head>
<body class="portal">
<?php $this->beginBody() ?>

<header class="portal-header">
    <div class="container portal-header__inner">
        <a class="portal-brand" href="<?= Url::to(['/portal/default/index']) ?>">
            <?= Html::img(Url::to('@web/uploads/presenca-plus-logo.png'), ['alt' => 'Presença+']) ?>
            <span class="portal-brand__tag">Portal do Participante</span>
        </a>

        <?php if ($participante): ?>
            <div class="portal-user">
                <span class="portal-user__name">
                    <i class="fa fa-user-circle"></i> <?= Html::encode($participante->nome) ?>
                </span>
                <?= Html::a('<i class="fa fa-key"></i><span class="hidden-xs"> Senha</span>', ['/portal/default/senha'], [
                    'class' => 'portal-user__link',
                    'title' => 'Alterar senha',
                ]) ?>
                <?= Html::beginForm(['/portal/auth/logout'], 'post', ['class' => 'portal-user__logout']) ?>
                <?= Html::submitButton('<i class="fa fa-sign-out"></i><span class="hidden-xs"> Sair</span>', [
                    'class' => 'portal-user__link',
                    'title' => 'Sair',
                ]) ?>
                <?= Html::endForm() ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($participante): ?>
        <nav class="portal-nav">
            <div class="container">
                <?php foreach ($menu as $item): ?>
                    <a href="<?= Url::to(['/' . $item['route']]) ?>"
                       class="portal-nav__item<?= $rota === $item['route'] ? ' is-active' : '' ?>">
                        <i class="fa <?= $item['icon'] ?>"></i> <?= $item['label'] ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>
</header>

<main class="portal-main">
    <div class="container">
        <?= Alert::widget() ?>
        <?= $content ?>
    </div>
</main>

<footer class="portal-footer">
    <div class="container">Presença+ &middot; <?= date('Y') ?></div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
