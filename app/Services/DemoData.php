<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cria um usuário de demonstração isolado, com seis meses de dados fictícios. */
class DemoData
{
    public function __construct(private TransactionService $transactions) {}

    public function create(): User
    {
        return DB::transaction(function () {
            $user = new User(['name' => 'Visitante', 'email' => 'demo-'.Str::lower((string) Str::ulid()).'@example.com', 'password' => Str::random(32)]);
            $user->forceFill(['is_demo' => true])->save();

            $bank = $user->accounts()->create(['name' => 'Conta corrente', 'opening_balance_cents' => 450000]);
            $user->accounts()->create(['name' => 'Carteira', 'opening_balance_cents' => 20000]);

            $category = fn (string $name, string $kind) => $user->categories()->create(compact('name', 'kind'))->id;
            $salary = $category('Salário', 'income');
            $freela = $category('Serviços extras', 'income');
            $expenses = [
                'Moradia' => [180000, 5], 'Mercado' => [92000, 8], 'Transporte' => [38000, 12],
                'Lazer' => [27000, 18], 'Saúde' => [21000, 22],
            ];
            $ids = array_map(fn (string $name) => $category($name, 'expense'), array_combine(array_keys($expenses), array_keys($expenses)));

            $today = CarbonImmutable::today();

            foreach (range(5, 0) as $back) {
                $month = $today->startOfMonth()->subMonths($back);
                $add = fn (int $cat, string $kind, int $cents, string $text, int $day) => $this->transactions->create($user, [
                    'account_id' => $bank->id, 'category_id' => $cat, 'kind' => $kind, 'amount_cents' => $cents,
                    'description' => $text, 'due_date' => $month->day($day)->toDateString(),
                    'paid' => $month->day($day)->lte($today),
                ]);

                $add($salary, 'income', 650000, 'Salário', 5);
                if ($back % 2 === 0) {
                    $add($freela, 'income', 90000 + $back * 7000, 'Projeto freelance', 15);
                }
                foreach ($expenses as $name => [$cents, $day]) {
                    // Variação previsível para o gráfico não ficar plano.
                    $add($ids[$name], 'expense', $cents + (($back * 37 + $day) % 11 - 5) * 900, $name, $day);
                }
            }

            // Contas em aberto, para a previsão e o "Em aberto" do painel terem o que mostrar.
            foreach ([['Saúde', 36000, 'Exames', 1], ['Lazer', 240000, 'Notebook', 6]] as [$name, $cents, $text, $installments]) {
                $this->transactions->create($user, [
                    'account_id' => $bank->id, 'category_id' => $ids[$name], 'kind' => 'expense', 'amount_cents' => $cents,
                    'description' => $text, 'due_date' => $today->toDateString(), 'installments' => $installments,
                ]);
            }

            foreach (['Moradia' => 200000, 'Mercado' => 100000, 'Lazer' => 25000] as $name => $limit) {
                $user->budgets()->create(['category_id' => $ids[$name], 'month' => $today->startOfMonth()->toDateString(), 'limit_cents' => $limit]);
            }

            return $user;
        });
    }
}
