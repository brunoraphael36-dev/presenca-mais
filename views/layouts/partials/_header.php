<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */
?>

<header class="main-header">

    <?= Html::a(
        '<span class="logo-mini">P+</span><span class="logo-lg">'
            . Html::img(Url::to('@web/uploads/presenca-plus-logo.png'), [
                'alt' => 'Presença+',
                'class' => 'brand-logo',
            ])
            . '</span>',
        Yii::$app->homeUrl,
        ['class' => 'logo']
    ) ?>

    <nav class="navbar navbar-static-top" role="navigation">

        <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
            <span class="sr-only">Toggle navigation</span>
        </a>

        <div class="navbar-custom-menu">

            <ul class="nav navbar-nav">
                <li data-mostrar-dicas style="display:none">
                    <a href="#" title="Mostrar novamente as dicas ocultadas">
                        <i class="fa fa-lightbulb-o"></i> <span class="hidden-xs">Mostrar dicas</span>
                    </a>
                </li>
                <li>
                    <a href="#" data-abrir-guia title="Guia rápido de uso">
                        <i class="fa fa-question-circle"></i> <span class="hidden-xs">Ajuda</span>
                    </a>
                </li>
                <?php if (!Yii::$app->user->isGuest): ?>
                    <li class="header-usuario hidden-xs">
                        <span><i class="fa fa-user-circle"></i> <?= Html::encode(Yii::$app->user->identity->username) ?></span>
                    </li>
                <?php endif; ?>
                <li>
                    <a href="<?= Url::to(['/admin/logout']) ?>" title="Sair">
                        <i class='glyphicon glyphicon-log-out'></i> <span class="hidden-xs">Sair</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</header>
