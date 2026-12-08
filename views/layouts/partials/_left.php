<?php

use app\components\filters\AccessRule;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var \app\models\User|null $user */
$user = Yii::$app->user->identity;

$menuItems = [
    [
        'label' => 'Presença',
        'icon' => 'fa-list-alt',
        'url' => ['/frequencia/default/index'],
        'permission' => 'presenca.access',
    ],
    [
        'label' => 'Grupos',
        'icon' => 'fa-users',
        'url' => ['/grupo/default/index'],
        'permission' => 'grupo.access',
    ],
    [
        'label' => 'Participantes',
        'icon' => 'fa-user',
        'url' => ['/participante/default/index'],
        'permission' => 'participante.access',
    ],
    [
        'label' => 'Elegibilidade',
        'icon' => 'fa-star-half-o',
        'url' => ['/participante/default/elegibilidade'],
        'permission' => 'participante.access',
        // Contador de participantes em "Atenção" (calculado só para quem pode ver o item)
        'badge' => function () {
            return \app\components\report\ElegibilidadeService::totalAtencao();
        },
        'badgeTitle' => 'Participantes que precisam de atenção',
    ],
    [
        'label' => 'Relatórios',
        'icon' => 'fa-bar-chart',
        'items' => [
            [
                'label' => 'Presença',
                'icon' => 'fa-pie-chart',
                'url' => ['/frequencia/default/relatorio'],
                'permission' => 'presenca.access',
            ],
            [
                'label' => 'Grupos',
                'icon' => 'fa-area-chart',
                'url' => ['/grupo/default/relatorio'],
                'permission' => 'grupo.access',
            ],
            [
                'label' => 'Participantes',
                'icon' => 'fa-line-chart',
                'url' => ['/participante/default/relatorio'],
                'permission' => 'participante.access',
            ],
        ],
    ],
    [
        'label' => 'Sobre',
        'icon'  => 'fa-info-circle',
        'url'   => ['/frequencia/default/creditos'],
    ],
];

$canSeeItem = function ($item) use ($user) {
    return $user && (!empty($item['permission']) ? $user->hasPermission($item['permission']) : true);
};

$currentRoute = '/' . Yii::$app->controller->getRoute();
$isActive = function ($url) use ($currentRoute) {
    return is_array($url) && isset($url[0]) && $url[0] === $currentRoute;
};

?>

<aside class="main-sidebar">
    <section class="sidebar">

        <div class="user-panel">
            <div class="pull-left image">
                <img src="" class="img-circle" alt="" />
            </div>
            <div class="pull-left info"></div>
        </div>

        <ul class="sidebar-menu tree" data-widget="tree">
            <?php foreach ($menuItems as $item): ?>
                <?php
                if (!empty($item['items'])) {
                    $children = array_filter($item['items'], function ($child) use ($canSeeItem) {
                        return $canSeeItem($child);
                    });
                    if (empty($children)) {
                        continue;
                    }
                    $isOpen = false;
                    foreach ($children as $child) {
                        $isOpen = $isOpen || $isActive($child['url']);
                    }
                    ?>
                    <li class="treeview<?= $isOpen ? ' active menu-open' : '' ?>">
                        <a href="#">
                            <i class="fa <?= $item['icon'] ?>"></i> <span><?= $item['label'] ?></span>
                            <span class="pull-right-container">
                                <i class="fa fa-angle-left pull-right"></i>
                            </span>
                        </a>
                        <ul class="treeview-menu">
                            <?php foreach ($children as $child): ?>
                                <li class="<?= $isActive($child['url']) ? 'active' : '' ?>">
                                    <a href="<?= Url::to($child['url']) ?>">
                                        <i class="fa <?= $child['icon'] ?>"></i> <?= $child['label'] ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <?php
                    continue;
                }

                if (!$canSeeItem($item)) {
                    continue;
                }?>
                <?php $badge = isset($item['badge']) ? (int)call_user_func($item['badge']) : 0; ?>
                <li class="<?= $isActive($item['url']) ? 'active' : '' ?>">
                    <a href="<?= Url::to($item['url']) ?>">
                        <i class="fa <?= $item['icon'] ?>"></i> <span><?= $item['label'] ?></span>
                        <span class="pull-right-container">
                            <?php if ($badge > 0): ?>
                                <small class="label pull-right bg-red" title="<?= Html::encode($badge . ' ' . mb_strtolower($item['badgeTitle'], 'UTF-8')) ?>"><?= $badge ?></small>
                            <?php else: ?>
                                <i class="fa fa-angle-left pull-right"></i>
                            <?php endif; ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</aside>