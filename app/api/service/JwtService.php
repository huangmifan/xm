<?php

namespace app\api\service;

use think\facade\Cache;

class JwtService
{
    private static $key = 'computing_power_platform_jwt_secret_key';
    private static $algorithm = 'HS256';

    public static function generateToken($userId)
    {
        $header = [
            'typ' => 'JWT',
            'alg' => self::$algorithm
        ];

        $payload = [
            'user_id' => $userId,
            'iat' => time(),
            'exp' => time() + 7 * 24 * 3600 // 7天过期
        ];

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, self::$key, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        $token = $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;

        // 缓存token
        Cache::set('jwt_token_' . $userId, $token, 7 * 24 * 3600);

        return $token;
    }

    public static function verifyToken($token)
    {
        if (empty($token)) {
            return false;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }

        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;

        $header = json_decode(self::base64UrlDecode($headerEncoded), true);
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        if (!$header || !$payload) {
            return false;
        }

        // 验证算法
        if ($header['alg'] !== self::$algorithm) {
            return false;
        }

        // 验证签名
        $expectedSignature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, self::$key, true);
        $actualSignature = self::base64UrlDecode($signatureEncoded);

        if (!hash_equals($expectedSignature, $actualSignature)) {
            return false;
        }

        // 检查是否过期
        if ($payload['exp'] < time()) {
            return false;
        }

        // 检查缓存中的token是否匹配（用于退出登录）
        $cachedToken = Cache::get('jwt_token_' . $payload['user_id']);
        if ($cachedToken !== $token) {
            return false;
        }

        return $payload;
    }

    public static function revokeToken($userId)
    {
        return Cache::delete('jwt_token_' . $userId);
    }

    private static function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode($data)
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
}