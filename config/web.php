<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'modules' => [
        'api' =>  [
            'class' => app\modules\api\Module::class,
        ]
    ],
    'components' => [
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'giunwh4789thw39502398hmv',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => yii\web\JsonParser::class,
                'multipart/form-data' => 'yii\web\MultipartFormDataParser',
            ]
        ],
        'response' => [
            'class' => yii\web\Response::class,
            'format' => yii\web\Response::FORMAT_JSON
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => false,
            'enableSession' => false
        ],
        'errorHandler' => [
            'class' => app\modules\api\components\JsonErrorHandler::class,
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'viewPath' => '@app/mail',
            // send all mails to a file by default.
            'useFileTransport' => true,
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
            'enableStrictParsing' => true,
            'rules' => [
                '' => [
                    'pattern' => '',
                    'route' => 'api/health/index',
                    'verb' => ['GET', 'HEAD']
                ],
                'GET api/health' => 'api/health/index',

                'POST api/register' => 'api/auth/register',
                'POST api/login'    => 'api/auth/login',
                'POST api/logout'   => 'api/auth/logout',

                'GET api/posts'               => 'api/post/index',
                'POST api/posts'              => 'api/post/create',
                'GET api/posts/<id:\d+>'      => 'api/post/view',
                'PATCH api/posts/<id:\d+>'    => 'api/post/update',
                'DELETE api/posts/<id:\d+>'   => 'api/post/delete',

                'GET api/categories'             => 'api/category/index',
                'POST api/categories'            => 'api/category/create',
                'GET api/categories/<id:\d+>'    => 'api/category/view',
                'PATCH api/categories/<id:\d+>'  => 'api/category/update',
                'DELETE api/categories/<id:\d+>' => 'api/category/delete',

                'POST api/requests'             => 'api/request/create',
                'GET api/requests'              => 'api/request/index',
                'PATCH api/requests/<id:\d+>'   => 'api/request/update',

                'GET api/users'               => 'api/user/index',
                'PATCH api/users/me'          => 'api/user/update',
                'DELETE api/users/<id:\d+>'   => 'api/user/delete',
            ],
        ],
    ],
    'params' => $params,
];
return $config;
