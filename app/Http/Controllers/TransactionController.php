<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = Month::from($request->query('mes'));

        $transactions = $user->transactions()
            ->with(['account', 'category'])
            ->whereBetween('due_date', [$month->startOfDay(), $month->endOfMonth()])
            ->when(in_array($request->query('tipo'), ['income', 'expense'], true), fn ($q) => $q->where('kind', $request->query('tipo')))
            ->when($request->integer('conta'), fn ($q, $id) => $q->where('account_id', $id))
            ->orderBy('due_date')->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('transactions.index', [
            'month' => $month,
            'transactions' => $transactions,
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'categories' => $user->categories()->orderBy('kind')->orderBy('name')->get(),
        ]);
    }

    public function store(TransactionRequest $request, TransactionService $service): RedirectResponse
    {
        $service->create($request->user(), $request->payload());

        return back()->with('status', 'Lançamento salvo.');
    }

    public function pay(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('manage', $transaction);
        $transaction->update(['paid_at' => $transaction->paid_at ? null : today()]);

        return back();
    }

    public function destroy(Transaction $transaction, TransactionService $service): RedirectResponse
    {
        Gate::authorize('manage', $transaction);
        $service->delete($transaction);

        return back()->with('status', 'Lançamento excluído.');
    }

    public function transfer(Request $request, TransactionService $service): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'integer', 'different:to'],
            'to' => ['required', 'integer'],
            'amount' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        try {
            $cents = Money::parse($data['amount']);
        } catch (InvalidArgumentException) {
            $cents = 0;
        }

        if ($cents <= 0) {
            return back()->withErrors(['amount' => 'Informe um valor como 1.234,56.']);
        }

        $accounts = $request->user()->accounts();
        $service->transfer($request->user(), $accounts->findOrFail($data['from']), $request->user()->accounts()->findOrFail($data['to']), $cents, $data['date']);

        return back()->with('status', 'Transferência registrada.');
    }
}
