<?php
declare(strict_types=1);

namespace App\Helpers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtHelper
{
    private string $secret;
    private string $issuer;
    private int $expireMinutes;

    public function __construct(array $config)
    {
        $this->secret        = (string)($config['secret'] ?? '');
        $this->issuer        = (string)($config['issuer'] ?? 'app');
        $this->expireMinutes = (int)($config['expire_minutes'] ?? 60);
    }

    public function generateToken(array $payloadExtra = []): string
    {
        $now = time();
        $exp = $now + ($this->expireMinutes * 60);

        $payload = array_merge([
            'iss' => $this->issuer,
            'iat' => $now,
            'exp' => $exp
        ], $payloadExtra);

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function validateToken(string $jwt)
    {
        return JWT::decode($jwt, new Key($this->secret, 'HS256'));
    }

    public static function getTokenFromHeader(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!$header) {
            return null;
        }

        if (stripos($header, 'Bearer ') === 0) {
            return trim(substr($header, 7));
        }

        return null;
    }
}
