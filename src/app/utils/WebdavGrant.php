<?php

declare(strict_types=1);

namespace app\utils;

/**
 * 把 WebDAV 直连参数封成 AES-256-GCM 信封。
 *
 * 密钥 = HMAC-SHA256(key="moon-webdav/v1", msg=小写 Bearer token)。
 * IV 12 字节，标签 16 字节接在密文后面，无 AAD。
 * 月读客户端用 crypto.gcm 解；解不开就回退 /index/book/file。
 */
final class WebdavGrant
{
    public static function key(string $token): string
    {
        return hash_hmac('sha256', strtolower($token), 'moon-webdav/v1', true);
    }

    /**
     * @param array{url:string,username:string,password:string,path:string} $payload
     * @return array{v:int,iv:string,data:string}|null
     */
    public static function seal(string $token, array $payload): ?array
    {
        $plain = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($plain)) {
            return null;
        }
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', self::key($token), OPENSSL_RAW_DATA, $iv, $tag, '');
        if (!is_string($ct) || !is_string($tag) || strlen($tag) !== 16) {
            return null;
        }
        return [
            'v' => 1,
            'iv' => base64_encode($iv),
            'data' => base64_encode($ct . $tag),
        ];
    }
}
