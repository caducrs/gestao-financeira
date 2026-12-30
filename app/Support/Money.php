<?php

namespace App\Support;

use InvalidArgumentException;

/** Dinheiro sempre em centavos inteiros: float erra em soma e divisão. */
final class Money
{
    /** Converte "1.234,56" (ou "1234.56") em 123456. */
    public static function parse(string $value): int
    {
        $value = trim(str_replace(['R$', ' '], '', $value));

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        if (! preg_match('/^(-)?(\d{1,11})(?:\.(\d{1,2}))?$/', $value, $m)) {
            throw new InvalidArgumentException("Valor inválido: {$value}");
        }

        $cents = (int) $m[2] * 100 + (int) str_pad($m[3] ?? '', 2, '0');

        return $m[1] === '-' ? -$cents : $cents;
    }

    public static function format(int $cents): string
    {
        return ($cents < 0 ? '-' : '').'R$ '.number_format(abs($cents) / 100, 2, ',', '.');
    }

    /**
     * Divide em parcelas sem perder centavos: a sobra vai para as primeiras.
     *
     * @return list<int>
     */
    public static function split(int $cents, int $parts): array
    {
        if ($parts < 1 || $cents < $parts) {
            throw new InvalidArgumentException('Parcelamento inválido.');
        }

        return array_map(
            fn (int $i) => intdiv($cents, $parts) + ($i < $cents % $parts ? 1 : 0),
            range(0, $parts - 1),
        );
    }
}
