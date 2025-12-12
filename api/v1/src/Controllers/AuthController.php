<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\JwtHelper;

class AuthController
{
    private JwtHelper $jwt;

    public function __construct(JwtHelper $jwt)
    {
        $this->jwt = $jwt;
    }

    public function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $user = $body['user'] ?? null;
        $pass = $body['pass'] ?? null;

        if (!$user || !$pass) {
            Response::json(['error' => 'Usuário e senha são obrigatórios'], 400);
        }

        if ($user !== 'admin' || $pass !== '123456') {
            Response::json(['error' => 'Credenciais inválidas'], 401);
        }

        $token = $this->jwt->generateToken([
            'sub'  => $user,
            'role' => 'admin'
        ]);

        Response::json([
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'expires_in'   => 60 * 60
        ]);
    }
}
