<?php

/* @var $porMes array */

use app\modules\portal\helpers\PortalHelper;
use yii\helpers\Html;

?>
<?php if (empty($porMes)): ?>
    <div class="portal-vazio"><i class="fa fa-bar-chart"></i>Ainda não há registros de presença.</div>
<?php else: ?>
    <div class="portal-meses">
        <?php foreach ($porMes as $m): ?>
            <?php
            $total = max(1, (int)$m['total']);
            $titulo = sprintf('%d presença(s), %d falta(s), %d justificada(s)', $m['presentes'], $m['faltas'], $m['justificadas']);
            ?>
            <div class="portal-mes" title="<?= Html::encode($titulo) ?>">
                <span class="portal-mes__label"><?= PortalHelper::mesAno($m['mes']) ?></span>
                <span class="portal-mes__bar" role="img" aria-label="<?= Html::encode($titulo) ?>">
                    <span class="seg-presente" style="width: <?= round($m['presentes'] / $total * 100, 2) ?>%"></span>
                    <span class="seg-justificada" style="width: <?= round($m['justificadas'] / $total * 100, 2) ?>%"></span>
                    <span class="seg-falta" style="width: <?= round($m['faltas'] / $total * 100, 2) ?>%"></span>
                </span>
                <span class="portal-mes__pct"><?= PortalHelper::percentual($m['percentual']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="portal-legenda">
        <span><i class="seg-presente"></i>Presente</span>
        <span><i class="seg-justificada"></i>Falta justificada</span>
        <span><i class="seg-falta"></i>Faltou</span>
    </div>
<?php endif; ?>
