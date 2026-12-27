<?php

declare(strict_types=1);

namespace app\database\dao;

use app\database\model\BookModel;
use app\task\SyncTask;
use nova\plugin\corn\schedule\TaskerManager;
use nova\plugin\corn\schedule\TaskerTime;
use nova\plugin\orm\object\Dao;
use nova\plugin\orm\object\Field;

use function nova\plugin\task\go;

class BookDao extends Dao
{
    /**
     * 分页查询书籍列表，支持搜索和筛选
     * @param  int    $page     页码
     * @param  int    $limit    每页数量
     * @param  string $search   搜索关键词（书名、作者）
     * @param  string $series   系列筛选
     * @param  string $category 标签筛选（category 字段）
     * @param  string $favorite 分类筛选（favorite）；empty=无分类；incomplete=缺失详情；unorganized=根目录文件
     * @param  string $finished 已读筛选：1=已读，0=没读完，reading=在读（有进度），new=未读（没进度）
     * @param  string $author   作者筛选（精确匹配）
     * @param  string $sort     recent=最近阅读，name=书名，author=作者，progress=阅读进度；其余按入库时间（选了系列则按系列编号）
     * @return array  ['total' => int, 'list' => BookModel[]]
     */
    public function getList(int $page = 1, int $limit = 20, string $search = '', string $series = '', string $category = '', string $favorite = '', string $finished = '', string $author = '', string $sort = ''): array
    {
        $where = [];

        $orderBy = "addTime";
        // 搜索：书名或作者
        if (!empty($search)) {
            $where[] = "(bookName LIKE '%:search%' OR author LIKE '%:search%')";
            $where[':search'] = $search;
        }

        // 筛选：系列
        if (!empty($series)) {
            $where['series'] = $series;
            $orderBy = "seriesNum";
        }

        // 筛选：标签（模糊匹配）
        if (!empty($category)) {
            $where[] = "category LIKE '%:category%'";
            $where[':category'] = $category;
        }

        // 筛选：分类（favorite）；empty=无分类；incomplete=缺失详情；unorganized=根目录文件
        if ($favorite === 'incomplete') {
            $where[] = BookModel::incompleteWhereSql();
        } elseif ($favorite === 'unorganized') {
            $where[] = "filename <> '' AND filename NOT LIKE '%/%'";
        } elseif ($favorite !== '') {
            if ($favorite === 'empty') {
                $favorite = '';
            }
            $where['favorite'] = $favorite;
        }

        // 隐藏：未指定具体分类时排除 hidden=1 的书（直接进入该分类仍可见）
        if (!isset($where['favorite']) || $where['favorite'] === '') {
            $where[] = "IFNULL(hidden, 0) = 0";
        }

        // 筛选：作者
        if ($author !== '') {
            $where['author'] = $author;
        }

        // 筛选：已读（标签行「已读」）
        $read = "CONCAT(CHAR(10), IFNULL(category, ''), CHAR(10)) LIKE CONCAT('%', CHAR(10), '已读', CHAR(10), '%')";
        if ($finished === '1') {
            $where[] = $read;
        } elseif (in_array($finished, ['0', 'reading', 'new'], true)) {
            $where[] = "NOT ($read)";
        }

        // 在读 / 未读再看进度。空数组拼不出合法的 IN ()，用空文件名占位
        if ($finished === 'reading' || $finished === 'new') {
            $where[] = 'filename ' . ($finished === 'new' ? 'NOT ' : '') . 'IN (:started)';
            $where[':started'] = array_keys(ReadingProgressDao::getInstance()->getStarted()) ?: [''];
        }

        // 进度在另一张表，中文要按拼音排，SQL 都做不到：取出排序要用的列，在内存里排
        $progress = $sort === '' ? [] : ReadingProgressDao::getInstance()->getStarted();
        // GB18030 的常用汉字按拼音编码
        $pinyin = static fn (string $text): string => mb_convert_encoding(mb_strtolower($text), 'GB18030');
        $sortKey = match ($sort) {
            'recent' => static fn (BookModel $b) => -($progress[$b->filename]->timestamp ?? 0),
            'name' => static fn (BookModel $b) => $pinyin($b->bookName),
            'author' => static fn (BookModel $b) => [$b->author === '', $pinyin($b->author), $pinyin($b->bookName)],
            'progress' => static fn (BookModel $b) => $b->hasFinishedTag() ? -100 : -($progress[$b->filename]->percent ?? 0),
            default => null,
        };

        if ($sortKey === null) {
            $result = $this->getAll([], $where, $page, $limit, $orderBy);
            return [
                'total' => $result['total'],
                'list' => $result['data']
            ];
        }

        // usort 是稳定排序，键相同的书保持入库时间倒序
        $books = $this->select('id', 'filename', 'bookName', 'author', 'category')
            ->where($where)
            ->orderBy('addTime', 'DESC')
            ->commit();
        usort($books, static fn (BookModel $a, BookModel $b) => $sortKey($a) <=> $sortKey($b));

        return [
            'total' => count($books),
            'list' => $this->getByIds(array_column(array_slice($books, ($page - 1) * $limit, $limit), 'id')),
        ];
    }

