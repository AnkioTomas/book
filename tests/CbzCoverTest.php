<?php

declare(strict_types=1);

/**
 * CBZ 封面：自然排序后的第一张图，跳过 __MACOSX 和点文件。
 * 运行：php tests/CbzCoverTest.php
 */

require dirname(__DIR__) . '/src/app/utils/BookOrganizer/EbookMeta.php';

use app\utils\BookOrganizer\EbookMeta;

$fail = 0;
$eq = static function (string $expected, string $actual, string $msg) use (&$fail): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL {$msg}\n  expected {$expected}\n  actual   {$actual}\n");
        $fail++;
        return;
    }
    echo "ok {$msg}\n";
};

$dir = sys_get_temp_dir() . '/cbz-cover-' . getmypid();
mkdir($dir);
$cbz = $dir . '/comic.cbz';
$cover = $dir . '/cover.bin';

$zip = new ZipArchive();
$zip->open($cbz, ZipArchive::CREATE);
$zip->addFromString('__MACOSX/._page 1.jpg', 'junk');
$zip->addFromString('.hidden.jpg', "\xFF\xD8\xFF hidden");
$zip->addFromString('pages/page 10.jpg', "\xFF\xD8\xFF page10");
$zip->addFromString('pages/page 2.jpg', "\xFF\xD8\xFF page2");
$zip->close();

$ok = EbookMeta::extractCover($cbz, $cover, '漫画/某书.cbz');
$eq('1', $ok ? '1' : '0', 'extractCover returns true');
$eq("\xFF\xD8\xFF page2", (string)file_get_contents($cover), 'natural order picks page 2 over page 10');

$epub = $dir . '/book.epub';
file_put_contents($epub, "PK\x03\x04not-a-cbz");
$okEpub = EbookMeta::extractCover($epub, $cover, '书.epub');
$eq('0', $okEpub ? '1' : '0', 'epub zip is not treated as cbz');

unlink($cbz);
unlink($cover);
unlink($epub);
rmdir($dir);

exit($fail === 0 ? 0 : 1);
