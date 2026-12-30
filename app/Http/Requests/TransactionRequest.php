<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/** Usado pela tela e pela API. */
class TransactionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        try {
            $this->merge(['amount_cents' => Money::parse((string) $this->input('amount'))]);
        } catch (InvalidArgumentException) {
            $this->merge(['amount_cents' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $mine = fn (string $table) => Rule::exists($table, 'id')->where('user_id', $this->user()?->id);

        return [
            'kind' => ['required', 'in:income,expense'],
            // Impede usar conta ou categoria de outra pessoa.
            'account_id' => ['required', 'integer', $mine('accounts')],
            'category_id' => ['required', 'integer', $mine('categories')->where('kind', $this->input('kind'))],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:120'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'installments' => ['nullable', 'integer', 'between:1,60', 'lte:amount_cents'],
            'paid' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount_cents.required' => 'Informe um valor como 1.234,56.', 'amount_cents.min' => 'O valor precisa ser maior que zero.'];
    }

    /** @return array{account_id: int, category_id: int, kind: string, amount_cents: int, description: string, due_date: string, installments: int, paid: bool} */
    public function payload(): array
    {
        return [
            'account_id' => $this->integer('account_id'),
            'category_id' => $this->integer('category_id'),
            'kind' => (string) $this->string('kind'),
            'amount_cents' => $this->integer('amount_cents'),
            'description' => (string) $this->string('description'),
            'due_date' => (string) $this->string('due_date'),
            'installments' => max(1, $this->integer('installments', 1)),
            'paid' => $this->boolean('paid'),
        ];
    }
}
