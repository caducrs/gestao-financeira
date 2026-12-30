<?php

namespace App\Enums;

enum Kind: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return $this === self::Income ? 'Receita' : 'Despesa';
    }
}
