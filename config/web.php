<?php

use yii\web\Response;

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$modules = require __DIR__ . '/modules.php';

$config = [
    'id' => 'presenca-plus',
    'name' => 'Presença +',
    'language' => 'pt-BR',
    'sourceLanguage' => 'pt-BR',
    'timezone' => 'America/Fortaleza',
    'basePath' => dirname(__DIR__),
    'bootstrap' => [
        'log',
        [
            'class' => 'yii\filters\ContentNegotiator',
            'formats' => [
                //                'application/json' => Response::FORMAT_JSON,
                //                'application/xml' => Response::FORMAT_XML,
            ],
            'languages' => [
                'pt-BR',
                'de',
            ],
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => getenv('COOKIE_VALIDATION_KEY') ?: '',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
                'multipart/form-data' => 'yii\web\MultipartFormDataParser'
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],

        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
            'loginUrl' => ['site/login'],
        ],
        // Sessão do Portal do Participante, isolada da sessão administrativa.
        'participante' => [
            'class' => 'yii\web\User',
            'identityClass' => 'app\models\ParticipanteIdentity',
            'enableAutoLogin' => true,
            'loginUrl' => ['/portal/auth/login'],
            'idParam' => '__participante_id',
            'authKeyParam' => '__participante_authKey',
            'absoluteAuthTimeoutParam' => '__participante_absoluteExpire',
            'authTimeoutParam' => '__participante_expire',
            'returnUrlParam' => '__participante_returnUrl',
            'identityCookie' => ['name' => '_participanteIdentity', 'httpOnly' => true],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => 'yii\swiftmailer\Mailer',
            'useFileTransport' => false,
            'transport' => [
                'class' => 'Swift_SmtpTransport',
                'host' => 'smtp.office365.com',
                'username' => '',
                'password' => '',
                'port' => '587',
                'encryption' => 'tls',
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'portal'                 => 'portal/default/index',
                'portal/login'           => 'portal/auth/login',
                'portal/logout'          => 'portal/auth/logout',
                'portal/<action:[\w-]+>' => 'portal/default/<action>',
                'admin/login'  => 'site/login',
                'admin/logout' => 'site/logout',
                'admin/<module:\w+>/<controller:\w+>/<action:\w+>' => '<module>/<controller>/<action>',
            ],
        ],
    ],
    'params' => $params,
    'modules' => $modules,
];

if (YII_ENV_TEST) {
    // configuration adjustments for 'test' environment
}

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1', '172.20.0.1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['*'],
    ];
}

return $config;
