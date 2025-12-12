<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Helpers\JwtHelper;
use App\Services\DatajudService;
use App\Services\ResumoCacheService;
use App\Services\AiService;

class ProcessoController
{
    private JwtHelper $jwtHelper;
    private DatajudService $datajud;
    private AiService $ai;
    private ResumoCacheService $cacheService;

    public function __construct(
        JwtHelper $jwtHelper,
        DatajudService $datajud,
        AiService $ai,
        ResumoCacheService $cacheService
    ) {
        $this->jwtHelper     = $jwtHelper;
        $this->datajud       = $datajud;
        $this->ai            = $ai;
        $this->cacheService  = $cacheService;
    }

    private function requireAuth(): void
    {
        $token = JwtHelper::getTokenFromHeader();
        if (!$token) {
            Response::error('Token ausente', 401, 'AUTH_001');
        }

        try {
            $this->jwtHelper->validateToken($token);
        } catch (\Throwable $e) {
            Response::error('Token inválido', 401, 'AUTH_002');
        }
    }

    public function endpoint(): void
    {
        $this->requireAuth();

        $numero = $_GET['numero'] ?? null;
        if (!$numero) {
            Response::error('Parâmetro "numero" (CNJ) é obrigatório', 400, 'ENDPOINT_001');
        }

        $endpoint = $this->datajud->getEndpointForCNJ($numero);
        if (!$endpoint) {
            Response::error('Não foi possível determinar o endpoint para o número informado', 400, 'ENDPOINT_002');
        }

        Response::json([
            'numero'   => $numero,
            'endpoint' => $endpoint
        ]);
    }

    public function consultar(): void
    {
        $this->requireAuth();

        $numero = $_GET['numero'] ?? null;
        if (!$numero) {
            Response::error('Parâmetro "numero" é obrigatório', 400, 'CONSULTAR_001');
        }

        $result = $this->datajud->consultarProcesso($numero);
        if (!$result) {
            Response::error('Não foi possível consultar o DataJud', 502, 'CONSULTAR_002');
        }

        $resumo = $this->datajud->resumir($result);

        $principal = $resumo['principal'] ?? null;
        if (!$principal) {
            Response::error('Não foi possível identificar o processo', 422, 'CONSULTAR_003');
        }

        $ultimaAtualizacao = $principal['ultima_atualizacao'] ?? null;
        $numeroCNJ = $principal['numero'];

        $cache = $this->cacheService->buscar($numeroCNJ);

        if ($cache && $cache['ultima_atualizacao'] === $ultimaAtualizacao) {
            $resumoAI = $cache['resumo_ai'];
        } else {
            $resumoAI = $this->ai->resumirProcesso($principal);

            $this->cacheService->salvar(
                $numeroCNJ,
                $ultimaAtualizacao,
                $resumoAI
            );
        }

        Response::json([
            'numero'       => $numero,
            'resumo'       => $resumo,
            'resumo_ai'    => $resumoAI,
            'datajud_raw'  => $result
        ]);
    }
}
