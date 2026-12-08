<?php

namespace app\modules\portal;

/**
 * Portal do Participante: área separada para participantes (não administradores)
 * consultarem seus eventos e frequências.
 */
class Module extends \yii\base\Module
{
    public $layout = '/portal';

    public $controllerNamespace = 'app\modules\portal\controllers';
}
