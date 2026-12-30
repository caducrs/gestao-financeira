<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\RecurrenceGenerator;
use App\Services\Reports;
use App\Services\StatementImporter;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $account;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->account = $this->user->accounts()->create(['name' => 'Banco', 'opening_balance_cents' => 100000]);
        $this->category = $this->user->categories()->create(['name' => 'Mercado', 'kind' => 'expense']);
    }

    private function expense(int $cents, string $date, int $installments = 1, bool $paid = false): void
    {
        app(TransactionService::class)->create($this->user, [
            'account_id' => $this->account->id, 'category_id' => $this->category->id, 'kind' => 'expense',
            'amount_cents' => $cents, 'description' => 'Compra', 'due_date' => $date,
            'installments' => $installments, 'paid' => $paid,
        ]);
    }

    public function test_parcela_respeitando_o_fim_do_mes(): void
    {
        $this->expense(10000, '2026-01-31', 3);

        $rows = $this->user->transactions()->orderBy('due_date')->get();
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], $rows->map(fn ($t) => $t->due_date->toDateString())->all());
        $this->assertSame(10000, $rows->sum('amount_cents'));
    }

    public function test_transferencia_move_saldo_sem_virar_despesa(): void
    {
        $other = $this->user->accounts()->create(['name' => 'Carteira']);
        app(TransactionService::class)->transfer($this->user, $this->account, $other, 25000, '2026-03-10');

        $reports = app(Reports::class);
        $this->assertSame([75000 => 'Banco', 25000 => 'Carteira'], $reports->balances($this->user)->mapWithKeys(fn ($b) => [$b['balance'] => $b['account']->name])->sortKeysDesc()->all());
        $this->assertSame(0, $reports->summary($this->user, CarbonImmutable::parse('2026-03-01'))['expense']);
    }

    public function test_recorrencia_nao_duplica(): void
    {
        $this->user->recurrences()->create([
            'account_id' => $this->account->id, 'category_id' => $this->category->id, 'kind' => 'expense',
            'amount_cents' => 5000, 'description' => 'Internet', 'day_of_month' => 31, 'starts_on' => '2026-01-01',
        ]);
        $generator = app(RecurrenceGenerator::class);
        $month = CarbonImmutable::parse('2026-02-01');

        $this->assertSame(1, $generator->generate($month));
        $this->assertSame(0, $generator->generate($month));
        $this->assertSame('2026-02-28', $this->user->transactions()->sole()->due_date->toDateString());
    }

    public function test_orcamento_estourado_e_projecao(): void
    {
        $this->user->budgets()->create(['category_id' => $this->category->id, 'month' => '2026-03-01', 'limit_cents' => 10000]);
        $this->expense(8000, '2026-03-05', paid: true);
        $this->expense(4000, '2026-03-20');
        $reports = app(Reports::class);
        $month = CarbonImmutable::parse('2026-03-01');

        $this->assertSame('over', $reports->budgets($this->user, $month)->first()['status']);
        $summary = $reports->summary($this->user, $month);
        $this->assertSame(92000, $summary['balance']);
        $this->assertSame(88000, $summary['projected']);
    }

    public function test_importar_duas_vezes_nao_duplica(): void
    {
        $csv = "data;descricao;valor\n05/03/2026;Padaria;-12,50\n05/03/2026;Padaria;-12,50\n06/03/2026;Salário;3.000,00";
        $importer = app(StatementImporter::class);

        $this->assertSame(['imported' => 3, 'skipped' => 0], $importer->import($this->account, $csv));
        $this->assertSame(['imported' => 0, 'skipped' => 3], $importer->import($this->account, $csv));
    }

    public function test_linha_invalida_nao_importa_nada(): void
    {
        try {
            app(StatementImporter::class)->import($this->account, "05/03/2026;Ok;-1,00\n31/02/2026;Data ruim;-1,00");
            $this->fail('deveria ter falhado');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Linha 2', $e->getMessage());
        }

        $this->assertSame(0, $this->user->transactions()->count());
    }
}
