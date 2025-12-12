<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\ProcessoController;
use App\Helpers\JwtHelper;
use App\Services\DatajudService;
use App\Services\AiService;
use App\Services\ResumoCacheService;

class Router
{
    public static function handle(): void
    {
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        $prefix = '/consulta-publica/api/v1';

        $path = (strpos($rawPath, $prefix) === 0)
            ? substr($rawPath, strlen($prefix))
            : $rawPath;

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $jwtConfig = require __DIR__ . '/../../config/jwt.php';
        $jwtHelper = new JwtHelper($jwtConfig);

        if ($method === 'GET' && (strpos($path, '/docs') === 0 || $path === '/docs' || $path === '/docs/')) {
            $requested = $path === '/docs' || $path === '/docs/' ? '/index.html' : substr($path, strlen('/docs'));
            $requested = $requested === '' ? '/index.html' : $requested;
            $docsDir = realpath(__DIR__ . '/../../docs');
            if ($docsDir === false) {
                Response::json(['error' => 'Docs não disponíveis'], 404);
                return;
            }

            $candidate = realpath($docsDir . $requested);
            if ($candidate && strpos($candidate, $docsDir) === 0 && is_file($candidate)) {
                $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
                switch ($ext) {
                    case 'html': $mime = 'text/html; charset=utf-8'; break;
                    case 'yaml':
                    case 'yml': $mime = 'application/x-yaml; charset=utf-8'; break;
                    case 'json': $mime = 'application/json; charset=utf-8'; break;
                    case 'css': $mime = 'text/css; charset=utf-8'; break;
                    case 'js': $mime = 'application/javascript; charset=utf-8'; break;
                    case 'png': $mime = 'image/png'; break;
                    case 'jpg':
                    case 'jpeg': $mime = 'image/jpeg'; break;
                    case 'svg': $mime = 'image/svg+xml; charset=utf-8'; break;
                    default: $mime = 'application/octet-stream';
                }

                header('Content-Type: ' . $mime);
                header('Content-Length: ' . filesize($candidate));
                readfile($candidate);
                exit;
            }

            Response::json(['error' => 'Documento não encontrado'], 404);
            return;
        }

        if ($path === '/auth/login' && $method === 'POST') {
            (new AuthController($jwtHelper))->login();
            return;
        }

        if ($path === '/processos/endpoint' && $method === 'GET') {
            $datajud = new DatajudService();
            $ai = new AiService();
            $cache = new ResumoCacheService();

            (new ProcessoController($jwtHelper, $datajud, $ai, $cache))->endpoint();
            return;
        }

        if ($path === '/processos/consultar' && $method === 'GET') {
            $datajud = new DatajudService();
            $ai = new AiService();
            $cache = new ResumoCacheService();

            (new ProcessoController($jwtHelper, $datajud, $ai, $cache))->consultar();
            return;
        }

        Response::json(['error' => 'Rota não encontrada'], 404);
    }
}
