<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_exige_token(): void
    {
        $this->getJson('/api/summary')->assertUnauthorized();
    }

    public function test_gera_token_cria_parcelas_e_resume_o_mes(): void
    {
        $user = User::factory()->create(['password' => 'segredo123']);
        $account = $user->accounts()->create(['name' => 'Banco']);
        $category = $user->categories()->create(['name' => 'Casa', 'kind' => 'expense']);

        $token = $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'segredo123', 'device' => 'teste'])
            ->assertCreated()->json('token');

        $this->withToken($token)->postJson('/api/transactions', [
            'kind' => 'expense', 'account_id' => $account->id, 'category_id' => $category->id,
            'amount' => '300,00', 'description' => 'Sofá', 'due_date' => '2026-03-10', 'installments' => 3,
        ])->assertCreated()->assertJsonCount(3, 'data');

        $this->withToken($token)->getJson('/api/summary?month=2026-03')->assertOk()->assertJsonPath('expense', 10000);
        $this->withToken($token)->getJson('/api/transactions?month=2026-04')->assertOk()->assertJsonCount(1, 'data');
    }
}
