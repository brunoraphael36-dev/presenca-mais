<?php

/* @var $evento array */

use app\modules\portal\helpers\PortalHelper;
use yii\helpers\Html;

$grupo = $evento['grupo'] !== null ? $evento['grupo'] : 'Sem grupo';
?>
<li class="portal-evento">
    <div class="portal-evento__data" aria-hidden="true">
        <span class="portal-evento__dia"><?= PortalHelper::dia($evento['data']) ?></span>
        <span class="portal-evento__mes"><?= PortalHelper::mesAbrev($evento['data']) ?></span>
    </div>
    <div class="portal-evento__info">
        <div class="portal-evento__titulo">Encontro &middot; <?= Html::encode($grupo) ?></div>
        <div class="portal-evento__meta">
            <?= ucfirst(PortalHelper::diaSemana($evento['data'])) ?>, <?= PortalHelper::data($evento['data']) ?>
            &middot; <?= (int)$evento['presentes'] ?> de <?= (int)$evento['total'] ?> presentes
            <?php if (!empty($evento['minhaJustificativa'])): ?>
                <br><i class="fa fa-comment-o"></i> <?= Html::encode($evento['minhaJustificativa']) ?>
            <?php endif; ?>
        </div>
    </div>
    <div><?= PortalHelper::status($evento['minhaPresenca']) ?></div>
</li>
