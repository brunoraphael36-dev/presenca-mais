<?php

use app\assets\PortalAsset;
use yii\helpers\Html;

/* @var $this \yii\web\View */
/* @var $content string */

/*
 * Layout das telas de login (Portal do Participante e Área Administrativa).
 * Parâmetros opcionais da view:
 *   $this->params['area']      nome da área, usado no título da aba (padrão: Portal do Participante)
 *   $this->params['bodyClass'] classe extra do <body> (ex.: 'portal--admin')
 */

PortalAsset::register($this);

$area = isset($this->params['area']) ? $this->params['area'] : 'Portal do Participante';
$bodyClass = trim('portal portal--login ' . (isset($this->params['bodyClass']) ? $this->params['bodyClass'] : ''));
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> | <?= Html::encode($area) ?> | Presença+</title>
    <?php $this->head() ?>
</head>
<body class="<?= Html::encode($bodyClass) ?>">
<?php $this->beginBody() ?>
<?= $content ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
