<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Estilos da tela de elegibilidade (reaproveita o CSS dos relatórios).
 */
class ElegibilidadeAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/relatorios.css',
        'css/elegibilidade.css',
    ];
    public $cssOptions = [
        'appendTimestamp' => true,
    ];
}
