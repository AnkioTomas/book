<?php

declare(strict_types=1);

/**
 * WebDAV 直连信封：密钥、AES-256-GCM 往返，以及和月读客户端共用的固定样本。
 * 运行：php tests/WebdavGrantTest.php
 */

require_once dirname(__DIR__) . '/src/app/utils/WebdavGrant.php';

use app\utils\WebdavGrant;

$assertions = 0;
$fail = static function (string $msg): void {
    fwrite(STDERR, "FAIL: {$msg}\n");
    exit(1);
};
$eq = static function (mixed $expected, mixed $actual, string $msg) use (&$assertions, $fail): void {
    $assertions++;
    if ($expected !== $actual) {
        $fail($msg . "\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true));
    }
};

$token = 'Tok-1';
$key = WebdavGrant::key($token);
$eq(hash_hmac('sha256', 'tok-1', 'moon-webdav/v1', true), $key, '密钥按小写令牌算');
$eq(bin2hex($key), 'b551ad3780fff30d61945183e9971e41efe7290e2383cfe26a91b667c2395ded', '密钥样本');

$plain = '{"url":"https://dav.example/dav","username":"user","password":"secret","path":"Apps/Books/a.epub"}';
$iv = str_repeat("\x11", 12);
$tag = '';
$ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '');
$eq(true, is_string($ct) && strlen($tag) === 16, '固定 IV 能封');
$eq('ERERERERERERERER', base64_encode($iv), '固定 IV');
$eq(
    'ziprG+FM5ykYc7WIK2PosCz2vkYDzSW4Z7I6NHDm6xX+BQKbTbSNSrRx39VxLJwshU2R0ZLpRNbedUThDRVZ8k38RFqD0Y47q7rfE4yWQVtLeYmEvEZkiz9GwSvSFegPrWtWXrFU3L0naTAsCxLFcsq4',
    base64_encode($ct . $tag),
    '和客户端 download_spec 共用的密文'
);
$back = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '');
$eq($plain, $back, '固定样本能解回');

$sealed = WebdavGrant::seal($token, [
    'url' => 'https://dav.example/dav',
    'username' => 'user',
    'password' => 'secret',
    'path' => 'Apps/Books/a.epub',
]);
$eq(true, is_array($sealed) && $sealed['v'] === 1, 'seal 版本');
$raw = base64_decode((string)$sealed['data'], true);
$siv = base64_decode((string)$sealed['iv'], true);
$eq(true, is_string($raw) && strlen($raw) > 16 && is_string($siv) && strlen($siv) === 12, '信封长度');
$stag = substr($raw, -16);
$sct = substr($raw, 0, -16);
$eq($plain, openssl_decrypt($sct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $siv, $stag, ''), '随机 IV 往返');

fwrite(STDOUT, "OK {$assertions}\n");
