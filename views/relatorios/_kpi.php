<?php

use yii\helpers\Html;

/* @var $itens array[] cada item: ['label' => ..., 'value' => ..., 'icon' => 'fa-users', 'bg' => 'bg-aqua', 'hint' => ...] */
?>

<div class="kpi-grid">
    <?php foreach ($itens as $item): ?>
        <div class="info-box kpi-box" title="<?= Html::encode($item['label']) ?>">
            <span class="info-box-icon <?= Html::encode($item['bg']) ?>"><i class="fa <?= Html::encode($item['icon']) ?>"></i></span>
            <div class="info-box-content">
                <span class="info-box-text"><?= Html::encode($item['label']) ?></span>
                <span class="info-box-number"><?= Html::encode($item['value']) ?></span>
                <?php if (!empty($item['hint'])): ?>
                    <span class="kpi-hint"><?= Html::encode($item['hint']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
