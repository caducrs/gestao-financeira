@use('App\Support\Money')
<x-layout>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Painel</h1>
        <x-month-nav :month="$month" />
    </div>

    <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Saldo atual', $summary['balance'], 'wallet', 'bg-blue-50 text-blue-600'],
            ['Previsto no fim do mês', $summary['projected'], 'presentation-chart-line', 'bg-indigo-50 text-indigo-600'],
            ['Receitas do mês', $summary['income'], 'arrow-trending-up', 'bg-emerald-50 text-emerald-600'],
            ['Despesas do mês', $summary['expense'], 'arrow-trending-down', 'bg-rose-50 text-rose-600'],
        ] as [$label, $value, $icon, $tone])
            <div class="card flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-bold {{ $value < 0 ? 'text-rose-700' : '' }}">{{ Money::format($value) }}</p>
                </div>
                <span class="rounded-xl p-2.5 {{ $tone }}"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-6" /></span>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-chart-bar class="size-5 text-slate-400" />Fluxo dos últimos 6 meses</h2>
            <x-flow-chart :flow="$flow" />
        </section>

        <section class="card">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-tag class="size-5 text-slate-400" />Despesas por categoria</h2>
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
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-flag class="size-5 text-slate-400" />Orçamentos</h2>
            @forelse ($budgets as $item)
                @php [$color, $label, $icon, $tone] = ['ok' => ['bg-emerald-600', 'Dentro', 'check-circle', 'text-emerald-600'], 'warning' => ['bg-amber-500', 'Perto do limite', 'exclamation-triangle', 'text-amber-500'], 'over' => ['bg-rose-600', 'Estourado', 'x-circle', 'text-rose-600']][$item['status']]; @endphp
                <div class="mb-3 text-sm">
                    <div class="flex justify-between"><span>{{ $item['budget']->category->name }}</span><span class="flex items-center gap-1"><x-dynamic-component :component="'heroicon-s-'.$icon" class="size-4 {{ $tone }}" />{{ $label }} · {{ $item['percent'] }}%</span></div>
                    <div class="mt-1 h-2 rounded bg-slate-100"><div class="h-2 rounded {{ $color }}" style="width: {{ min(100, $item['percent']) }}%"></div></div>
                    <p class="mt-1 text-xs text-slate-500">{{ Money::format($item['spent']) }} de {{ Money::format($item['budget']->limit_cents) }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Nenhum orçamento neste mês. <a class="link" href="{{ route('settings') }}">Definir</a></p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-building-library class="size-5 text-slate-400" />Contas</h2>
            @foreach ($accounts as $item)
                <p class="flex justify-between border-b border-slate-100 py-2 text-sm"><span>{{ $item['account']->name }}</span><span class="tabular-nums">{{ Money::format($item['balance']) }}</span></p>
            @endforeach
        </section>

        <section class="card">
            <h2 class="mb-3 flex items-center gap-2 font-semibold"><x-heroicon-o-clock class="size-5 text-slate-400" />Em aberto</h2>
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
