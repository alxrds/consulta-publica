<?php
declare(strict_types=1);

namespace App\Helpers;

class ProcessoHelper
{
    public static function gerarResumoSimples(array $ultimoMov): string
    {
        if (!$ultimoMov) return "Não há movimentações registradas.";

        $data = $ultimoMov['data'] ?? '';
        $desc = strtolower($ultimoMov['descricao'] ?? '');

        if (str_contains($desc, 'conclusão')) {
            return "O processo está aguardando análise do juiz desde {$data}.";
        }

        if (str_contains($desc, 'publica')) {
            return "Houve uma publicação oficial no diário em {$data}. O processo segue em andamento.";
        }

        if (str_contains($desc, 'comunicação')) {
            return "O tribunal realizou uma comunicação eletrônica em {$data}, normalmente relacionada a intimações ou notificações.";
        }

        if (str_contains($desc, 'petição')) {
            return "Foi protocolada uma petição em {$data}, demonstrando movimentação ativa no processo.";
        }

        if (str_contains($desc, 'decurso')) {
            return "O prazo processual se encerrou em {$data}, e o processo aguarda a próxima ação do tribunal.";
        }

        return "O processo registrou a movimentação '{$ultimoMov['descricao']}' em {$data}.";
    }


    public static function identificarFase(array $movimentos): string
    {
        $descricao = strtolower($movimentos[0]['descricao'] ?? '');

        if (str_contains($descricao, 'distribuição')) {
            return "Inicial";
        }
        if (str_contains($descricao, 'conclusão')) {
            return "Aguardando análise do juiz";
        }
        if (str_contains($descricao, 'sentença')) {
            return "Sentença";
        }
        if (str_contains($descricao, 'recurso') || str_contains($descricao, 'apelação')) {
            return "Fase recursal";
        }
        if (str_contains($descricao, 'cumprimento') || str_contains($descricao, 'execução')) {
            return "Execução / cumprimento de sentença";
        }

        return "Andamento regular";
    }


    public static function diasParado(string $ultimaData): int
    {
        $ts = strtotime(str_replace('/', '-', $ultimaData));
        $hoje = time();
        return (int)(($hoje - $ts) / 86400);
    }
}
