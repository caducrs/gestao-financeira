@use('App\Support\Money')
<x-layout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-muted">Visão geral</p>
            <h1 class="text-4xl font-semibold tracking-tight">Painel</h1>
        </div>
        <x-month-nav :month="$month" />
    </div>

    <section class="card mb-4 !p-8">
        <p class="text-sm font-medium text-muted">Saldo atual</p>
        <p class="mt-1 whitespace-nowrap text-4xl font-semibold tracking-tight tabular-nums sm:text-5xl {{ $summary['balance'] < 0 ? 'text-rose-700' : '' }}">{{ Money::format($summary['balance']) }}</p>
        <div class="mt-6 grid gap-4 border-t border-black/5 pt-5 sm:grid-cols-3">
            @foreach ([
                ['Receitas do mês', $summary['income'], 'arrow-down-left', 'bg-emerald-50 text-emerald-600'],
                ['Despesas do mês', $summary['expense'], 'arrow-up-right', 'bg-rose-50 text-rose-600'],
                ['Previsto no fim do mês', $summary['projected'], 'sparkles', 'bg-blue-50 text-accent'],
            ] as [$label, $value, $icon, $tone])
                <div class="flex items-center gap-3">
                    <span class="rounded-full p-2.5 {{ $tone }}"><x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" /></span>
                    <div>
                        <p class="text-xs text-muted">{{ $label }}</p>
                        <p class="text-lg font-semibold tabular-nums">{{ Money::format($value) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <h2 class="title mb-4">Fluxo dos últimos 6 meses</h2>
            <x-flow-chart :flow="$flow" />
        </section>

        <section class="card">
            <h2 class="title mb-4">Despesas por categoria</h2>
            @forelse ($categories as $category)
                <div class="mb-3 text-sm">
                    <div class="flex justify-between"><span>{{ $category['name'] }}</span><span class="tabular-nums">{{ Money::format($category['total']) }}</span></div>
                    <div class="mt-2 h-1.5 rounded-full bg-black/5"><div class="h-1.5 rounded-full bg-[#257de0]" style="width: {{ round($category['total'] * 100 / $categories->max('total')) }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-muted">Sem despesas neste mês.</p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="title mb-4">Orçamentos</h2>
            @forelse ($budgets as $item)
                @php [$color, $label, $icon, $tone] = ['ok' => ['bg-emerald-600', 'Dentro', 'check-circle', 'text-emerald-600'], 'warning' => ['bg-amber-500', 'Perto do limite', 'exclamation-triangle', 'text-amber-500'], 'over' => ['bg-rose-600', 'Estourado', 'x-circle', 'text-rose-600']][$item['status']]; @endphp
                <div class="mb-3 text-sm">
                    <div class="flex justify-between"><span>{{ $item['budget']->category->name }}</span><span class="flex items-center gap-1"><x-dynamic-component :component="'heroicon-s-'.$icon" class="size-4 {{ $tone }}" />{{ $label }} · {{ $item['percent'] }}%</span></div>
                    <div class="mt-2 h-1.5 rounded-full bg-black/5"><div class="h-1.5 rounded-full {{ $color }}" style="width: {{ min(100, $item['percent']) }}%"></div></div>
                    <p class="mt-1 text-xs text-muted">{{ Money::format($item['spent']) }} de {{ Money::format($item['budget']->limit_cents) }}</p>
                </div>
            @empty
                <p class="text-sm text-muted">Nenhum orçamento neste mês. <a class="link" href="{{ route('settings') }}">Definir</a></p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="title mb-4">Contas</h2>
            @foreach ($accounts as $item)
                <p class="flex justify-between border-b border-black/5 py-2 text-sm"><span>{{ $item['account']->name }}</span><span class="tabular-nums">{{ Money::format($item['balance']) }}</span></p>
            @endforeach
        </section>

        <section class="card">
            <h2 class="title mb-4">Em aberto</h2>
            @forelse ($upcoming as $transaction)
                <p class="flex justify-between gap-2 border-b border-black/5 py-2 text-sm">
                    <span class="truncate">{{ $transaction->due_date->format('d/m') }} · {{ $transaction->description }} @if ($transaction->due_date->lt(today()))<strong class="text-rose-700">vencido</strong>@endif</span>
                    <span class="tabular-nums">{{ Money::format($transaction->amount_cents) }}</span>
                </p>
            @empty
                <p class="text-sm text-muted">Nada pendente.</p>
            @endforelse
        </section>
    </div>
</x-layout>
