<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\CNJHelper;
use App\Helpers\DateHelper;

class DatajudService
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/datajud.php';

        $this->apiKey  = $config['api_key']  ?? '';
        $this->baseUrl = rtrim($config['base_url'] ?? '', '/') . '/';

        if ($this->apiKey === '') {
            throw new \RuntimeException('DATAJUD_API_KEY não configurada');
        }

        if ($this->baseUrl === '/') {
            throw new \RuntimeException('BASE_URL do DataJud não configurada');
        }
    }

    public function getEndpointForCNJ(string $numeroCNJ): ?string
    {
        $cnj = CNJHelper::parse($numeroCNJ);
        if (!$cnj) return null;

        $prefix = CNJHelper::getPrefix($cnj);
        if (!$prefix) return null;

        return $this->baseUrl . $prefix . '/_search';
    }

    public function consultarProcesso(string $numeroCNJ): ?array
    {
        $numeroLimpo = preg_replace('/\D/', '', $numeroCNJ);
        $endpoint = $this->getEndpointForCNJ($numeroCNJ);

        if (!$endpoint) {
            return [
                'error'  => 'Prefixo inválido',
                'numero' => $numeroCNJ
            ];
        }

        $payload = [
            'query' => [
                'bool' => [
                    'must' => [
                        ['match' => ['numeroProcesso' => $numeroLimpo]]
                    ]
                ]
            ],
            'size' => 20
        ];

        $headers = [
            'Content-Type: application/json'
        ];
        if (!empty($this->apiKey)) {
            $headers[] = 'Authorization: APIKey ' . $this->apiKey;
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        $response = curl_exec($ch);
        $err      = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = null;
        if (!$err && $response) {
            $decoded = json_decode($response, true);
        }

        if (($httpCode === 401 || $httpCode === 403) && !empty($this->apiKey)) {
            $alternatives = [
                ['Api-Key: ' . $this->apiKey, 'Content-Type: application/json'],
                ['Authorization: Bearer ' . $this->apiKey, 'Content-Type: application/json'],
            ];

            foreach ($alternatives as $altHeaders) {
                $ch2 = curl_init($endpoint);
                curl_setopt_array($ch2, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode($payload),
                    CURLOPT_HTTPHEADER => $altHeaders,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                ]);

                $resp2 = curl_exec($ch2);
                $err2  = curl_error($ch2);
                $code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
                curl_close($ch2);

                if (!$err2 && $resp2 && $code2 >= 200 && $code2 < 400) {
                    return json_decode($resp2, true);
                }
            }
        }

        if ($err || !$response) {
            return ['error' => 'Falha ao consultar DataJud', 'curl_error' => $err, 'http_code' => $httpCode, 'body' => $response ?: null];
        }

        $hits = $decoded['hits']['hits'] ?? [];
        if (empty($hits)) {
            $alternativesPayloads = [
                ['query' => ['term' => ['numeroProcesso' => ['value' => $numeroLimpo]]], 'size' => 20],
                ['query' => ['wildcard' => ['numeroProcesso' => '*' . $numeroLimpo . '*']], 'size' => 20],
            ];

            foreach ($alternativesPayloads as $altPayload) {
                $ch3 = curl_init($endpoint);
                curl_setopt_array($ch3, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode($altPayload),
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                ]);

                $resp3 = curl_exec($ch3);
                $err3  = curl_error($ch3);
                $code3 = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
                curl_close($ch3);

                if (!$err3 && $resp3 && $code3 >= 200 && $code3 < 400) {
                    $dec3 = json_decode($resp3, true);
                    $h3 = $dec3['hits']['hits'] ?? [];
                    if (!empty($h3)) {
                        return $dec3;
                    }
                }
            }
        }

        return $decoded;
    }

    public function resumir(array $data): ?array
    {
        $hits = $data['hits']['hits'] ?? [];
        if (empty($hits)) return null;

        $principal = null;
        $recursos  = [];

        foreach ($hits as $hit) {
            $s = $hit['_source'];
            $grau = $s['grau'] ?? '';

            if (in_array($grau, ['JE', 'G1']) && !$principal) {
                $principal = $s;
            } else {
                $recursos[] = $s;
            }
        }

        if (!$principal) {
            $principal = $hits[0]['_source'];
            $recursos  = array_slice(array_map(fn($h) => $h['_source'], $hits), 1);
        }

        return [
            'principal' => $this->montarResumo($principal),
            'recursos'  => $this->resumirRecursos($recursos)
        ];
    }

    public function ping(): array
    {
        $ch = curl_init($this->baseUrl);
        $hdrs = [];
        if (!empty($this->apiKey)) {
            $hdrs[] = 'Authorization: APIKey ' . $this->apiKey;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => array_merge($hdrs, [
                'Content-Type: application/json',
                'Accept: application/json'
            ]),
        ]);

        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (($code === 403 || $code === 401) && is_string($body) && strpos($body, 'security_exception') !== false) {
            $tryIndices = ['api_publica_trf6', 'api_publica_tjgo', 'api_publica_tjmg'];
            $payload = json_encode(['query' => ['match_all' => (object)[]], 'size' => 1]);

            foreach ($tryIndices as $idx) {
                $url = $this->baseUrl . rtrim($idx, '/') . '/_search';
                $ch2 = curl_init($url);
                $hdrs = [];
                if (!empty($this->apiKey)) $hdrs[] = 'Authorization: APIKey ' . $this->apiKey;
                $hdrs[] = 'Content-Type: application/json';

                curl_setopt_array($ch2, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_HTTPHEADER => $hdrs,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT => 5,
                    CURLOPT_CONNECTTIMEOUT => 5,
                ]);

                $b2 = curl_exec($ch2);
                $err2 = curl_error($ch2);
                $code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
                curl_close($ch2);

                if (!$err2 && is_string($b2) && $code2 >= 200 && $code2 < 400) {
                    return ['ok' => true, 'http_code' => $code2, 'error' => null, 'body' => $b2, 'checked_index' => $idx];
                }
            }
        }

        if ($err) {
            return ['ok' => false, 'http_code' => $code ?: 0, 'error' => $err, 'body' => $body ?: null];
        }

        $ok = ($code >= 200 && $code < 400);
        return ['ok' => $ok, 'http_code' => $code, 'error' => null, 'body' => $body ?: null];
    }

    private function montarResumo(array $src): array
    {
        $mov = $src['movimentos'] ?? [];

        return [
            'numero'             => $src['numeroProcesso'] ?? null,
            'tribunal'           => $src['tribunal'] ?? null,
            'classe'             => $src['classe']['nome'] ?? null,
            'assunto'            => $src['assuntos'][0]['nome'] ?? null,
            'orgao_julgador'     => $src['orgaoJulgador']['nome'] ?? null,
            'data_ajuizamento'   => DateHelper::format($src['dataAjuizamento'] ?? null),
            'ultima_atualizacao' => $this->getUltimaMov($mov),
            'movimentos'         => $this->formatarMovimentos($mov),
            'status_sentenca'    => $this->statusSentenca($mov)
        ];
    }

    private function resumirRecursos(array $recursos): array
    {
        $list = [];

        foreach ($recursos as $r) {
            $mov = $r['movimentos'] ?? [];

            $list[] = [
                'grau'             => $r['grau'] ?? null,
                'orgao_julgador'   => $r['orgaoJulgador']['nome'] ?? null,
                'classe'           => $r['classe']['nome'] ?? null,
                'data_ajuizamento' => DateHelper::format($r['dataAjuizamento'] ?? null),
                'ultima_mov'       => $this->getUltimaMov($mov)
            ];
        }
        return $list;
    }

    private function formatarMovimentos(array $movs): array
    {
        usort($movs, fn($a, $b) => strtotime($b['dataHora']) <=> strtotime($a['dataHora']));

        $lista = [];
        $seen = [];

        foreach ($movs as $m) {
            $data = DateHelper::format($m['dataHora'] ?? null);
            if (!$data) continue;

            $key = $data . '_' . ($m['nome'] ?? '');
            if (isset($seen[$key])) continue;

            $lista[] = [
                'data'      => $data,
                'descricao' => $m['nome'] ?? 'Movimentação'
            ];

            $seen[$key] = true;
        }

        return $lista;
    }

    private function getUltimaMov(array $movs): ?string
    {
        if (empty($movs)) return null;

        usort($movs, fn($a, $b) => strtotime($b['dataHora']) <=> strtotime($a['dataHora']));

        return DateHelper::format($movs[0]['dataHora'] ?? null);
    }

    private function statusSentenca(array $movs): string
    {
        $keywords = [
            'sentença', 'procedente', 'improcedente',
            'extinto', 'homologado', 'decisão terminativa'
        ];

        foreach ($movs as $m) {
            $nome = strtolower($m['nome'] ?? '');

            foreach ($keywords as $k) {
                if (str_contains($nome, $k)) {
                    return "Foi registrada uma sentença ou decisão terminativa: {$m['nome']}.";
                }
            }
        }

        return 'Não há decretação de sentença ou decisão terminativa registrada até o momento.';
    }
}
