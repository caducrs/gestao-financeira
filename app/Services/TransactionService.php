<?php

namespace App\Services;

use App\Enums\Kind;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionService
{
    /**
     * Cria um lançamento à vista ou parcelado (uma linha por parcela).
     *
     * @param  array{account_id: int, category_id: int, kind: string, amount_cents: int, description: string, due_date: string, installments?: int, paid?: bool}  $data
     * @return Collection<int, Transaction>
     */
    public function create(User $user, array $data): Collection
    {
        $count = $data['installments'] ?? 1;
        $group = $count > 1 ? (string) Str::uuid() : null;
        $first = CarbonImmutable::parse($data['due_date']);

        return DB::transaction(fn () => collect(Money::split($data['amount_cents'], $count))->map(
            fn (int $cents, int $i) => $user->transactions()->create([
                'account_id' => $data['account_id'],
                'category_id' => $data['category_id'],
                'kind' => $data['kind'],
                'description' => $data['description'],
                'amount_cents' => $cents,
                // Sem overflow: 31/01 + 1 mês é o último dia de fevereiro.
                'due_date' => $first->addMonthsNoOverflow($i),
                'paid_at' => ($data['paid'] ?? false) && $i === 0 ? $first : null,
                'group_id' => $group,
                'installment' => $i + 1,
                'installments' => $count,
            ])
        ));
    }

    /** Transferência são duas pernas gravadas juntas; não conta como receita nem despesa. */
    public function transfer(User $user, Account $from, Account $to, int $cents, string $date): void
    {
        $group = (string) Str::uuid();

        DB::transaction(function () use ($user, $from, $to, $cents, $date, $group) {
            foreach ([[$from, Kind::Expense, "Transferência para {$to->name}"], [$to, Kind::Income, "Transferência de {$from->name}"]] as [$account, $kind, $description]) {
                $user->transactions()->create([
                    'account_id' => $account->id,
                    'kind' => $kind,
                    'amount_cents' => $cents,
                    'description' => $description,
                    'due_date' => $date,
                    'paid_at' => $date,
                    'group_id' => $group,
                    'is_transfer' => true,
                ]);
            }
        });
    }

    /** Excluir uma perna de transferência exclui as duas. */
    public function delete(Transaction $transaction): void
    {
        $transaction->is_transfer
            ? Transaction::query()->where('group_id', $transaction->group_id)->delete()
            : $transaction->delete();
    }
}
