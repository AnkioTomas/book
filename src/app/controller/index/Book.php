<?php

declare(strict_types=1);

namespace app\controller\index;

use app\ai\task\MetadataFillTask;
use app\controller\ApiController;
use app\database\dao\BookDao;
use app\database\dao\ReadingProgressDao;
use app\database\model\BookModel;
use app\database\model\ReadingProgressModel;
use app\task\AiClassifyTask;
use app\task\AiIdentifyTask;
use app\task\CoverScrapeTask;
use app\task\OrganizeTask;
use app\utils\BookManager\BookManager;
use app\utils\BookManager\CoverManager;
use app\utils\BookManager\ProgressManager;
use app\utils\BookOrganizer\Organizer;
use app\utils\Douban;
use app\utils\meta\MetaHit;
use app\utils\WebdavGrant;

use function nova\framework\config;

use nova\framework\core\Context;

use nova\framework\core\File;
use nova\framework\core\Logger;
use nova\framework\core\Text;
use nova\framework\http\Response;
use nova\plugin\corn\schedule\TaskerAbstract;
use nova\plugin\corn\schedule\TaskerManager;
use nova\plugin\login\TokenManager;
use nova\plugin\tpl\Pjax;

class Book extends ApiController
{
    /**
     * 微信读书字体 zip 是公开 CDN 资源，代理不必登录。
     * 未登录时若 302 到 SSO，fetch 会把 HTML 当 zip → zip.js EOCD 报错。
     */
    public function init(): ?Response
    {
        if (str_ends_with($this->request->getPath(), '/wereadFontZip')) {
            return null;
        }
        return parent::init();
    }

