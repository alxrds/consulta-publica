<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

try {
	if (file_exists(__DIR__ . '/../.env')) {
		$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
		$dotenv->safeLoad();
		$critical = ['JWT_SECRET', 'JWT_ISSUER', 'JWT_EXPIRE_MINUTES', 'OPENAI_API_KEY'];
		foreach ($critical as $k) {
			if ((getenv($k) === false || getenv($k) === '') && isset($_ENV[$k]) && $_ENV[$k] !== '') {
				putenv($k . '=' . $_ENV[$k]);
				$_SERVER[$k] = $_ENV[$k];
			}
		}
	}
} catch (Throwable $e) {
	error_log('Falha ao carregar .env: ' . $e->getMessage());
}

use App\Core\Router;

Router::handle();
