<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function values(): array
    {
        return [['1.234,56', 123456], ['R$ 10', 1000], ['0,5', 50], ['-45,90', -4590], ['1234.56', 123456]];
    }

    #[DataProvider('values')]
    public function test_converte_para_centavos(string $input, int $expected): void
    {
        $this->assertSame($expected, Money::parse($input));
    }

    public function test_recusa_texto_que_nao_e_valor(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::parse('dez reais');
    }

    public function test_parcela_sem_perder_centavos(): void
    {
        $parts = Money::split(10000, 3);

        $this->assertSame([3334, 3333, 3333], $parts);
        $this->assertSame(10000, array_sum($parts));
    }
}
