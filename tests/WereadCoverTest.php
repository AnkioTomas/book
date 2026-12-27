<?php

declare(strict_types=1);

/**
 * 微信读书封面地址换成大图前缀，不访问网络。
 * 运行：php tests/WereadCoverTest.php
 */

spl_autoload_register(static function (string $class): void {
    $roots = [
        'app\\' => dirname(__DIR__) . '/src/app/',
        'nova\\framework\\' => dirname(__DIR__) . '/src/nova/framework/',
    ];
    foreach ($roots as $prefix => $root) {
        if (str_starts_with($class, $prefix)) {
            $file = $root . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});
require dirname(__DIR__) . '/src/app/utils/WereadSearch.php';

use app\utils\WereadSearch;

$fail = 0;
$eq = static function (string $expected, string $actual, string $msg) use (&$fail): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL {$msg}\n  expected {$expected}\n  actual   {$actual}\n");
        $fail++;
        return;
    }
    echo "ok {$msg}\n";
};

$eq(
    'https://wfqqreader-1252317822.image.myqcloud.com/cover/415/814415/x_814415.jpg',
    WereadSearch::hdCoverUrl('https://wfqqreader-1252317822.image.myqcloud.com/cover/415/814415/s_814415.jpg', false),
    'myqcloud 的 s_ 换成 x_'
);
$eq(
    'https://wfqqreader-1252317822.image.myqcloud.com/cover/611/40542611/x_40542611.jpg',
    WereadSearch::hdCoverUrl('https://wfqqreader-1252317822.image.myqcloud.com/cover/611/40542611/t9_40542611.jpg', false),
    'myqcloud 的 t9_ 换成 x_'
);
$eq(
    'https://wfqqreader-1252317822.image.myqcloud.com/cover/415/814415/x_814415.jpg',
    WereadSearch::hdCoverUrl('https://wfqqreader-1252317822.image.myqcloud.com/cover/415/814415/x_814415.jpg', false),
    '已经是 x_ 的保持不动'
);
$eq(
    'https://cdn.weread.qq.com/weread/cover/80/yuewen_695233/t9_yuewen_6952331784884457.jpg',
    WereadSearch::hdCoverUrl('https://cdn.weread.qq.com/weread/cover/80/yuewen_695233/s_yuewen_6952331784884457.jpg', false),
    '旧 CDN 的 s_ 仍换成 t9_'
);
$eq(
    'https://img1.doubanio.com/view/subject/s/public/s123.jpg',
    WereadSearch::hdCoverUrl('https://img1.doubanio.com/view/subject/s/public/s123.jpg', false),
    '非微信读书地址不改'
);

exit($fail === 0 ? 0 : 1);
