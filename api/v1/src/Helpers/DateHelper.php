<?php
declare(strict_types=1);

namespace App\Helpers;

class DateHelper
{
    public static function format(string $dateTime): string
    {
        if (!$dateTime) {
            return '';
        }

        $ts = strtotime($dateTime);
        if (!$ts) {
            return $dateTime;
        }

        return date('d/m/Y H:i', $ts);
    }
}
