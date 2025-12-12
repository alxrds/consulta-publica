<?php
declare(strict_types=1);

namespace App\Helpers;

class CNJHelper
{
    private const CNJ_REGEX =
        '/^(\d{7})-(\d{2})\.(\d{4})\.(\d)\.(\d{2})\.(\d{4})$/';

    public static function parse(string $cnj): ?array
    {
        $cnj = trim($cnj);

        if (!preg_match(self::CNJ_REGEX, $cnj, $m)) {
            return null;
        }

        return [
            'sequencial' => $m[1],
            'digito'     => $m[2],
            'ano'        => $m[3],
            'segmento'   => $m[4], 
            'tribunal'   => $m[5], 
            'origem'     => $m[6]
        ];
    }

    public static function getPrefix(array $cnj): ?string
    {
        $segmento = (int)$cnj['segmento'];
        $trib     = (int)$cnj['tribunal'];

        if ($segmento === 4 && $trib === 6) {
            return "api_publica_trf6";
        }

        if ($segmento === 8) {
            $segmento = 1;
        }

        if ($segmento === 1) {
            return self::mapTJ($trib);
        }

        if ($segmento === 2) {
            return self::mapTRF($trib);
        }

        if ($segmento === 3) {
            return self::mapTRT($trib);
        }

        if ($segmento === 4) {
            return self::mapTRE($trib);
        }

        if ($segmento === 5) {
            return self::mapJMs($trib);
        }

        return null;
    }

    private static function mapTJ(int $trib): ?string
    {
        $ufs = [
            1 => 'ac',  2 => 'al', 3 => 'ap', 4 => 'am', 5 => 'ba', 6 => 'ce',
            7 => 'df',  8 => 'es', 9 => 'go', 10 => 'ma', 11 => 'mt', 12 => 'ms',
            13 => 'mg', 14 => 'pa', 15 => 'pb', 16 => 'pr', 17 => 'pe', 18 => 'pi',
            19 => 'rj', 20 => 'rn', 21 => 'rs', 22 => 'ro', 23 => 'rr', 24 => 'sc',
            25 => 'sp', 26 => 'se', 27 => 'to'
        ];

        if (!isset($ufs[$trib])) {
            return null;
        }

        return "api_publica_tj" . $ufs[$trib];
    }

    private static function mapTRF(int $trib): ?string
    {
        if ($trib < 1 || $trib > 6) {
            return null;
        }

        return "api_publica_trf{$trib}";
    }

    private static function mapTRT(int $trib): ?string
    {
        if ($trib < 1 || $trib > 24) {
            return null;
        }

        return "api_publica_trt{$trib}";
    }

    private static function mapTRE(int $trib): ?string
    {
        $ufs = [
            1 => 'ac', 2 => 'al', 3 => 'ap', 4 => 'am', 5 => 'ba', 6 => 'ce',
            7 => 'df', 8 => 'es', 9 => 'go', 10 => 'ma', 11 => 'mt', 12 => 'ms',
            13 => 'mg', 14 => 'pa', 15 => 'pb', 16 => 'pr', 17 => 'pe', 18 => 'pi',
            19 => 'rj', 20 => 'rn', 21 => 'rs', 22 => 'ro', 23 => 'rr', 24 => 'sc',
            25 => 'sp', 26 => 'se', 27 => 'to'
        ];

        if (!isset($ufs[$trib])) {
            return null;
        }

        return "api_publica_tre-" . $ufs[$trib];
    }

    private static function mapJMs(int $trib): ?string
    {
        $map = [
            1 => 'tjmmg',
            2 => 'tjmrs',
            3 => 'tjmsp'
        ];

        return $map[$trib] ?? null;
    }
}