    /**
     * 根据ID获取书籍
     */
    public function getById(int $id): ?BookModel
    {
        return $this->find(null, ['id' => $id]);
    }

    /**
     * 按 id 批量查询，顺序与入参一致；不存在的 id 跳过。
     *
     * @param  int[]       $ids
     * @return BookModel[]
     */
    public function getByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id) => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        $rows = $this->select()
            ->where(['id in (:ids)', ':ids' => implode(',', $ids)])
            ->commit();

        $byId = [];
        foreach ($rows as $book) {
            $byId[(int)$book->id] = $book;
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }
        return $ordered;
    }

    /**
     * 按 $addTimes 批量查询，减少循环中的 N+1 数据库请求。
     *
     * @param  int[]       $addTimes
     * @return BookModel[]
     */
    public function getByAddTime(array $addTimes): array
    {
        $in = implode(',', $addTimes);
        return $this->select()
            ->where(['addTime in (:addTime)', ':addTime' => $in])
            ->commit();
    }

    /**
     * 删除书籍
     */
    public function deleteById(int $id): bool
    {
        $this->delete()->where(['id' => $id])->commit();
        return true;
    }

    /**
     * 获取所有系列名称（去重）
     */
    public function getSeriesNames(): array
    {
        $result = $this->select('series')
                       ->where(['series <> ""'])
                       ->groupBy('series')
                       ->commit(object: false);

        // GROUP BY已经保证唯一性，直接提取列值
        return array_column($result, 'series');
    }

    /**
     * 获取所有标签（去重）。「已读」固定排在第一位，其余按原出现顺序。
     */
    public function getTags(): array
    {
        $result = $this->select(new Field('category'))
                       ->where(['category != ""'])
                       ->commit(object: false);

        // 不用标签做数组键。纯数字标签当键会被收成 int，strict 下 rawurlencode 直接炸。
        $list = [];
        $hasFinished = false;
        foreach ($result as $row) {
            $parts = preg_split('/[\n\s]+/', trim($row['category']));
            foreach ($parts as $part) {
                $clean = trim($part);
                if ($clean === '' || in_array($clean, $list, true)) {
                    continue;
                }
                if ($clean === BookModel::TAG_FINISHED) {
                    $hasFinished = true;
                    continue;
                }
                $list[] = $clean;
            }
        }
        if ($hasFinished) {
            array_unshift($list, BookModel::TAG_FINISHED);
        }
        return $list;
    }

    /**
     * 缺失详情的书籍 id 列表（作者/描述/分类/标签任一为空；封面不计）。
     *
     * @return int[]
     */
    public function listIncompleteIds(): array
    {
        $rows = $this->select('id')
            ->where([BookModel::incompleteWhereSql()])
            ->commit(object: false);
        return array_map('intval', array_column($rows, 'id'));
    }

    /**
     * 获取所有分类（去重）
     */
    public function getCategories(): array
    {
        $result = $this->select('favorite')
                       ->where(['favorite <> ""'])
                       ->groupBy('favorite')
                       ->commit(object: false);

        // GROUP BY已经保证唯一性，直接提取列值
        return array_column($result, 'favorite');
    }

    /**
     * 被隐藏的分类名（该分类下存在 hidden=1 的书即视为隐藏）
     * @return string[]
     */
    public function getHiddenCategories(): array
    {
        $result = $this->select('favorite')
                       ->where(['favorite <> ""', 'hidden = 1'])
                       ->groupBy('favorite')
                       ->commit(object: false);
        return array_column($result, 'favorite');
    }

    public function isCategoryHidden(string $favorite): bool
    {
        return $favorite !== '' && $this->exists(['favorite' => $favorite, 'hidden' => 1]);
    }

    /** 隐藏 / 取消隐藏整个分类：批量写该分类所有书的 hidden 标记 */
    public function setCategoryHidden(string $favorite, bool $hidden): void
    {
        if ($favorite === '') {
            return;
        }
        $this->update()->where(['favorite' => $favorite])->set(['hidden' => $hidden ? 1 : 0])->commit();
    }

    /** 书籍分类变化后，hidden 跟随目标分类的隐藏状态（移入隐藏分类即隐藏，移出即显示） */
    public function applyCategoryHidden(BookModel $book): void
    {
        $book->hidden = $this->isCategoryHidden($book->favorite) ? 1 : 0;
    }

    /**
     * 获取所有作者（去重）
     */
    public function getAuthors(): array
    {
        $result = $this->select('author')
                       ->where(['author <> ""'])
                       ->groupBy('author')
                       ->commit(object: false);

        return array_column($result, 'author');
    }

    public function getByFileName(string $filename): ?BookModel
    {
        return $this->find(null, ['filename' => $filename]);
    }

    /**
     * 按 basename 找书（子目录下的书用纯文件名也能命中）。
     * 多条同名时取路径最短的一条。
     */
    public function getByBasename(string $basename): ?BookModel
    {
        $basename = basename(str_replace('\\', '/', trim($basename)));
        if ($basename === '') {
            return null;
        }
        /** @var BookModel[] $rows */
        $rows = $this->select()
            ->where(['filename like :fn', ':fn' => '%' . $basename])
            ->commit();
        $best = null;
        foreach ($rows as $row) {
            $fn = str_replace('\\', '/', $row->filename);
            if (basename($fn) !== $basename) {
                continue;
            }
            if ($best === null || strlen($fn) < strlen($best->filename)) {
                $best = $row;
            }
        }
        return $best;
    }

    /**
     * 精确路径优先，否则 basename。
     */
    public function resolveByFilename(string $filename): ?BookModel
    {
        $filename = str_replace('\\', '/', trim($filename));
        $filename = ltrim($filename, '/');
        if ($filename === '') {
            return null;
        }
        return $this->getByFileName($filename) ?? $this->getByBasename($filename);
    }

    /**
     * @param  string[]    $filenames
     * @return BookModel[]
     */
    public function getByFilenames(array $filenames): array
    {
        $filenames = array_values(array_unique(array_filter($filenames, static fn ($f) => $f !== '')));
        if ($filenames === []) {
            return [];
        }
        return $this->select()
            ->where(['filename in (:in)', ':in' => $filenames])
            ->commit();
    }

    /**
     * 进度达到 99% 时自动打上「已读」。已有标签则不动。
     *
     * @param  float          $percent 0–100 刻度（与 ReadingProgressModel::$percent 一致）
     * @param  BookModel|null $book    已加载的书籍，避免重复查询
     * @return BookModel|null 实际写入后的书籍；未变更返回 null
     */
    public function markFinishedByProgress(string $filename, float $percent, ?BookModel $book = null): ?BookModel
    {
        if ($filename === '' || $percent < 99.0) {
            return null;
        }
        $book ??= $this->getByFileName($filename);
        if ($book === null || $book->hasFinishedTag()) {
            return null;
        }
        $book->markFinished(true);
        $book->update_at = time() * 1000;
        if (!$this->updateModel($book)) {
            return null;
        }
        return $book;
    }

    public function syncBooks($force = false): void
    {
        TaskerManager::del("syncBooks");
        if ($force) {
            go("书库同步", function () {
                (new SyncTask())->onStart();
            }, 600);
        } else {
            TaskerManager::add(TaskerTime::after(300), new SyncTask(), "syncBooks");
        }

    }
}
