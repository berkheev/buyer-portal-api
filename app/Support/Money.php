<?php

namespace App\Support;

/** Форматирование сумм в копейках без float: 13178600 → «131 786,00». */
final class Money
{
    /** Неразрывный пробел между разрядами, чтобы сумма не переносилась по частям. */
    private const THOUSANDS_SEPARATOR = "\u{00A0}";

    public static function format(int $kopecks): string
    {
        $sign = $kopecks < 0 ? '-' : '';
        $kopecks = abs($kopecks);

        $rubles = number_format(intdiv($kopecks, 100), 0, '', self::THOUSANDS_SEPARATOR);
        $cents = str_pad((string) ($kopecks % 100), 2, '0', STR_PAD_LEFT);

        return "{$sign}{$rubles},{$cents}";
    }
}
