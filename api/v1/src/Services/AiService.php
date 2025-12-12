<?php
declare(strict_types=1);

namespace App\Services;

class AiService
{
    private string $apiKey;
    private string $logFile;

    public function __construct()
    {
        $this->logFile = __DIR__ . '/../../logs/openai.log';

        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }

        $this->apiKey = getenv('OPENAI_API_KEY') ?: '';

        if (empty($this->apiKey)) {
            $this->writeLog("OPENAI_API_KEY não encontrada. Operações de AI estarão desativadas até a configuração da variável.");
        }
    }

    public function resumirProcesso(array $principal, int $maxSentences = 2): string
    {
        $system = "Você é uma IA que informa o andamento de processos judiciais para clientes leigos. "
        . "Use linguagem simples, direta e objetiva. "
        . "Responda em no máximo {$maxSentences} frases curtas. "
        . "Informe o status atual e deixe claro quando não há nenhuma ação necessária no momento. "
        . "Sempre inclua que o cliente será avisado automaticamente se houver movimentação relevante. "
        . "Não use cumprimentos, explicações longas ou recomendações.";


        $user = "Explique o andamento atual e o que isso significa para o cliente.\n\n"
            . "Dados do processo:\n"
            . json_encode($principal, JSON_PRETTY_PRINT);

        $messages = [
            ["role" => "system", "content" => $system],
            ["role" => "user", "content" => $user]
        ];

        $response = $this->callGPT($messages, 120);

        return $response ?: "Não foi possível gerar o resumo inteligente.";
    }

    private function callGPT(array $messages, int $maxTokens = 150): ?string
    {
        if (empty($this->apiKey)) {
            $this->writeLog("callGPT abortado: API key ausente.");
            return null;
        }

        $url = "https://api.openai.com/v1/chat/completions";

        $payload = [
            "model" => "gpt-4o-mini",
            "messages" => $messages,
            "temperature" => 0.2,
            "max_tokens" => $maxTokens
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Authorization: Bearer {$this->apiKey}"
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 20
        ]);

        $result = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        $this->writeLog("HTTP $httpCode | CURL ERROR: $curlError | RESULT: $result");

        if ($curlError) {
            return null;
        }

        $json = json_decode($result, true);

        if (!isset($json['choices'][0]['message']['content'])) {
            $this->writeLog("Resposta sem 'content'. JSON recebido: " . print_r($json, true));
            return null;
        }

        return trim($json['choices'][0]['message']['content']);
    }

    private function writeLog(string $message): void
    {
        $line = "[" . date('Y-m-d H:i:s') . "] " . $message . "\n\n";
        file_put_contents($this->logFile, $line, FILE_APPEND);
    }
}
