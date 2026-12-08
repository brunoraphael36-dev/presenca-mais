<?php

use yii\helpers\Html;

/*
 * Dica rápida no topo de uma tela (H10). Pode ser ocultada pelo usuário (fica salvo no navegador).
 *
 * @var $id     string   identificador único da dica
 * @var $titulo string
 * @var $itens  string[] frases curtas (HTML permitido)
 */
?>
<div class="dica-rapida" data-dica="<?= Html::encode($id) ?>" role="note">
    <i class="fa fa-lightbulb-o dica-rapida__icone" aria-hidden="true"></i>
    <div class="dica-rapida__texto">
        <strong><?= Html::encode($titulo) ?></strong>
        <ul>
            <?php foreach ($itens as $item): ?>
                <li><?= $item ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <button type="button" class="dica-rapida__fechar" title="Ocultar esta dica" aria-label="Ocultar esta dica">&times;</button>
</div>
