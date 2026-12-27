<?php

declare(strict_types=1);
return array(
    'debug' => false,
    'installed' => false,
    'timezone' => 'Asia/Shanghai',
    'default_route' => true,
    'domain' =>
    array(
        0 => '0.0.0.0',
    ),
    'version' => '1.2.11',
    'framework_start' =>
    array(
        0 => 'nova\\plugin\\installer\\InstallerManager',
        1 => 'nova\\plugin\\login\\LoginManager',
        2 => 'nova\\plugin\\tpl\\Handler',
        3 => 'nova\\plugin\\task\\TaskPanelManager',
        4 => 'nova\\plugin\\corn\\CornManager',
        5 => 'nova\\plugin\\ai\\AiPluginManager',
        6 => 'nova\\plugin\\webdav\\WebdavManager',
        7 => 'nova\\plugin\\update\\UpdateManager',
    ),
    'update' =>
    array(
        'repo' => 'AnkioTomas/book',
        'name' => 'book',
        'asset' => '{name}-{version}.zip',
    ),
    'db' =>
    array(
        'host' => '127.0.0.1',
        'type' => 'mysql',
        'port' => 3306,
        'username' => '',
        'password' => '',
        'db' => 'book',
        'charset' => 'utf8mb4',
    ),
    'session' =>
    array(
        'time' => 0,
        'session_name' => 'NovaSession',
    ),
    'login' =>
    array(
        'allowedLoginCount' => 1,
        'loginCallback' => '/',
        'systemName' => '月读书库',
        'ssoEnable' => false,
    ),
    'webdav' =>
    array(
        'deviceId' => '',
        'url' => '',
        'username' => '',
        'password' => '',
        'path' => '/Apps/Books',
    ),
    // 书库行为（与 AI 服务商配置分离）
    'book' =>
    array(
        // 上传新书入库后，自动提交 AI 识别任务（仅补空：作者/简介/分类/标签/封面）
        'autoFillOnUpload' => false,
    ),
    'ai' =>
    array(
        'currentProvider' => 'ChatGPT',
        'providers' =>
        array(
            'chatgpt' =>
            array(
                'api_key' => '',
                'api_url' => '',
                'api_model' => '',
                'proxy' => '',
            ),
            'openrouter' =>
            array(
                'api_key' => '',
                'api_url' => '',
                'api_model' => '',
                'proxy' => '',
            ),
        ),
    ),
    'ext' =>
    array(
    ),
    // 后台 Material You 默认色源（仅用户从未选过色源时生效）
    'ui' =>
    array(
        'default_color' => '#589BF9',
    ),
);
