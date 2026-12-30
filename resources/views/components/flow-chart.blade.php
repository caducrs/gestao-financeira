@props(['flow'])
@php
    use App\Support\Money;

    // Gráfico desenhado no servidor: barras agrupadas, um único eixo.
    $peak = max(1, ...array_column($flow, 'income'), ...array_column($flow, 'expense'));
    $step = 10 ** (strlen((string) $peak) - 1);
    $top = (int) (ceil($peak / $step) * $step);
    $y = fn (int $value) => 200 - ($value / $top) * 180;
    $bar = function (float $x, int $value) use ($y) {
        $h = 200 - $y($value);
        $r = min(4, $h);

        return $value === 0 ? '' : "M {$x} 200 v ".-($h - $r)." q 0 ".-$r." {$r} ".-$r." h ".(22 - 2 * $r)." q {$r} 0 {$r} {$r} v ".($h - $r)." z";
    };
@endphp
<div>
    <div class="mb-2 flex gap-4 text-xs text-slate-600">
        <span class="flex items-center gap-1"><span class="size-3 rounded-sm bg-[#257de0]"></span>Receitas</span>
        <span class="flex items-center gap-1"><span class="size-3 rounded-sm bg-[#f47230]"></span>Despesas</span>
    </div>
    <svg viewBox="0 0 600 225" class="w-full" role="img" aria-label="Receitas e despesas por mês">
        @foreach ([0, 0.5, 1] as $mark)
            <line x1="56" x2="600" y1="{{ $y((int) ($top * $mark)) }}" y2="{{ $y((int) ($top * $mark)) }}" stroke="#e2e8f0" />
            <text x="50" y="{{ $y((int) ($top * $mark)) + 4 }}" text-anchor="end" font-size="10" fill="#64748b">{{ number_format($top * $mark / 100, 0, ',', '.') }}</text>
        @endforeach
        @foreach ($flow as $i => $item)
            @php $x = 56 + $i * (544 / count($flow)) + (544 / count($flow) - 46) / 2; @endphp
            <path d="{{ $bar($x, $item['income']) }}" fill="#257de0" class="hover:opacity-75"><title>Receitas: {{ Money::format($item['income']) }}</title></path>
            <path d="{{ $bar($x + 24, $item['expense']) }}" fill="#f47230" class="hover:opacity-75"><title>Despesas: {{ Money::format($item['expense']) }}</title></path>
            <text x="{{ $x + 23 }}" y="218" text-anchor="middle" font-size="11" fill="#64748b">{{ $item['month']->locale('pt_BR')->translatedFormat('M') }}</text>
        @endforeach
    </svg>
    <details class="mt-2 text-xs">
        <summary class="cursor-pointer text-slate-500">Ver como tabela</summary>
        <table class="mt-2 w-full text-right tabular-nums">
            <tr class="text-slate-500"><th class="text-left">Mês</th><th>Receitas</th><th>Despesas</th></tr>
            @foreach ($flow as $item)
                <tr><td class="text-left">{{ $item['month']->format('m/Y') }}</td><td>{{ Money::format($item['income']) }}</td><td>{{ Money::format($item['expense']) }}</td></tr>
            @endforeach
        </table>
    </details>
</div>
