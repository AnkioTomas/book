<?php

declare(strict_types=1);

namespace app\controller\index;

use app\controller\ApiController;
use app\database\dao\BookDao;
use app\utils\BookManager\CoverManager;
use app\utils\Douban as DoubanUtil;
use app\utils\DoubanSearch;
use nova\framework\http\Response;

/**
 * 豆瓣图书搜索控制器。
 *
 * 搜索逻辑统一收敛到 app\utils\DoubanSearch，控制器只负责 HTTP 入出参。
 */
class Douban extends ApiController
{
    /** 默认封面的纸色 => 字色 */
    private const array COVER_COLORS = [
        ['#e9e6df', '#3b372f'],
        ['#dfe5e8', '#2d3940'],
        ['#e6e1e8', '#3d3442'],
        ['#e0e7de', '#2f3b2e'],
    ];

    /**
     * 搜索豆瓣图书
     *
     * @return Response JSON格式的书籍信息
     */
    public function search(): Response
    {
        $query = $this->request->post('q', '');

        if (empty($query)) {
            return Response::asJson([
                'code' => 400,
                'msg' => '搜索关键词不能为空',
            ]);
        }

        $results = DoubanSearch::getInstance()->search($query);

        if (empty($results)) {
            return Response::asJson([
                'code' => 404,
                'msg' => '未找到匹配的书籍',
            ]);
        }

        return Response::asJson([
            'code' => 200,
            'data' => $results,
        ]);
    }

    public function proxy(string $uri): Response
    {
        $file = DoubanUtil::download($uri);
        return Response::asStatic($file);
    }

    public function webdav(string $filename): Response
    {
        $filename = rawurldecode($filename);
        $filename = str_replace('\\', '/', trim($filename));
        $filename = ltrim($filename, '/');

        $book = BookDao::getInstance()->resolveByFilename($filename);
        if ($book !== null) {
            // 本地 sidecar 是同步任务准备好的权威缓存，必须先读；不能每次首页请求
            // 都阻塞在第三方封面站点上。
            $file = CoverManager::getInstance()->getCover($book->filename);
            if ($file !== '') {
                return Response::asStatic($file);
            }
            if ($book->coverUrl !== '') {
                $file = DoubanUtil::download($book->coverUrl);
                if ($file !== '') {
                    return Response::asStatic($file);
                }
            }
            return $this->defaultCover($book->bookName ?: pathinfo($book->filename, PATHINFO_FILENAME), $book->author);
        }

        // 书库无记录：仍尝试按 basename 取本地/WebDAV 封面缓存
        $file = CoverManager::getInstance()->getCover($filename);
        if ($file !== '') {
            return Response::asStatic($file);
        }

        return $this->defaultCover(pathinfo($filename, PATHINFO_FILENAME), '');
    }

    /**
     * 无封面时的默认封面：书名哈希定纸色，只排书名和作者，不和真封面抢眼。
     */
    private function defaultCover(string $title, string $author): Response
    {
        [$paper, $ink] = self::COVER_COLORS[crc32($title) % count(self::COVER_COLORS)];
        $len = mb_strlen($title);
        $size = $len <= 8 ? 36 : ($len <= 16 ? 28 : ($len <= 28 ? 22 : 18));
        $title = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES);
        $author = htmlspecialchars(mb_strimwidth($author, 0, 28, '…'), ENT_XML1 | ENT_QUOTES);
        $serif = "'Songti SC','STSong','Noto Serif CJK SC','SimSun',serif";
        $sans = "'PingFang SC','Microsoft YaHei','Noto Sans CJK SC',sans-serif";

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 420">
<rect width="300" height="420" fill="{$paper}"/>
<foreignObject x="28" y="36" width="244" height="320">
<div xmlns="http://www.w3.org/1999/xhtml" style="max-height:320px;overflow:hidden;font:700 {$size}px/1.32 {$serif};color:{$ink};overflow-wrap:anywhere;word-break:break-word">{$title}<div style="width:32px;height:2px;margin-top:14px;background:{$ink};opacity:.5"></div></div>
</foreignObject>
<text x="30" y="388" font-family="{$sans}" font-size="17" fill="{$ink}" fill-opacity=".8">{$author}</text>
</svg>
SVG;

        return Response::asRaw($svg, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
