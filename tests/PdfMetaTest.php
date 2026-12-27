<?php

declare(strict_types=1);

/**
 * PDF 元数据只取 /Info 对象，不把目录书签的 /Title 当书名。
 * 运行：php tests/PdfMetaTest.php
 */

require dirname(__DIR__) . '/src/app/utils/BookOrganizer/EbookMeta.php';

use app\utils\BookOrganizer\EbookMeta;

$fail = 0;
$pdf = sys_get_temp_dir() . '/pdf-meta-' . getmypid() . '.pdf';
$check = static function (array $expected, string $body, string $msg) use (&$fail, $pdf): void {
    file_put_contents($pdf, "%PDF-1.4\n" . $body);
    $actual = EbookMeta::read($pdf, 'book.pdf');
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL {$msg}\n  expected " . json_encode($expected, JSON_UNESCAPED_UNICODE)
            . "\n  actual   " . json_encode($actual, JSON_UNESCAPED_UNICODE) . "\n");
        $fail++;
        return;
    }
    echo "ok {$msg}\n";
};

$outline = "2 0 obj\n<</Parent 1 0 R/Title(Cover)/Next 3 0 R>>\nendobj\n";
$trailer = "trailer\n<</Root 1 0 R/Info 9 0 R>>\n";

$check(
    ['year' => '2018'],
    $outline . "9 0 obj\n<</CreationDate(D:20181015)>>\nendobj\n" . $trailer,
    '文档信息没有书名时不拿书签顶替'
);
$check(
    ['title' => 'Real Title', 'author' => 'Someone'],
    $outline . "9 0 obj\n<</Title(Real Title)/Author(Someone)>>\nendobj\n" . $trailer,
    '书签排在前面时仍取文档信息里的书名'
);
$check(
    ['title' => 'New'],
    "9 0 obj\n<</Title(Old)>>\nendobj\n" . $trailer . "9 0 obj\n<</Title(New)>>\nendobj\n" . $trailer,
    '增量保存后取最后一份'
);
$check([], $outline, '没有 /Info 时返回空');
$check(
    [],
    "9 0 obj\n<</Title(扫描全能王 2021-04-30 12.15)>>\nendobj\n" . $trailer,
    '扫描软件自动生成的书名不算书名'
);

unlink($pdf);
exit($fail === 0 ? 0 : 1);
