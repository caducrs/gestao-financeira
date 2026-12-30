@use('App\Support\Money')
<x-layout>
    <h1 class="mb-6 text-4xl font-semibold tracking-tight">Planejamento</h1>

    <div class="grid items-start gap-4 lg:grid-cols-2">
        <section class="card">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="title flex items-center gap-3"><span class="rounded-full bg-canvas p-2"><x-heroicon-o-building-library class="size-5" /></span>Contas</h2>
                <button type="button" class="link flex items-center gap-1" onclick="document.getElementById('sheet-account').showModal()"><x-heroicon-m-plus class="size-4" />Adicionar</button>
            </div>
            @forelse ($accounts as $account)
                <p class="flex justify-between border-t border-black/5 py-3 text-sm"><span>{{ $account->name }}</span><span class="text-muted tabular-nums">inicial {{ Money::format($account->opening_balance_cents) }}</span></p>
            @empty
                <p class="text-sm text-muted">Comece criando uma conta.</p>
            @endforelse
            <button type="button" class="btn btn-soft mt-3 w-full" onclick="document.getElementById('sheet-import').showModal()"><x-heroicon-m-arrow-up-tray class="size-4" />Importar extrato</button>
        </section>

        <section class="card">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="title flex items-center gap-3"><span class="rounded-full bg-canvas p-2"><x-heroicon-o-tag class="size-5" /></span>Categorias</h2>
                <button type="button" class="link flex items-center gap-1" onclick="document.getElementById('sheet-category').showModal()"><x-heroicon-m-plus class="size-4" />Adicionar</button>
            </div>
            <div class="flex flex-wrap gap-2 border-t border-black/5 pt-4">
                @forelse ($categories as $category)
                    <span class="rounded-full px-3 py-1 text-sm {{ $category->kind->value === 'income' ? 'bg-emerald-50 text-emerald-800' : 'bg-canvas' }}">{{ $category->name }}</span>
                @empty
                    <p class="text-sm text-muted">Nenhuma categoria ainda.</p>
                @endforelse
            </div>
        </section>

        <section class="card lg:col-span-2">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="title flex items-center gap-3"><span class="rounded-full bg-canvas p-2"><x-heroicon-o-arrow-path class="size-5" /></span>Recorrências</h2>
                <button type="button" class="link flex items-center gap-1" onclick="document.getElementById('sheet-recurrence').showModal()"><x-heroicon-m-plus class="size-4" />Adicionar</button>
            </div>
            @forelse ($recurrences as $r)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-black/5 py-3 text-sm">
                    <span><span class="font-medium">{{ $r->description }}</span> <span class="text-muted">· todo dia {{ $r->day_of_month }} · {{ $r->kind->label() }}</span></span>
                    <span class="flex items-center gap-4">
                        <span class="tabular-nums">{{ Money::format($r->amount_cents) }}</span>
                        @if ($r->active)
                            <form method="post" action="{{ route('recurrences.stop', $r) }}">@csrf @method('patch')<button class="link">Encerrar</button></form>
                        @else
                            <span class="text-muted">Encerrada</span>
                        @endif
                    </span>
                </div>
            @empty
                <p class="border-t border-black/5 pt-3 text-sm text-muted">Aluguel, salário, assinaturas: cadastre uma vez e o lançamento aparece todo mês.</p>
            @endforelse
        </section>

        <section class="card lg:col-span-2">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="title flex items-center gap-3"><span class="rounded-full bg-canvas p-2"><x-heroicon-o-flag class="size-5" /></span>Orçamentos</h2>
                <button type="button" class="link flex items-center gap-1" onclick="document.getElementById('sheet-budget').showModal()"><x-heroicon-m-plus class="size-4" />Definir</button>
            </div>
            <p class="border-t border-black/5 pt-3 text-sm text-muted">Defina um limite por categoria e acompanhe o consumo no <a class="link" href="{{ route('dashboard') }}">Painel</a>.</p>
        </section>
    </div>

    <x-sheet id="sheet-account" title="Nova conta">
        <form method="post" action="{{ route('accounts.store') }}" class="grid gap-2 sm:grid-cols-2">@csrf
                <input class="field" name="name" placeholder="Nome" aria-label="Nome da conta" required>
                <input class="field" name="balance" placeholder="Saldo inicial" aria-label="Saldo inicial">
                <button class="btn mt-2 sm:col-span-2">Criar conta</button>
            </form>
    </x-sheet>
    <x-sheet id="sheet-category" title="Nova categoria">
        <form method="post" action="{{ route('categories.store') }}" class="grid gap-2 sm:grid-cols-2">@csrf
                <input class="field" name="name" placeholder="Nome" aria-label="Nome da categoria" required>
                <select class="field" name="kind" aria-label="Tipo"><option value="expense">Despesa</option><option value="income">Receita</option></select>
                <button class="btn mt-2 sm:col-span-2">Criar categoria</button>
            </form>
    </x-sheet>
    <x-sheet id="sheet-budget" title="Orçamento mensal">
        <form method="post" action="{{ route('budgets.store') }}" class="grid gap-2 sm:grid-cols-3">@csrf
                <select class="field" name="category_id" aria-label="Categoria">@foreach ($categories->filter(fn ($c) => $c->kind->value === 'expense') as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                <input class="field" type="month" name="month" value="{{ today()->format('Y-m') }}" aria-label="Mês" required>
                <input class="field" name="limit" placeholder="Limite" aria-label="Limite" required>
                <button class="btn mt-2 sm:col-span-3">Salvar orçamento</button>
            </form>
    </x-sheet>
    <x-sheet id="sheet-recurrence" title="Nova recorrência">
        <form method="post" action="{{ route('recurrences.store') }}" class="grid gap-2 sm:grid-cols-3">@csrf
                <select class="field" name="kind" aria-label="Tipo"><option value="expense">Despesa</option><option value="income">Receita</option></select>
                <input class="field" name="description" placeholder="Descrição" aria-label="Descrição" required>
                <input class="field" name="amount" placeholder="Valor" aria-label="Valor" required>
                <select class="field" name="account_id" aria-label="Conta">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                <select class="field" name="category_id" aria-label="Categoria">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->kind->label() }}: {{ $c->name }}</option>@endforeach</select>
                <input class="field" type="number" name="day_of_month" min="1" max="31" placeholder="Dia" aria-label="Dia do mês" required>
                <button class="btn mt-2 sm:col-span-3">Criar recorrência</button>
            </form>
    </x-sheet>
    <x-sheet id="sheet-import" title="Importar extrato">
        <p class="mb-3 text-sm text-muted">CSV com <code>data;descricao;valor</code>, por exemplo <code>05/03/2026;Padaria;-12,50</code>. Reimportar não duplica.</p>
        <form method="post" action="{{ route('import') }}" enctype="multipart/form-data" class="grid gap-2">@csrf
                <select class="field" name="account_id" aria-label="Conta">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                <input class="field" type="file" name="file" accept=".csv,.txt" aria-label="Arquivo" required>
                <button class="btn mt-2">Importar</button>
            </form>
    </x-sheet>
</x-layout>
