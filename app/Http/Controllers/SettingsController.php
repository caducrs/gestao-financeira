<?php

namespace App\Http\Controllers;

use App\Models\Recurrence;
use App\Services\RecurrenceGenerator;
use App\Services\StatementImporter;
use App\Support\Money;
use App\Support\Month;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Planejamento: contas, categorias, orçamentos, recorrências e importação. */
class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'categories' => $user->categories()->orderBy('kind')->orderBy('name')->get(),
            'recurrences' => $user->recurrences()->with(['account', 'category'])->orderBy('day_of_month')->get(),
        ]);
    }

    public function account(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'balance' => ['nullable', 'string']]);
        $request->user()->accounts()->create(['name' => $data['name'], 'opening_balance_cents' => $this->cents($data['balance'] ?? '0', 'balance')]);

        return back()->with('status', 'Conta criada.');
    }

    public function category(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:income,expense'],
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->where('user_id', $request->user()->id)->where('kind', $request->input('kind'))],
        ]);
        $request->user()->categories()->create($data);

        return back()->with('status', 'Categoria criada.');
    }

    public function budget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)->where('kind', 'expense')],
            'month' => ['required', 'date_format:Y-m'],
            'limit' => ['required', 'string'],
        ]);
        $month = Month::from($data['month']);
        $budget = $request->user()->budgets()->where('category_id', $data['category_id'])->whereDate('month', $month)->first()
            ?? $request->user()->budgets()->make(['category_id' => $data['category_id'], 'month' => $month]);
        $budget->fill(['limit_cents' => $this->cents($data['limit'], 'limit', positive: true)])->save();

        return back()->with('status', 'Orçamento salvo.');
    }

    public function recurrence(Request $request, RecurrenceGenerator $generator): RedirectResponse
    {
        $mine = fn (string $table) => Rule::exists($table, 'id')->where('user_id', $request->user()->id);
        $data = $request->validate([
            'kind' => ['required', 'in:income,expense'],
            'account_id' => ['required', $mine('accounts')],
            'category_id' => ['required', $mine('categories')->where('kind', $request->input('kind'))],
            'amount' => ['required', 'string'],
            'description' => ['required', 'string', 'max:120'],
            'day_of_month' => ['required', 'integer', 'between:1,31'],
        ]);

        $request->user()->recurrences()->create([
            ...collect($data)->except('amount')->all(),
            'amount_cents' => $this->cents($data['amount'], 'amount', positive: true),
            'starts_on' => CarbonImmutable::today()->startOfMonth(),
        ]);
        $generator->generate(CarbonImmutable::today(), $request->user()->id);

        return back()->with('status', 'Recorrência criada e lançada neste mês.');
    }

    public function stop(Recurrence $recurrence): RedirectResponse
    {
        Gate::authorize('manage', $recurrence);
        $recurrence->update(['active' => false]);

        return back()->with('status', 'Recorrência encerrada.');
    }

    public function import(Request $request, StatementImporter $importer): RedirectResponse
    {
        $request->validate(['account_id' => ['required', 'integer'], 'file' => ['required', 'file', 'max:512', 'extensions:csv,txt']]);
        $account = $request->user()->accounts()->findOrFail($request->integer('account_id'));
        $content = (string) $request->file('file')->get();

        // Extratos de banco costumam vir em Latin-1.
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');
        }

        $result = $importer->import($account, $content);

        return back()->with('status', "{$result['imported']} lançamentos importados, {$result['skipped']} já existiam.");
    }

    private function cents(string $value, string $field, bool $positive = false): int
    {
        try {
            $cents = Money::parse($value);
        } catch (InvalidArgumentException) {
            $cents = null;
        }

        if ($cents === null || ($positive && $cents <= 0)) {
            throw ValidationException::withMessages([$field => 'Informe um valor como 1.234,56.']);
        }

        return $cents;
    }
}
