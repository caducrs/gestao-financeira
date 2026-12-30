<?php

namespace App\Services;

use App\Enums\Kind;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Consultas do painel. As somas são feitas no banco. */
class Reports
{
    /** @return Collection<int, array{account: Account, balance: int}> */
    public function balances(User $user): Collection
    {
        $paid = fn (Kind $kind) => fn (Builder $q) => $q->whereNotNull('paid_at')->where('kind', $kind);

        return $user->accounts()
            ->withSum(['transactions as in_cents' => $paid(Kind::Income)], 'amount_cents')
            ->withSum(['transactions as out_cents' => $paid(Kind::Expense)], 'amount_cents')
            ->orderBy('name')
            ->get()
            ->toBase()
            ->map(fn (Account $a) => ['account' => $a, 'balance' => $a->opening_balance_cents + (int) $a->getAttribute('in_cents') - (int) $a->getAttribute('out_cents')]);
    }

    /** @return array{income: int, expense: int, balance: int, projected: int} */
    public function summary(User $user, CarbonImmutable $month): array
    {
        $totals = $this->operational($user, $month->startOfMonth(), $month->endOfMonth())
            ->selectRaw('kind, SUM(amount_cents) as total')->groupBy('kind')->toBase()->pluck('total', 'kind');

        $balance = (int) $this->balances($user)->sum('balance');

        // Projeção: saldo atual mais tudo que está em aberto até o fim do mês.
        $open = $user->transactions()->whereNull('paid_at')->where('due_date', '<=', $month->endOfMonth())
            ->selectRaw('kind, SUM(amount_cents) as total')->groupBy('kind')->toBase()->pluck('total', 'kind');

        return [
            'income' => (int) ($totals['income'] ?? 0),
            'expense' => (int) ($totals['expense'] ?? 0),
            'balance' => $balance,
            'projected' => $balance + (int) ($open['income'] ?? 0) - (int) ($open['expense'] ?? 0),
        ];
    }

    /** @return list<array{month: CarbonImmutable, income: int, expense: int}> */
    public function monthlyFlow(User $user, CarbonImmutable $until, int $months = 6): array
    {
        $from = $until->startOfMonth()->subMonths($months - 1);

        $rows = $this->operational($user, $from, $until->endOfMonth())
            ->selectRaw('due_date, kind, SUM(amount_cents) as total')->groupBy('due_date', 'kind')->toBase()->get();

        return array_map(function (int $i) use ($from, $rows) {
            $month = $from->addMonths($i);
            $inMonth = $rows->filter(fn ($row) => str_starts_with((string) $row->due_date, $month->format('Y-m')));

            return [
                'month' => $month,
                'income' => (int) $inMonth->where('kind', 'income')->sum('total'),
                'expense' => (int) $inMonth->where('kind', 'expense')->sum('total'),
            ];
        }, range(0, $months - 1));
    }

    /** @return Collection<int, array{name: string, total: int}> */
    public function expensesByCategory(User $user, CarbonImmutable $month): Collection
    {
        return $this->operational($user, $month->startOfMonth(), $month->endOfMonth())
            ->where('transactions.kind', Kind::Expense)
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw("COALESCE(categories.name, 'Sem categoria') as name, SUM(amount_cents) as total")
            ->groupBy('categories.name')->orderByDesc('total')->toBase()->get()
            ->map(fn ($row) => ['name' => (string) $row->name, 'total' => (int) $row->total]);
    }

    /** @return Collection<int, array{budget: Budget, spent: int, percent: int, status: string}> */
    public function budgets(User $user, CarbonImmutable $month): Collection
    {
        $spent = $this->operational($user, $month->startOfMonth(), $month->endOfMonth())
            ->where('kind', Kind::Expense)
            ->selectRaw('category_id, SUM(amount_cents) as total')->groupBy('category_id')->toBase()->pluck('total', 'category_id');

        return $user->budgets()->with('category')->whereDate('month', $month->startOfMonth())->get()->toBase()
            ->map(function (Budget $budget) use ($spent) {
                $total = (int) ($spent[$budget->getAttribute('category_id')] ?? 0);
                $percent = intdiv($total * 100, max(1, $budget->limit_cents));

                return [
                    'budget' => $budget,
                    'spent' => $total,
                    'percent' => $percent,
                    'status' => $total > $budget->limit_cents ? 'over' : ($percent >= 80 ? 'warning' : 'ok'),
                ];
            });
    }

    /**
     * Receitas e despesas do período, sem transferências.
     *
     * @return Builder<Transaction>
     */
    private function operational(User $user, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Transaction::query()
            ->where('transactions.user_id', $user->id)
            ->where('is_transfer', false)
            ->whereBetween('due_date', [$from->startOfDay(), $to->endOfDay()]);
    }
}
