@use('App\Support\Money')
<x-layout>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Painel</h1>
        <x-month-nav :month="$month" />
    </div>

    <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (['Saldo atual' => $summary['balance'], 'Previsto no fim do mês' => $summary['projected'], 'Receitas do mês' => $summary['income'], 'Despesas do mês' => $summary['expense']] as $label => $value)
            <div class="card">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold {{ $value < 0 ? 'text-rose-700' : '' }}">{{ Money::format($value) }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <h2 class="mb-3 font-semibold">Fluxo dos últimos 6 meses</h2>
            <x-flow-chart :flow="$flow" />
        </section>

        <section class="card">
            <h2 class="mb-3 font-semibold">Despesas por categoria</h2>
            @forelse ($categories as $category)
                <div class="mb-3 text-sm">
                    <div class="flex justify-between"><span>{{ $category['name'] }}</span><span class="tabular-nums">{{ Money::format($category['total']) }}</span></div>
                    <div class="mt-1 h-2"><div class="h-2 rounded-r bg-[#257de0]" style="width: {{ round($category['total'] * 100 / $categories->max('total')) }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Sem despesas neste mês.</p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="mb-3 font-semibold">Orçamentos</h2>
            @forelse ($budgets as $item)
                @php [$color, $label] = ['ok' => ['bg-emerald-600', '✓ Dentro'], 'warning' => ['bg-amber-500', '! Perto do limite'], 'over' => ['bg-rose-600', '✕ Estourado']][$item['status']]; @endphp
                <div class="mb-3 text-sm">
                    <div class="flex justify-between"><span>{{ $item['budget']->category->name }}</span><span>{{ $label }} · {{ $item['percent'] }}%</span></div>
                    <div class="mt-1 h-2 rounded bg-slate-100"><div class="h-2 rounded {{ $color }}" style="width: {{ min(100, $item['percent']) }}%"></div></div>
                    <p class="mt-1 text-xs text-slate-500">{{ Money::format($item['spent']) }} de {{ Money::format($item['budget']->limit_cents) }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Nenhum orçamento neste mês. <a class="link" href="{{ route('settings') }}">Definir</a></p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="mb-3 font-semibold">Contas</h2>
            @foreach ($accounts as $item)
                <p class="flex justify-between border-b border-slate-100 py-2 text-sm"><span>{{ $item['account']->name }}</span><span class="tabular-nums">{{ Money::format($item['balance']) }}</span></p>
            @endforeach
        </section>

        <section class="card">
            <h2 class="mb-3 font-semibold">Em aberto</h2>
            @forelse ($upcoming as $transaction)
                <p class="flex justify-between gap-2 border-b border-slate-100 py-2 text-sm">
                    <span class="truncate">{{ $transaction->due_date->format('d/m') }} · {{ $transaction->description }} @if ($transaction->due_date->lt(today()))<strong class="text-rose-700">vencido</strong>@endif</span>
                    <span class="tabular-nums">{{ Money::format($transaction->amount_cents) }}</span>
                </p>
            @empty
                <p class="text-sm text-slate-500">Nada pendente.</p>
            @endforelse
        </section>
    </div>
</x-layout>
