<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_visitante_vai_para_o_login_e_entra_na_demonstracao(): void
    {
        $this->get('/')->assertRedirect('/entrar');
        $this->post('/demo')->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Saldo atual')->assertSee('Mercado');
        $this->get('/lancamentos')->assertOk();
        $this->get('/planejamento')->assertOk();
    }

    public function test_lanca_parcelado_pela_tela(): void
    {
        $user = app(DemoData::class)->create();
        $before = $user->transactions()->count();

        $this->actingAs($user)->post('/lancamentos', [
            'kind' => 'expense', 'amount' => '1.000,00', 'description' => 'Notebook', 'due_date' => '2026-03-10', 'installments' => 10,
            'account_id' => $user->accounts()->firstOrFail()->id,
            'category_id' => $user->categories()->where('kind', 'expense')->firstOrFail()->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($before + 10, $user->transactions()->count());
    }

    public function test_ninguem_mexe_no_que_e_de_outra_pessoa(): void
    {
        $owner = app(DemoData::class)->create();
        $intruder = User::factory()->create();
        $transaction = $owner->transactions()->firstOrFail();

        $this->actingAs($intruder)->delete("/lancamentos/{$transaction->id}")->assertForbidden();
        $this->actingAs($intruder)->patch("/lancamentos/{$transaction->id}/pago")->assertForbidden();
        $this->actingAs($intruder)->post('/lancamentos', [
            'kind' => 'expense', 'amount' => '1,00', 'description' => 'x', 'due_date' => '2026-03-10',
            'account_id' => $transaction->account_id, 'category_id' => $transaction->category_id,
        ])->assertSessionHasErrors(['account_id', 'category_id']);
    }

    public function test_orcamento_recorrencia_e_importacao(): void
    {
        $user = app(DemoData::class)->create();
        $account = $user->accounts()->firstOrFail();
        $category = $user->categories()->where('name', 'Mercado')->firstOrFail();
        $this->actingAs($user);

        $this->post('/planejamento/orcamentos', ['category_id' => $category->id, 'month' => today()->format('Y-m'), 'limit' => '500,00'])->assertSessionHasNoErrors();
        $this->assertSame(50000, (int) $user->budgets()->where('category_id', $category->id)->value('limit_cents'));

        $this->post('/planejamento/recorrencias', ['kind' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id, 'amount' => '99,90', 'description' => 'Assinatura', 'day_of_month' => 28])->assertSessionHasNoErrors();
        $this->assertSame(1, $user->transactions()->where('description', 'Assinatura')->count());

        $file = UploadedFile::fake()->createWithContent('extrato.csv', "05/03/2026;Farmácia;-30,00\n");
        $this->post('/planejamento/importar', ['account_id' => $account->id, 'file' => $file])->assertSessionHas('status');
        $this->assertSame(1, $user->transactions()->where('description', 'Farmácia')->count());
    }

    public function test_limpa_contas_de_demonstracao_antigas(): void
    {
        app(DemoData::class)->create();
        $real = User::factory()->create();
        $this->travel(2)->days();
        $this->artisan('finance:prune-demo')->assertSuccessful();

        $this->assertSame([$real->id], User::pluck('id')->all());
    }
}
