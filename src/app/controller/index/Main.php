<?php

declare(strict_types=1);

namespace app\controller\index;

use app\Application;
use app\database\dao\BookDao;
use app\database\dao\ReadingProgressDao;
use app\database\model\BookModel;

use function nova\framework\config;

use nova\framework\http\Response;
use nova\plugin\login\controller\BaseViewController;
use nova\plugin\tpl\Pjax;

class Main extends BaseViewController
{
    public function index(): Response
    {
        return Pjax::redirectTo($this->firstUri());
    }

    public function dashboard(): Response
    {
        $_recentlyReadBooks = ReadingProgressDao::getInstance()->getAll([], [], 1, 25, 'timestamp', false)['data'];

        $recentlyReadBooks = [];

        foreach ($_recentlyReadBooks as $bookItem) {
            $readingBook = BookDao::getInstance()->getByFileName($bookItem['filename']);
            if (empty($readingBook)) {
                continue;
            }
            $bookItem += (array)$readingBook;
            $bookItem['coverUrl'] = '/webdav/' . rawurlencode($bookItem['filename']);
            $percent = max(0, min(100, (float)($bookItem['percent'] ?? 0)));
            $bookItem['percentValue'] = $percent;
            $bookItem['percentLabel'] = (string)round($percent);
            $recentlyReadBooks[] = $bookItem;
        }

        $currentReading = $recentlyReadBooks[0] ?? null;

        return $this->viewResponse->asTpl('dashboard', [
            'currentReading' => $currentReading,
            'recentlyReadBooks' => $currentReading ? array_slice($recentlyReadBooks, 1) : [],
        ]);
    }

    /** 旧的藏书概览地址转到统计页。 */
    public function stats(): Response
    {
        return Pjax::redirectTo('/index/main/insight');
    }

    /**
     * 统计页。藏书数量和阅读情况在这里算，阅读时长仍由 GET /index/stats/insight 提供。
     * GET /index/main/insight
     */
    public function insight(): Response
    {
        /** @var BookModel[] $books */
        $books = BookDao::getInstance()->getAll([], [], null, 0, null, true)['data'];
        $progressMap = [];
        foreach (ReadingProgressDao::getInstance()->getAll([], [], null, 0, null, true)['data'] as $p) {
            $progressMap[$p->filename] = $p->percent;
        }

        $finished = 0;
        $reading = 0;
        $neverRead = 0;
        foreach ($books as $b) {
            $isFinished = $b->hasFinishedTag();
            if ($isFinished) {
                $finished++;
            }
            $pct = $progressMap[$b->filename] ?? null;
            if ($pct !== null && $pct > 0 && $pct < 100 && !$isFinished) {
                $reading++;
            }
            if ($pct === null) {
                $neverRead++;
            }
        }

        return $this->viewResponse->asTpl('insight', [
            'kpi' => [
                'total' => count($books),
                'finished' => $finished,
                'reading' => $reading,
                'neverRead' => $neverRead,
            ],
        ]);
    }

    /**
     * 高亮与笔记页面。数据由 GET /index/stats/annotationPage 提供。
     */
    public function annotations(): Response
    {
        return $this->viewResponse->asTpl('annotations');
    }

    public function bookSetting(): Response
    {
        return $this->viewResponse->asTpl();
    }

    public function zlibSetting(): Response
    {
        return $this->viewResponse->asTpl();
    }

    public function book(): Response
    {
        return $this->viewResponse->asTpl();
    }

    protected function getMenu(): array
    {
        return [
            [
                'title' => '继续阅读',
                'url' => '/index/main/dashboard',
                'icon' => 'auto_stories--outlined',
                'pjax' => true,
            ],
            [
                'title' => '书库',
                'url' => '/index/main/book',
                'icon' => 'library_books--outlined',
                'pjax' => true,
                // 带筛选条件的地址也算书库
                'match' => '^/index/main/book/?([?#]|$)',
            ],
            [
                'title' => '笔记',
                'url' => '/index/main/annotations',
                'icon' => 'format_quote--outlined',
                'pjax' => true,
            ],
            [
                'title' => '统计',
                'url' => '/index/main/insight',
                'icon' => 'analytics--outlined',
                'pjax' => true,
                'match' => '^/index/main/(stats|insight)/?([?#]|$)',
            ],
            [
                // AdminPage 会把插件页面（用户、任务、更新等）挂进 type=system 组
                'type' => 'system',
                'title' => '设置',
                'icon' => 'settings--outlined',
                'pjax' => true,
                'sub' => [
                    [
                        'title' => '上传识别',
                        'icon' => 'auto_awesome',
                        'url' => '/index/main/bookSetting',
                        'pjax' => true,
                    ],
                    [
                        'title' => 'Z站',
                        'icon' => 'cloud_download',
                        'url' => '/index/main/zlibSetting',
                        'pjax' => true,
                    ],
                ],
            ],
        ];
    }

    protected function initData(): array
    {
        $name = Application::SYSTEM_NAME;
        $version = (string)config('version');

        return [
            'brandName' => $name,
            'brandLogo' => '/static/icons/android-chrome-192x192.png',
            'appVersion' => $version !== '' ? 'v' . $version : '',
            // 首次访问写入 localStorage；已选过色源的用户不受影响
            'defaultColor' => (string)(config('ui.default_color') ?: '#589BF9'),
        ];
    }
}
