<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    /** @return array<string, array{int, string}> */
    public static function amounts(): array
    {
        $nbsp = "\u{00A0}";

        return [
            'итог заявки' => [13178600, "131{$nbsp}786,00"],
            'цена с тысячами' => [203800, "2{$nbsp}038,00"],
            'меньше тысячи' => [90500, '905,00'],
            'копейки' => [5, '0,05'],
            'ноль' => [0, '0,00'],
            'миллионы' => [123456789, "1{$nbsp}234{$nbsp}567,89"],
            'отрицательная' => [-150, '-1,50'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_formats_kopecks_without_float(int $kopecks, string $expected): void
    {
        $this->assertSame($expected, Money::format($kopecks));
    }
}
