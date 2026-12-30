@use('App\Support\Money')
<x-layout>
    <h1 class="mb-6 text-2xl font-bold">Planejamento</h1>
    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-building-library class="size-5 text-blue-600" />Nova conta</h2>
            <form method="post" action="{{ route('accounts.store') }}" class="grid gap-2 sm:grid-cols-2">@csrf
                <input class="field" name="name" placeholder="Nome" aria-label="Nome da conta" required>
                <input class="field" name="balance" placeholder="Saldo inicial" aria-label="Saldo inicial">
                <button class="btn sm:col-span-2">Criar conta</button>
            </form>
        </section>
        <section class="card">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-tag class="size-5 text-blue-600" />Nova categoria</h2>
            <form method="post" action="{{ route('categories.store') }}" class="grid gap-2 sm:grid-cols-2">@csrf
                <input class="field" name="name" placeholder="Nome" aria-label="Nome da categoria" required>
                <select class="field" name="kind" aria-label="Tipo"><option value="expense">Despesa</option><option value="income">Receita</option></select>
                <button class="btn sm:col-span-2">Criar categoria</button>
            </form>
        </section>
        <section class="card">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-flag class="size-5 text-blue-600" />Orçamento mensal</h2>
            <form method="post" action="{{ route('budgets.store') }}" class="grid gap-2 sm:grid-cols-3">@csrf
                <select class="field" name="category_id" aria-label="Categoria">@foreach ($categories->filter(fn ($c) => $c->kind->value === 'expense') as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                <input class="field" type="month" name="month" value="{{ today()->format('Y-m') }}" aria-label="Mês" required>
                <input class="field" name="limit" placeholder="Limite" aria-label="Limite" required>
                <button class="btn sm:col-span-3">Salvar orçamento</button>
            </form>
        </section>
        <section class="card">
            <h2 class="mb-1 flex items-center gap-2 font-semibold"><x-heroicon-o-arrow-up-tray class="size-5 text-blue-600" />Importar extrato</h2>
            <p class="mb-3 text-xs text-slate-500">CSV com <code>data;descricao;valor</code>, por exemplo <code>05/03/2026;Padaria;-12,50</code>. Reimportar não duplica.</p>
            <form method="post" action="{{ route('import') }}" enctype="multipart/form-data" class="grid gap-2">@csrf
                <select class="field" name="account_id" aria-label="Conta">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                <input class="field" type="file" name="file" accept=".csv,.txt" aria-label="Arquivo" required>
                <button class="btn">Importar</button>
            </form>
        </section>
        <section class="card lg:col-span-2">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-arrow-path class="size-5 text-blue-600" />Recorrências</h2>
            <form method="post" action="{{ route('recurrences.store') }}" class="mb-4 grid gap-2 sm:grid-cols-3">@csrf
                <select class="field" name="kind" aria-label="Tipo"><option value="expense">Despesa</option><option value="income">Receita</option></select>
                <input class="field" name="description" placeholder="Descrição" aria-label="Descrição" required>
                <input class="field" name="amount" placeholder="Valor" aria-label="Valor" required>
                <select class="field" name="account_id" aria-label="Conta">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                <select class="field" name="category_id" aria-label="Categoria">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->kind->label() }}: {{ $c->name }}</option>@endforeach</select>
                <input class="field" type="number" name="day_of_month" min="1" max="31" placeholder="Dia" aria-label="Dia do mês" required>
                <button class="btn sm:col-span-3">Criar recorrência</button>
            </form>
            @foreach ($recurrences as $r)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 py-2 text-sm">
                    <span>Dia {{ $r->day_of_month }} · {{ $r->description }} · {{ $r->kind->label() }} · {{ Money::format($r->amount_cents) }}</span>
                    @if ($r->active)
                        <form method="post" action="{{ route('recurrences.stop', $r) }}">@csrf @method('patch')<button class="link">Encerrar</button></form>
                    @else
                        <span class="text-slate-400">Encerrada</span>
                    @endif
                </div>
            @endforeach
        </section>
    </div>
</x-layout>
