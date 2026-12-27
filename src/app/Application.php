<?php

declare(strict_types=1);

/*
 * Copyright (c) 2025. Lorem ipsum dolor sit amet, consectetur adipiscing elit.
 * Morbi non lorem porttitor neque feugiat blandit. Ut vitae ipsum eget quam lacinia accumsan.
 * Etiam sed turpis ac ipsum condimentum fringilla. Maecenas magna.
 * Proin dapibus sapien vel ante. Aliquam erat volutpat. Pellentesque sagittis ligula eget metus.
 * Vestibulum commodo. Ut rhoncus gravida arcu.
 */

namespace app;

use app\task\SyncTask;
use app\task\UploadAiFillTask;
use nova\framework\App;

use function nova\framework\config;

use nova\framework\event\EventManager;
use nova\framework\exception\AppExitException;
use nova\framework\http\Response;

use function nova\framework\route;

use nova\framework\route\Route;

use const ROOT_PATH;
use nova\plugin\corn\schedule\TaskerManager;

use nova\plugin\corn\schedule\TaskerTime;

class Application extends App
{
    public function onFrameworkStart(): void
    {
        $adminRoute = ['index', 'main'];
        EventManager::trigger('admin.router', $adminRoute);

        // 这两个地址必须在站点根上。manifest 走 /static/ 时 MIME 是 octet-stream，浏览器不认。
        EventManager::addListener('route.before', static function (string $event, string &$uri): void {
            $files = [
                '/sw.js' => ['sw.js', 'application/javascript; charset=utf-8', true],
                '/manifest.webmanifest' => ['icons/site.webmanifest', 'application/manifest+json; charset=utf-8', false],
            ];
            if (!isset($files[$uri])) {
                return;
            }
            [$file, $type, $worker] = $files[$uri];
            $header = [
                'Content-Type' => $type,
                'Cache-Control' => 'no-cache',
            ];
            if ($worker) {
                $header['Service-Worker-Allowed'] = '/';
            }
            $body = file_get_contents(ROOT_PATH . '/app/static/' . $file);
            throw new AppExitException(Response::asRaw($body, $header), 'Send pwa file');
        });

        Route::getInstance()
            ->get("/", route('index', 'main', 'index'))
            ->get("/webdav/{filename}", route('index', 'douban', 'webdav'))
            ->get("/proxy/{uri}", route('index', 'douban', 'proxy'));

        TaskerManager::add(TaskerTime::hour(1), new SyncTask(), 'sync_books', -1);

        if (config('book.autoFillOnUpload')) {
            // 上传入库后的副作用（AI 补空等）走事件；多书合并进同一队列，避免只跑到一本
            EventManager::addListener('book.uploaded', function (string $event, mixed &$data): void {
                UploadAiFillTask::enqueue((int)($data['id'] ?? 0));
            });
        }

    }

    public const SYSTEM_NAME = "月读书库";
}
