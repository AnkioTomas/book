<?php

declare(strict_types=1);

namespace app\database\dao;

use app\database\model\ReadingProgressModel;
use nova\plugin\orm\object\Dao;

class ReadingProgressDao extends Dao
{
    public function getByFilename(string $filename): ?ReadingProgressModel
    {
        return $this->find(null, ['filename' => $filename]);
    }

    /**
     * 取自指定毫秒时间戳之后有新阅读的进度（timestamp > $sinceMs）。
     * 供同步任务「本地 → 远端」增量补偿使用。
     *
     * @return ReadingProgressModel[]
     */
    public function getUpdatedSince(int $sinceMs): array
    {
        return $this->select()
            ->where(['timestamp > :ts', ':ts' => $sinceMs])
            ->commit();
    }

    /**
     * @param  string[]               $filenames
     * @return ReadingProgressModel[]
     */
    public function getByFilenames(array $filenames): array
    {
        if (empty($filenames)) {
            return [];
        }
        return $this->select()
            ->where(['filename in (:in)', ':in' => $filenames])
            ->commit();
    }

    /**
     * 最近阅读：按进度 timestamp 倒序。
     *
     * @return ReadingProgressModel[]
     */
    public function getRecent(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        return $this->select()
            ->orderBy('timestamp', 'DESC')
            ->limit($limit)
            ->commit();
    }

    /**
     * 读过的书：文件名 => 进度。
     *
     * @return array<string, ReadingProgressModel>
     */
    public function getStarted(): array
    {
        return array_column($this->select()->where(['percent > 0'])->commit(), null, 'filename');
    }

    public function updateItem(ReadingProgressModel $progress)
    {
        $array = $progress->toArray();
        unset($array['filename']);
        if ($progress->id <= 0) {
            return;
        }
        ReadingProgressDao::getInstance()->update()->where(['filename' => $progress->filename])->set($array)->commit();
    }

    /** 书籍相对路径重命名时同步改进度主键。 */
    public function renameFilename(string $from, string $to): void
    {
        if ($from === '' || $to === '' || $from === $to) {
            return;
        }
        $this->update()->where(['filename' => $from])->set(['filename' => $to])->commit();
    }
}