    /**
     * 获取书籍列表（支持分页、搜索、筛选）
     * GET /book/list?page=1&pageSize=20&search=xxx&series=xxx&category=xxx&favorite=xxx&author=xxx&finished=1|0|reading|new&sort=recent|name|author|progress
     */
    public function list(): Response
    {
        $page = intval($this->request->get('page', 1));
        $limit = intval($this->request->get('pageSize', 20));
        $search = trim($this->request->get('search', ''));
        $series = trim($this->request->get('series', ''));
        $category = trim($this->request->get('category', ''));
        $favorite = trim($this->request->get('favorite', ''));
        $finished = trim($this->request->get('finished', ''));
        $author = trim($this->request->get('author', ''));
        $sort = trim($this->request->get('sort', ''));

        $result = BookDao::getInstance()->getList($page, $limit, $search, $series, $category, $favorite, $finished, $author, $sort);
        $books = $result['list'];
        $filenames = [];
        foreach ($books as $book) {
            if (!empty($book->filename)) {
                $filenames[] = $book->filename;
            }
        }

        $progressMap = [];
        if (!empty($filenames)) {
            $progressList = ReadingProgressDao::getInstance()->getByFilenames($filenames);
            foreach ($progressList as $progress) {
                $progressMap[$progress->filename] = $progress;
            }
        }

        $rows = [];
        foreach ($books as $book) {
            $row = $book->toArray();
            $row['progressRaw'] = '';
            $row['progressText'] = '';
            $row['progressPercent'] = 0.0;
            $progress = $progressMap[$book->filename] ?? null;
            if ($progress) {
                $row['progressRaw'] = $progress->raw;
                $row['progressText'] = $progress->percentText . '%';
                $row['progressPercent'] = $progress->percent;
                $row['progressTimestamp'] = $progress->timestamp;
            }
            $row['hasReadTag'] = $book->hasFinishedTag();
            $rows[] = $row;
        }

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => $rows,
            'count' => $result['total']
        ]);
    }

    /**
     * 最近阅读（按进度 timestamp 倒序）
     * GET /book/recent?limit=8
     */
    public function recent(): Response
    {
        $limit = max(1, min(50, intval($this->request->get('limit', 8))));
        $progressList = ReadingProgressDao::getInstance()->getRecent($limit);
        $filenames = [];
        foreach ($progressList as $progress) {
            if ($progress->filename !== '') {
                $filenames[] = $progress->filename;
            }
        }
        $bookMap = [];
        foreach (BookDao::getInstance()->getByFilenames($filenames) as $book) {
            $bookMap[$book->filename] = $book;
        }

        $rows = [];
        foreach ($progressList as $progress) {
            if ($progress->filename === '') {
                continue;
            }
            $book = $bookMap[$progress->filename] ?? null;
            if ($book === null) {
                continue;
            }
            $row = $book->toArray();
            $row['progressRaw'] = $progress->raw;
            $row['progressText'] = $progress->percentText . '%';
            $row['progressPercent'] = $progress->percent;
            $row['progressTimestamp'] = $progress->timestamp;
            $row['hasReadTag'] = $book->hasFinishedTag();
            $rows[] = $row;
        }

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => $rows,
            'count' => count($rows),
        ]);
    }

    /**
     * 书库计数：总数 / 已读 / 未读
     * GET /index/book/stats
     */
    public function stats(): Response
    {
        $dao = BookDao::getInstance();
        $total = (int)$dao->getList(1, 1)['total'];
        $finished = (int)$dao->getList(1, 1, '', '', '', '', '1')['total'];

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => [
                'total' => $total,
                'finished' => $finished,
                'unread' => max(0, $total - $finished),
            ],
        ]);
    }

    /**
     * 批量标记已读 / 未读（仅增删标签「已读」）
     * POST /book/batchRead  ids=json array, read=1|0
     */
    public function batchRead(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $read = ((int)$this->request->post('read', 1)) === 1;
        $updated = 0;
        foreach ($ids as $id) {
            $book = BookDao::getInstance()->getById($id);
            if ($book === null) {
                continue;
            }
            $book->markFinished($read);
            $book->update_at = time() * 1000;
            if (BookDao::getInstance()->updateModel($book)) {
                $updated++;
            }
        }
        BookDao::getInstance()->syncBooks();

        return Response::asJson([
            'code' => 200,
            'msg' => $read ? "已标记 {$updated} 本书为已读" : "已标记 {$updated} 本书为未读",
            'data' => ['count' => $updated],
        ]);
    }

    /**
     * 获取筛选选项
     * GET /book/filters
     */
    public function filters(): Response
    {
        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => [
                'groupNames' => BookDao::getInstance()->getSeriesNames(),
                'categories' => BookDao::getInstance()->getTags(),
                'favorites' => BookDao::getInstance()->getCategories(),
                'authors' => BookDao::getInstance()->getAuthors(),
                'hiddenFavorites' => BookDao::getInstance()->getHiddenCategories(),
            ]
        ]);
    }

    /**
     * 隐藏 / 取消隐藏某个分类（favorite）
     * 隐藏后该分类的书不出现在「全部书籍」等常规列表中，进入该分类仍可查看。
     * POST /book/categoryHidden  name=分类名, hidden=1|0
     */
    public function categoryHidden(): Response
    {
        $name = trim((string)$this->request->post('name', ''));
        if ($name === '') {
            return Response::asJson(['code' => 400, 'msg' => '请选择分类']);
        }
        $hidden = ((int)$this->request->post('hidden', 1)) === 1;
        BookDao::getInstance()->setCategoryHidden($name, $hidden);

        return Response::asJson([
            'code' => 200,
            'msg' => $hidden ? "已隐藏分类「{$name}」" : "已取消隐藏分类「{$name}」",
            'data' => ['name' => $name, 'hidden' => $hidden],
        ]);
    }

    /**
     * 搜索分类（favorite），供编辑对话框自动完成使用
     * GET /book/searchFavorite?keyword=xxx
     */
    public function searchFavorite(): Response
    {
        $keyword = trim($this->request->get('keyword', ''));
        $favorites = BookDao::getInstance()->getCategories();
        if ($keyword !== '') {
            $favorites = array_values(array_filter($favorites, static function (string $item) use ($keyword) {
                return mb_stripos($item, $keyword) !== false;
            }));
        }

        return Response::asJson(['code' => 200, 'msg' => 'success', 'data' => $favorites]);
    }

    /**
     * 获取阅读进度
     * GET /book/progress?filename=xxx.epub
     */
    public function progress(): Response
    {
        $filename = rawurldecode($this->request->get('filename', ''));
        $filename = trim($filename);
        if ($filename === '') {
            return Response::asJson(['code' => 400, 'msg' => '参数错误', 'data' => []]);
        }

        // 进度有两个写入方：静读天下写 .po，本站写数据库。
        // 串里星号前是设备号，不是版本。谁新只看文件 mtime 和库里的 timestamp。
        // locator 只在数据库里；远端 .po 更新后它已经过期，必须丢掉。
        $progressManager = ProgressManager::getInstance();
        $text = $progressManager->getProgressText($filename);
        $remote = $text !== '' ? ReadingProgressModel::fromString($text) : null;
        if ($remote !== null && $remote->deviceId === '') {
            $remote = null;
        }
        $local = ReadingProgressDao::getInstance()->getByFilename($filename);
        $remoteMs = ($remote === null ? 0 : ($progressManager->getProgressMtime($filename) ?? 0)) * 1000;

        if ($remote === null && $local === null) {
            return Response::asJson(['code' => 200, 'msg' => 'success', 'data' => null]);
        }
        $locator = '';
        if ($remote !== null && ($local === null || $remoteMs > $local->timestamp)) {
            $remote->filename = $filename;
            $remote->timestamp = $remoteMs > 0 ? $remoteMs : (int)(microtime(true) * 1000);
            if ($local !== null && $local->id > 0) {
                $remote->id = $local->id;
            }
            ReadingProgressDao::getInstance()->insertModel($remote, true);
            $item = $remote;
        } else {
            $item = $local;
            $locator = $local->locator;
        }

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => [
                // percent 为 0–100，与 book/list 的 progressPercent 同一口径
                'percent' => $item->percent,
                'spine' => $item->spineIndex,
                'page' => $item->pageIndex,
                'offset' => $item->offset,
                'shape' => $item->shape,
                'locator' => $locator,
                'timestamp' => $item->timestamp,
            ],
        ]);
    }

    /**
     * 与 progressSync 等价，供需要独立路由的客户端使用
     * POST /book/progressUpdate
     */
    public function progressUpdate(): Response
    {
        $data  = $this->request->post();
        $filename = rawurldecode($data['filename'] ?? '');
        $filename = trim($filename);
        if ($filename === '') {
            return Response::asJson(['code' => 400, 'msg' => '参数错误', 'data' => null]);
        }

        $frac = $data["frac"] ?? 0;
        $frac = round(floatval($frac) * 100, 2);

        $percent = $data["percent"] ?? '0%';
        $percent = rtrim(trim((string)$percent), '%');
        if ($percent === '') {
            $percent = '0';
        }

        // 精确定位坐标（XPointer / CFI）。不进 raw 串：那是静读天下的 .po 格式，
        // 只认 {设备号}*{章}@{分片}#{字符偏移}:{百分比}%，多塞一个字段会让它解析失败。
        $locator = trim((string)($data["locator"] ?? ''));
        $layout = trim((string)($data['layout'] ?? ''));

        $progress = ReadingProgressDao::getInstance()->getByFilename($filename);
        if (empty($progress)) {
            $progress = new ReadingProgressModel();
            $progress->filename = $filename;
            $progress->id = ReadingProgressDao::getInstance()->insertModel($progress);
        }

        if ($layout === 'short' || $layout === 'nohash' || $layout === 'full') {
            $progress->shape = $layout;
        }
        $progress->percent = $frac;
        $progress->percentText = $percent;
        if ($progress->shape === 'short') {
            $progress->spineIndex = 0;
            $progress->offset = 0;
            $progress->pageIndex = intval($data['page'] ?? 0);
        } else {
            $progress->spineIndex = intval($data['spine'] ?? 0);
            if (array_key_exists('page', $data)) {
                $progress->pageIndex = intval($data['page']);
            }
            if (array_key_exists('offset', $data)) {
                $progress->offset = intval($data['offset']);
            }
        }
        $progress->locator = $locator;
        // 写成自己的设备号。沿用静读天下的设备号再改位置，它会当成自己写的而丢掉。
        $progress->deviceId = ProgressManager::getInstance()->deviceId;
        $progress->timestamp = (int)(microtime(true) * 1000);
        $progress->raw = $progress->toString();

        ReadingProgressDao::getInstance()->insertModel($progress, true);
        ProgressManager::getInstance()->uploadProgressText($filename, $progress->raw);

        // $frac 已是 0–100；$frac >= 99 即阅读进度 ≥ 99%
        if (BookDao::getInstance()->markFinishedByProgress($filename, $frac)) {
            BookDao::getInstance()->syncBooks();
        }

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => $progress,
        ]);
    }

    /**
     * 下书直连参数。只发给带 Bearer 的客户端；网页阅读器继续走 file()。
     * GET /index/book/direct?filename=
     * data 是加密信封，明文为 {url, username, password, path}。
     */
    public function direct(): Response
    {
        $headers = ['Cache-Control' => 'no-store'];
        $token = (new TokenManager())->tokenFromRequest();
        if ($token === null) {
            return Response::asJson(['code' => 400, 'msg' => '需要访问令牌', 'data' => []], 200, $headers);
        }

        $filename = rawurldecode((string)$this->request->get('filename', ''));
        if ($filename === '' || BookDao::getInstance()->getByFileName($filename) === null) {
            return Response::asJson(['code' => 404, 'msg' => '书籍不存在', 'data' => []], 200, $headers);
        }

        $remote = BookManager::getInstance()->bookRemotePath($filename);
        $url = rtrim((string)(config('webdav.url') ?? ''), '/');
        if ($url === '' || $remote === '') {
            return Response::asJson(['code' => 404, 'msg' => '无法直连', 'data' => []], 200, $headers);
        }

        $grant = WebdavGrant::seal($token, [
            'url' => $url,
            'username' => (string)(config('webdav.username') ?? ''),
            'password' => (string)(config('webdav.password') ?? ''),
            'path' => ltrim($remote, '/'),
        ]);
        if ($grant === null) {
            return Response::asJson(['code' => 500, 'msg' => '无法直连', 'data' => []], 200, $headers);
        }

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => $grant,
        ], 200, $headers);
    }

    /**
     * 获取 EPUB 文件用于在线阅读
     * GET /book/file?filename=xxx.epub
     */
    public function file(): Response
    {
        $filename = rawurldecode($this->request->get('filename', ''));
        if (empty($filename)) {
            return Response::asText('参数错误');
        }

        $book = BookDao::getInstance()->getByFileName($filename);
        if (!$book) {
            return Response::asText('404 not found');
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowed = ['epub', 'mobi', 'azw', 'azw3', 'pdf', 'txt', 'cbz', 'cbr'];
        if (!in_array($ext, $allowed, true)) {
            return Response::asText('不支持的文件格式');
        }

        $cacheDir = RUNTIME_PATH . DS . 'reader';
        File::mkDir($cacheDir);
        // 相对路径可能同 basename，用完整 filename 哈希避免缓存撞车
        $localPath = $cacheDir . DS . md5($filename) . '.' . $ext;

        foreach (scandir($cacheDir) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $f = $cacheDir . DS . $file;
            if (time() - filectime($f) >= 3600 * 12) {
                unlink($f);
            }
        }
        if (!file_exists($localPath) || filesize($localPath) < 100 * 1024) {
            if (!BookManager::getInstance()->downloadBook($filename, $localPath)) {
                return Response::asText('下载失败');
            }
        }

        return Response::asFile($localPath, basename($filename));
    }

    public function reader(): Response
    {
        $filename = rawurldecode($this->request->get('file', ''));
        $filename = trim($filename);
        if ($filename === '') {
            return Pjax::redirectTo("/404");
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $supported = ['epub', 'pdf', 'mobi', 'azw', 'azw3', 'cbz'];
        if (!in_array($ext, $supported, true)) {
            return Pjax::redirectTo("/403");
        }
        $progress = ReadingProgressDao::getInstance()->getByFilename($filename);
        if ($progress == null) {
            $progress =  new ReadingProgressModel();
        }
        $percent = $progress->percent;
        if ($percent > 1) {
            $percent /= 100;
        }
        $bookUrl = '/index/book/file?filename=' . rawurlencode($filename);
        $readerUrl = '/static/foliate/reader.html?rv=3&url=' . rawurlencode($bookUrl)
            . '&filename=' . rawurlencode($filename)
            . '&frac=' . $percent;

        return Pjax::redirectTo($readerUrl);
    }

    /**
     * 代理微信读书字体 zip（cdn.weread.qq.com 对浏览器有 CORS，需同源转发）。
     * 与月读 ui/fonts/catalog.lua 同源：https://cdn.weread.qq.com/app/assets/app_fonts_web/{id}.zip
     * GET /index/book/wereadFontZip?id=syst
     */
    public function wereadFontZip(): Response
    {
        $id = trim((string)$this->request->get('id', ''));
        if ($id === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)) {
            return Response::asText('参数错误', [], 400);
        }

        // 独立目录，避开 reader/ 里按 ctime 清临时书文件的逻辑
        $cacheDir = RUNTIME_PATH . DS . 'weread_fonts';
        File::mkDir($cacheDir);
        $localPath = $cacheDir . DS . $id . '.zip';

        if (!$this->isValidZipFile($localPath)) {
            if (!$this->downloadWereadFontZip($id, $localPath)) {
                return Response::asText('字体下载失败', [], 502);
            }
        }

        return Response::asFile($localPath, $id . '.zip');
    }

    /** 流式拉 CDN zip 到磁盘，校验魔数与 EOCD 后再落盘。 */
    private function downloadWereadFontZip(string $id, string $localPath): bool
    {
        $url = 'https://cdn.weread.qq.com/app/assets/app_fonts_web/' . $id . '.zip';
        $tmp = $localPath . '.part';
        if (is_file($tmp)) {
            unlink($tmp);
        }

        $fp = fopen($tmp, 'wb');
        if ($fp === false) {
            Logger::warning('[wereadFontZip] 无法创建临时文件 ' . $tmp);
            return false;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER => [
                'Referer: https://weread.qq.com/',
                'Origin: https://weread.qq.com',
                'Accept: */*',
            ],
        ]);
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($ok !== true || $code !== 200 || !$this->isValidZipFile($tmp)) {
            Logger::warning('[wereadFontZip] 上游失败 id=' . $id . ' code=' . $code . ' err=' . $err);
            if (is_file($tmp)) {
                unlink($tmp);
            }
            return false;
        }

        if (is_file($localPath)) {
            unlink($localPath);
        }
        if (!rename($tmp, $localPath)) {
            if (is_file($tmp)) {
                unlink($tmp);
            }
            return false;
        }
        return true;
    }

    private function isValidZipFile(string $path): bool
    {
        if (!is_file($path) || filesize($path) < 64) {
            return false;
        }
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            return false;
        }
        $head = fread($fh, 4);
        if ($head !== "PK\x03\x04" && $head !== "PK\x05\x06") {
            fclose($fh);
            return false;
        }
        // EOCD 在末尾（含 comment 最多约 64KB+22）
        $size = filesize($path);
        $tailLen = (int)min($size, 65557);
        fseek($fh, -$tailLen, SEEK_END);
        $tail = fread($fh, $tailLen);
        fclose($fh);
        return is_string($tail) && str_contains($tail, "PK\x05\x06");
    }

    /**
     * 更新书籍
     * POST /book/update
     */
    public function update(): Response
    {
        $data = $this->request->post();
        $id = intval($data['id'] ?? 0);

        if ($id <= 0) {
            return Response::asJson(['code' => 400, 'msg' => '参数错误']);
        }

        $book = BookDao::getInstance()->getById($id);

        if (!$book) {
            return Response::asJson(['code' => 404, 'msg' => '书籍不存在']);
        }

        $oldCoverUrl = $book->coverUrl;
        $this->applyEditableFields($book, $data);
        $book->update_at = time() * 1000;

        if (BookDao::getInstance()->updateModel($book)) {
            // 封面地址变了就立即下载并覆盖 WebDAV 封面，否则 /webdav 优先返回的仍是旧封面
            if ($book->coverUrl !== '' && $book->coverUrl !== $oldCoverUrl
                && CoverManager::getInstance()->uploadCover($book->coverUrl, $book->filename)) {
                Context::instance()->cache->delete("coverUrl/{$book->coverUrl}");
            }
            BookDao::getInstance()->syncBooks();
            return Response::asJson(['code' => 200, 'msg' => '更新成功']);
        }

        return Response::asJson(['code' => 500, 'msg' => '更新失败']);
    }

    /**
     * AI 智能填充：让助手检索并挑选最匹配的元数据，通过 SSE 实时推送进度。
     * 仅把结果推给前端预填，由用户核对后再走 update 保存。
     * GET /book/aiFill?bookName=&author=
     * 事件：chunk -> {type,text}（type ∈ progress/error）；result -> 表单字段对象；done -> end
     */
    public function aiFill(): Response
    {
        $bookName = trim((string)$this->request->get('bookName', ''));
        $author   = trim((string)$this->request->get('author', ''));

        return Response::asSSE(function (callable $emit) use ($bookName, $author): void {
            $send = static function (string $type, string $text) use ($emit): void {
                $emit(json_encode(['type' => $type, 'text' => $text], JSON_UNESCAPED_UNICODE), 'chunk');
            };

            if ($bookName === '') {
                $send('error', '请先输入书名');
                $emit('end', 'done');
                return;
            }

            $send('progress', '开始检索…');

            $out = (new MetadataFillTask())->fill($bookName, $author, function (string $msg) use ($send): void {
                $send('progress', $msg);
            });

            if ($out === null) {
                $send('error', 'AI 未找到合适信息');
                $emit('end', 'done');
                return;
            }

            $send('progress', '已找到匹配信息，正在填充…');
            $emit(json_encode($out, JSON_UNESCAPED_UNICODE), 'result');
            $emit('end', 'done');
        });
    }

    /**
     * AI 识别：让助手自动检索并直接写库（无需人工核对），支持单本/批量。
     * 提交后台任务异步执行，进度写入后台任务面板，前端立即返回。
     * GET /book/aiIdentify?ids=[1,2,3]&onlyEmpty=0|1
     */
    public function aiIdentify(): Response
    {
        $ids = $this->parseIds((string)$this->request->get('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $onlyEmpty = (string)$this->request->get('onlyEmpty', '') === '1';
        $key = ($onlyEmpty ? 'AI填充_' : 'AI识别_') . substr(md5(implode(',', $ids) . ($onlyEmpty ? 'e' : '')), 8, 8);
        $this->queueTask($key, new AiIdentifyTask($ids, $onlyEmpty));

        return Response::asJson([
            'code' => 200,
            'msg'  => $onlyEmpty
                ? '已提交后台 AI 填充任务（' . count($ids) . ' 本，仅补空字段），可在任务面板查看进度'
                : '已提交后台 AI 识别任务（' . count($ids) . ' 本），可在任务面板查看进度',
        ]);
    }

    /**
     * AI 填充全部「缺失详情」书籍（仅补空字段）。
     * GET /book/aiFillIncomplete
     */
    public function aiFillIncomplete(): Response
    {
        $ids = BookDao::getInstance()->listIncompleteIds();
        if ($ids === []) {
            return Response::asJson(['code' => 200, 'msg' => '没有缺失详情的书籍']);
        }

        $key = 'AI填充_incomplete_' . substr(md5(implode(',', $ids)), 8, 8);
        $this->queueTask($key, new AiIdentifyTask($ids, true));

        return Response::asJson([
            'code' => 200,
            'msg'  => '已提交后台 AI 填充任务（' . count($ids) . ' 本缺失详情），可在任务面板查看进度',
            'data' => ['count' => count($ids)],
        ]);
    }

    /**
     * AI 分类：让助手自动判断分类和标签并直接写库，支持单本/批量。
     * GET /book/aiClassify?ids=[1,2,3]
     */
    public function aiClassify(): Response
    {
        $ids = $this->parseIds((string)$this->request->get('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $key = 'AI分类_' . substr(md5(implode(',', $ids)), 8, 8);
        $this->queueTask($key, new AiClassifyTask($ids));

        return Response::asJson([
            'code' => 200,
            'msg'  => '已提交后台 AI 分类任务（' . count($ids) . ' 本），可在任务面板查看进度',
        ]);
    }

    /**
     * 整理源文件预览：按分类分子目录 + 重命名，不改远端。
     * POST /book/organizePreview  ids=json array
     */
    public function organizePreview(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $dao = BookDao::getInstance();
        $books = $dao->getByIds($ids);
        if ($books === []) {
            return Response::asJson(['code' => 400, 'msg' => '未找到书籍']);
        }

        // 占用集合含全库，避免预览与未选中书籍撞名
        $taken = [];
        $bm = BookManager::getInstance();
        foreach ($dao->select()->commit() as $b) {
            $rel = $bm->normalizeBookPath($b->filename);
            if ($rel !== '') {
                $taken[$rel] = true;
            }
        }

        $rows = Organizer::preview($books, $taken);
        $changed = 0;
        foreach ($rows as $row) {
            if ($row['changed']) {
                $changed++;
            }
        }

        return Response::asJson([
            'code' => 200,
            'msg' => 'success',
            'data' => [
                'items' => $rows,
                'changed' => $changed,
                'total' => count($rows),
            ],
        ]);
    }

    /**
     * 整理源文件：入队后台任务。
     * POST /book/organize  ids=json array
     */
    public function organize(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $key = '整理源文件_' . substr(md5(implode(',', $ids)), 8, 8);
        $this->queueTask($key, new OrganizeTask($ids));

        return Response::asJson([
            'code' => 200,
            'msg' => '已提交后台整理任务（' . count($ids) . ' 本），可在任务面板查看进度',
        ]);
    }

    /**
     * 删除书籍
     * POST /book/delete  ids=json array 与/或 filenames=json array
     */
    public function delete(): Response
    {
        $books = $this->resolveBooks();
        if ($books === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $dao = BookDao::getInstance();
        $deleted = 0;
        foreach ($books as $book) {
            BookManager::getInstance()->delete($book->filename);
            if ($dao->deleteById($book->id)) {
                $deleted++;
            }
        }
        $dao->syncBooks();

        return Response::asJson([
            'code' => 200,
            'msg' => "已删除 {$deleted} 本书籍",
            'data' => ['count' => $deleted],
        ]);
    }

    /**
     * 批量更新：把相同字段套到选中的多本书
     * POST /book/batchUpdate  ids=json array, 其余为可编辑字段
     */
    public function batchUpdate(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $data = $this->request->post();
        $dao = BookDao::getInstance();
        $updated = 0;
        foreach ($ids as $id) {
            $book = $dao->getById($id);
            if ($book === null) {
                continue;
            }
            $this->applyEditableFields($book, $data);
            $book->update_at = time() * 1000;
            if ($dao->updateModel($book)) {
                $updated++;
            }
        }
        $dao->syncBooks();

        return Response::asJson([
            'code' => 200,
            'msg' => "已更新 {$updated} 本书籍",
            'data' => ['count' => $updated],
        ]);
    }

    /** 解析 ids 数组参数，过滤为正整数 */
    private function parseIds(string $raw): array
    {
        $ids = json_decode($raw, true);
        if (!is_array($ids)) {
            return [];
        }
        return array_values(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0));
    }

    /**
     * 按 ids 与/或 filenames 解析书籍；KOReader 插件以 filename 为 stable_id。
     * @return BookModel[]
     */
    private function resolveBooks(): array
    {
        $dao = BookDao::getInstance();
        $seen = [];
        $books = [];
        foreach ($this->parseIds((string)$this->request->post('ids', '[]')) as $id) {
            $book = $dao->getById($id);
            if ($book === null || isset($seen[$book->id])) {
                continue;
            }
            $seen[$book->id] = true;
            $books[] = $book;
        }
        $filenames = json_decode((string)$this->request->post('filenames', '[]'), true);
        if (!is_array($filenames)) {
            return $books;
        }
        foreach ($filenames as $filename) {
            $filename = trim((string)$filename);
            if ($filename === '') {
                continue;
            }
            $book = $dao->getByFileName($filename);
            if ($book === null || isset($seen[$book->id])) {
                continue;
            }
            $seen[$book->id] = true;
            $books[] = $book;
        }
        return $books;
    }

    /** 把可编辑字段从请求数据写入书籍模型 */
    private function applyEditableFields(BookModel $book, array $data): void
    {
        $oldFavorite = $book->favorite;
        $editableFields = ['bookName', 'author', 'description', 'category', 'series', 'seriesNum', 'favorite', 'rate', 'coverUrl'];
        foreach ($editableFields as $field) {
            if (isset($data[$field])) {
                $book->$field = Text::parseType($book->$field, $data[$field]);
            }
        }
        // 分类变化时 hidden 跟随目标分类的隐藏状态
        if (isset($data['favorite']) && $book->favorite !== $oldFavorite) {
            BookDao::getInstance()->applyCategoryHidden($book);
        }
        // 标签经 setTags 规范化：「已读」置顶、去重去空
        if (isset($data['category'])) {
            $book->setTags($book->getTags());
        }
        if (!empty($book->coverUrl)) {
            $book->coverUrl = Douban::largeCover($book->coverUrl);
            Context::instance()->cache->set("coverUrl/{$book->coverUrl}", true);
        }
    }

    /**
     * WebDAV同步（预留接口）
     * POST /book/sync
     */
    public function sync(): Response
    {

        BookDao::getInstance()->syncBooks(true);

        return Response::asJson(['code' => 201, 'msg' => '后台同步开始']);

    }

    /**
     * 删除重复书籍（根据书名+作者判断，保留最早导入的）
     * POST /book/removeDuplicates
     */
    public function removeDuplicates(): Response
    {
        // 获取所有书籍
        $allBooks = BookDao::getInstance()->select()->commit();

        // 按 bookName + author 分组
        $groups = [];
        foreach ($allBooks as $book) {
            $key = trim($book->bookName) . '|' . trim($book->author);
            if (!isset($groups[$key])) {
                $groups[$key] = [];
            }
            $groups[$key][] = $book;
        }

        // 找出重复的书籍并删除（保留最早的）
        $deletedCount = 0;
        $deletedBooks = [];

        foreach ($groups as $key => $books) {
            if (count($books) <= 1) {
                continue; // 没有重复，跳过
            }

            // 找出 addTime 最小的（最早导入的）
            $oldest = $books[0];
            foreach ($books as $book) {
                if ($book->addTime < $oldest->addTime) {
                    $oldest = $book;
                }
            }

            // 删除所有不是最老的书籍
            foreach ($books as $book) {
                if ($book->id === $oldest->id) {
                    continue; // 保留最老的
                }

                BookManager::getInstance()->delete($book->filename);
                BookDao::getInstance()->deleteById($book->id);

                $deletedBooks[] = [
                    'id' => $book->id,
                    'bookName' => $book->bookName,
                    'author' => $book->author,
                    'addTime' => $book->addTime
                ];
                $deletedCount++;
            }
        }

        BookDao::getInstance()->syncBooks();

        return Response::asJson([
            'code' => 200,
            'msg' => $deletedCount > 0 ? "已删除 {$deletedCount} 本重复书籍" : '未发现重复书籍',
            'data' => [
                'deletedCount' => $deletedCount,
                'deletedBooks' => $deletedBooks
            ]
        ]);
    }

    /**
     * 清理作者名中国籍前缀：`[日]` `(英)` `（美）` `【法】`。
     * POST /book/cleanAuthors  ids=json array（可选；空则处理全库）
     */
    public function cleanAuthors(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        $dao = BookDao::getInstance();
        if ($ids === []) {
            $books = $dao->select()->commit();
        } else {
            $books = [];
            foreach ($ids as $id) {
                $book = $dao->getById($id);
                if ($book !== null) {
                    $books[] = $book;
                }
            }
        }

        $updated = 0;
        $samples = [];
        foreach ($books as $book) {
            $before = (string)$book->author;
            $after = MetaHit::cleanAuthor($before);
            if ($after === $before) {
                continue;
            }
            $book->author = $after;
            $book->update_at = time() * 1000;
            if (!$dao->updateModel($book)) {
                continue;
            }
            $updated++;
            if (count($samples) < 20) {
                $samples[] = [
                    'id' => (int)$book->id,
                    'bookName' => (string)$book->bookName,
                    'before' => $before,
                    'after' => $after,
                ];
            }
        }

        if ($updated > 0) {
            $dao->syncBooks();
        }

        $scope = $ids === [] ? '全库' : ('选中的 ' . count($books) . ' 本');
        return Response::asJson([
            'code' => 200,
            'msg' => $updated > 0
                ? "已清理 {$scope} 中 {$updated} 本的作者国籍前缀"
                : ($ids === [] ? '全库作者名无需清理' : '选中书籍的作者名无需清理'),
            'data' => [
                'updated' => $updated,
                'samples' => $samples,
            ],
        ]);
    }

    /**
     * 刮削封面
     */
    public function scrapeCover(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        if ($ids === []) {
            return Response::asJson(['code' => 400, 'msg' => '请选择书籍']);
        }

        $key = '封面刮削_' . substr(md5(implode(',', $ids)), 8, 8);
        $this->queueTask($key, new CoverScrapeTask($ids));

        return Response::asJson([
            'code' => 200,
            'msg'  => '已提交后台封面刮削任务（' . count($ids) . ' 本），可在任务面板查看进度',
        ]);
    }

    /**
     * 从文档元数据同步单本封面（同步执行）
     */
    public function syncCover(): Response
    {
        $ids = $this->parseIds((string)$this->request->post('ids', '[]'));
        $book = count($ids) === 1 ? BookDao::getInstance()->getById($ids[0]) : null;
        if ($book === null) {
            return Response::asJson(['code' => 400, 'msg' => '书籍不存在']);
        }

        $result = CoverScrapeTask::syncFromDocument($book);
        if ($result['error'] !== null) {
            return Response::asJson(['code' => 500, 'msg' => $result['error']]);
        }
        if ($result['changes'] === []) {
            return Response::asJson(['code' => 200, 'msg' => '文档元数据与当前信息一致，无需更新', 'data' => ['changes' => []]]);
        }
        BookDao::getInstance()->syncBooks();
        return Response::asJson([
            'code' => 200,
            'msg' => '已同步：' . implode('；', $result['changes']),
            'data' => ['changes' => $result['changes']],
        ]);
    }

    /** 用户触发的一次性后台任务：空 cron ≈ 10 秒后执行（勿用 after()，会绑死日历分钟、易漏跑） */
    private function queueTask(string $name, TaskerAbstract $task): void
    {
        TaskerManager::del($name);
        TaskerManager::add('', $task, $name);
    }

}
