<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class Month
{
    /** Lê "AAAA-MM" da URL; qualquer outra coisa vira o mês atual. */
    public static function from(mixed $value): CarbonImmutable
    {
        return is_string($value) && preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/', $value)
            ? CarbonImmutable::parse("{$value}-01")
            : CarbonImmutable::today()->startOfMonth();
    }
}
