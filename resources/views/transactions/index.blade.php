@use('App\Support\Money')
<x-layout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-4xl font-semibold tracking-tight">Lançamentos</h1>
        <div class="flex flex-wrap items-center gap-2">
            <x-month-nav :month="$month" />
            <button type="button" class="btn btn-soft" onclick="document.getElementById('transfer').showModal()"><x-heroicon-m-arrows-right-left class="size-4" />Transferir</button>
            <button type="button" class="btn" onclick="document.getElementById('new').showModal()"><x-heroicon-m-plus class="size-4" />Novo</button>
        </div>
    </div>

    <x-sheet id="new" title="Novo lançamento">
        <form method="post" action="{{ route('transactions.store') }}" class="grid gap-2 sm:grid-cols-2">@csrf
                <select class="field" name="kind" aria-label="Tipo"><option value="expense">Despesa</option><option value="income">Receita</option></select>
                <input class="field" name="description" placeholder="Descrição" aria-label="Descrição" required maxlength="120">
                <input class="field" name="amount" placeholder="Valor (1.234,56)" aria-label="Valor" inputmode="decimal" required>
                <input class="field" type="date" name="due_date" value="{{ today()->toDateString() }}" aria-label="Vencimento" required>
                <select class="field" name="account_id" aria-label="Conta">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                <select class="field" name="category_id" aria-label="Categoria">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->kind->label() }}: {{ $c->name }}</option>@endforeach</select>
                <input class="field" type="number" name="installments" min="1" max="60" value="1" aria-label="Parcelas">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="paid" value="1"> Já pago</label>
                <button class="btn mt-2 sm:col-span-2">Salvar</button>
            </form>
    </x-sheet>
    <x-sheet id="transfer" title="Transferir entre contas">
        <form method="post" action="{{ route('transfers.store') }}" class="grid gap-2 sm:grid-cols-2">@csrf
                <label class="text-sm">De<select class="field" name="from">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
                <label class="text-sm">Para<select class="field" name="to">@foreach ($accounts->reverse() as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
                <input class="field" name="amount" placeholder="Valor" aria-label="Valor" required>
                <input class="field" type="date" name="date" value="{{ today()->toDateString() }}" aria-label="Data" required>
                <button class="btn mt-2 sm:col-span-2">Transferir</button>
            </form>
    </x-sheet>

    <form method="get" class="mb-3 flex flex-wrap gap-2">
        <input type="hidden" name="mes" value="{{ $month->format('Y-m') }}">
        <select class="field !w-auto !bg-white shadow-sm" name="tipo" aria-label="Filtrar tipo"><option value="">Todos os tipos</option><option value="income" @selected(request('tipo') === 'income')>Receitas</option><option value="expense" @selected(request('tipo') === 'expense')>Despesas</option></select>
        <select class="field !w-auto !bg-white shadow-sm" name="conta" aria-label="Filtrar conta"><option value="">Todas as contas</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(request('conta') == $a->id)>{{ $a->name }}</option>@endforeach</select>
        <button class="btn btn-soft"><x-heroicon-m-funnel class="size-4" />Filtrar</button>
    </form>

    <div class="card overflow-x-auto !p-2">
        <table class="w-full text-sm">
            <thead class="text-left text-xs uppercase tracking-wide text-muted"><tr><th class="p-3">Data</th><th>Descrição</th><th>Categoria</th><th>Conta</th><th class="text-right">Valor</th><th class="p-3 text-right">Ações</th></tr></thead>
            <tbody>
                @forelse ($transactions as $t)
                    <tr class="border-t border-black/5 transition hover:bg-canvas/70">
                        <td class="p-3 py-4 tabular-nums text-muted">{{ $t->due_date->format('d/m') }}</td>
                        <td>{{ $t->description }} @if ($t->installments > 1)<span class="text-slate-400">{{ $t->installment }}/{{ $t->installments }}</span>@endif</td>
                        <td>{{ $t->is_transfer ? 'Transferência' : ($t->category?->name ?? 'Sem categoria') }}</td>
                        <td>{{ $t->account->name }}</td>
                        <td class="text-right font-medium tabular-nums {{ $t->kind->value === 'income' ? 'text-emerald-700' : '' }}">{{ $t->kind->value === 'income' ? '+' : '−' }} {{ Money::format($t->amount_cents) }}</td>
                        <td class="whitespace-nowrap p-3 text-right">
                            @unless ($t->is_transfer)
                                <form method="post" action="{{ route('transactions.pay', $t) }}" class="inline">@csrf @method('patch')<button class="icon-btn {{ $t->paid_at ? 'text-emerald-600' : 'text-slate-400' }}" title="{{ $t->paid_at ? 'Pago. Clique para desfazer' : 'Marcar como pago' }}" aria-label="{{ $t->paid_at ? 'Desfazer pagamento' : 'Marcar como pago' }}">
                                    @if ($t->paid_at) <x-heroicon-s-check-circle class="size-5" /> @else <x-heroicon-o-check-circle class="size-5" /> @endif
                                </button></form>
                            @endunless
                            <form method="post" action="{{ route('transactions.destroy', $t) }}" class="ml-2 inline" onsubmit="return confirm('Excluir este lançamento?')">@csrf @method('delete')<button class="icon-btn text-slate-400 hover:text-rose-600" title="Excluir" aria-label="Excluir"><x-heroicon-o-trash class="size-5" /></button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-muted">Nenhum lançamento neste mês.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $transactions->links() }}</div>
</x-layout>
