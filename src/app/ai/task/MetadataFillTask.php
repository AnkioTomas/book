<?php

declare(strict_types=1);

namespace app\ai\task;

use app\ai\agent\BookAssistantAgent;
use app\utils\BookOrganizer\Volume;
use app\utils\Douban;
use app\utils\meta\MetaHit;
use nova\plugin\ai\agent\Agent;
use nova\plugin\ai\task\AiTask;

/**
 * 元数据填充任务：给定书名/作者，补全全部元数据（描述、出版信息、封面、评分、分类、标签）。
 */
class MetadataFillTask extends AiTask
{
    private const array ALLOW = [
        'bookName', 'author', 'description', 'publisher', 'publishYear',
        'isbn', 'pages', 'price', 'coverUrl', 'rate', 'favorite', 'category',
    ];

    /** 图书分类固定枚举 */
    public const array CATEGORIES = [
        '计算机', '数学', '自然科学', '工程技术', '医学', '经济', '管理',
        '法律', '政治', '历史', '哲学', '心理学', '文学', '艺术', '语言学习',
        '教育', '生活', '传记', '儿童', '漫画', '杂志', '工具书', '其他',
    ];

    private const array TOOL_LABELS = [
        'search_meta'     => '检索元数据源',
        'get_book'        => '读取本地书籍',
        'list_books'      => '检索本地藏书',
        'list_categories' => '读取分类体系',
        'list_tags'       => '读取标签体系',
        'list_series'     => '读取系列体系',
    ];

    protected function agent(): Agent
    {
        return BookAssistantAgent::getInstance();
    }

    protected function allowedFields(): array
    {
        return self::ALLOW;
    }

    protected function toolLabels(): array
    {
        return self::TOOL_LABELS;
    }

    protected function postProcess(array $out): array
    {
        if (isset($out['favorite']) && !in_array($out['favorite'], self::CATEGORIES, true)) {
            unset($out['favorite']);
        }
        if (isset($out['author'])) {
            $out['author'] = MetaHit::cleanAuthor((string)$out['author']);
        }
        if (!empty($out['coverUrl'])) {
            $out['coverUrl'] = Douban::largeCover((string)$out['coverUrl']);
        }
        if (isset($out['rate']) && $out['rate'] !== '') {
            $rate = (float)$out['rate'];
            // 豆瓣/微信读书多为十分制；若模型误把十分制原样写入，先 ÷2 再钳到 0-5
            if ($rate > 5) {
                $rate = (int)floor($rate / 2);
            }
            $out['rate'] = (string)max(0, min(5, (int)round($rate)));
        }
        return $out;
    }

    protected function summarize(array $out): string
    {
        $parts = [];
        if (isset($out['bookName'])) {
            $parts[] = '《' . $out['bookName'] . '》';
        }
        if (isset($out['author'])) {
            $parts[] = $out['author'];
        }
        if (isset($out['favorite'])) {
            $parts[] = '分类:' . $out['favorite'];
        }
        if (isset($out['rate'])) {
            $parts[] = '评分:' . $out['rate'];
        }
        return $parts === [] ? '已获取元数据' : implode(' / ', $parts);
    }

    /** @return array<string, mixed>|null */
    public function fill(string $bookName, string $author = '', ?callable $onProgress = null, string $filename = ''): ?array
    {
        if ($bookName === '') {
            return null;
        }

        $volume = Volume::extract($bookName) ?? ($filename !== '' ? Volume::extract(pathinfo($filename, PATHINFO_FILENAME)) : null);

        $prompt = "请为下面这本书检索并挑选最准确的元数据：\n"
            . "书名：{$bookName}\n"
            . ($author !== '' ? "作者：{$author}\n" : '')
            . ($filename !== '' ? "文件名：" . basename($filename) . "\n" : '')
            . ($volume !== null
                ? "注意：这是多卷书中的一卷（分卷标记：{$volume}）。只能选择分卷完全一致的候选（如「（中）」不能选「（上）」或「（下）」），"
                    . "输出的 bookName 必须保留该分卷标记；找不到同卷候选时宁可只填能确定的字段。\n"
                : '')
            . "输入书名/文件名可能不规范（缺字、错字、带广告后缀、卷标混乱、繁简混用等）。检索时可用合理简化/纠错后的关键词；"
            . "输出的 bookName 必须写成该源里最规范的正式书名，不要原样照抄不准的输入（分卷标记仍须与本卷一致）。"
            . "若该书不是系列/多卷作品，bookName 不要带 1/2/3、（一）（二）、上中下等序号或卷标；输入里多出来的序号应去掉。"
            . "只有确认是系列或分卷时，才保留与本卷一致的正式卷标。"
            . "用 search_meta 只选一个最合适的源检索（出版书用豆瓣或微信读书，网文用晋江/起点/番茄等）。"
            . "同一源返回的候选里挑最匹配的一条（优先书名+作者一致）；关键字段够用就立刻输出 JSON，禁止再调用 search_meta 换源或重搜。"
            . "只有该源无结果或明显不对时，才允许再换一个源；禁止自己抓网页。"
            . "最终只输出一个 JSON 对象，不要任何额外文字、解释或 Markdown 代码块，字段为："
            . "bookName(正式书名，已纠错/规范化), author(作者名，不要带[日]/[美]等国籍标记), description(简介), publisher(出版社), publishYear(出版年), "
            . "isbn, pages(页数), price(价格), coverUrl(封面图URL), "
            . "rate(本系统五星评分，整数，最低0最高5，满分只有5分；豆瓣与微信读书对外多为十分制，必须先÷2再取整写入，禁止直接写原始分), "
            . "favorite(图书分类，必须从以下固定分类中选且只能选一个：" . implode('/', self::CATEGORIES) . "), "
            . "category(标签，多个用换行符\\n分隔，例如 科幻\\n经典；不要包含「已读」等阅读状态)。"
            . "请根据书籍内容自动判断分类与标签。未知字段填空字符串。";

        return $this->execute($prompt, $onProgress);
    }
}
