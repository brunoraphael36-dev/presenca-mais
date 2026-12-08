<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Assets do Portal do Participante.
 */
class PortalAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/portal.css',
    ];
    public $cssOptions = [
        'appendTimestamp' => true,
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'app\assets\BootstrapCustomAsset',
        'rmrevin\yii\fontawesome\AssetBundle',
    ];
}
