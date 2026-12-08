<?php

namespace app\assets;

use yii\web\AssetBundle;

/**
 * Chart.js + helpers dos relatórios (web/js/relatorios.js, web/css/relatorios.css).
 */
class ChartAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/relatorios.css',
    ];
    public $js = [
        'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js',
        'js/relatorios.js',
    ];
    public $cssOptions = [
        'appendTimestamp' => true,
    ];
    public $jsOptions = [
        'appendTimestamp' => true,
    ];
    public $depends = [
        'yii\web\JqueryAsset',
        'app\assets\DashboardAsset',
    ];
}
