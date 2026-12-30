@props(['month'])
<nav class="flex items-center gap-2 text-sm" aria-label="Mês">
    <a class="rounded-lg border border-slate-300 bg-white px-3 py-1" href="{{ request()->fullUrlWithQuery(['mes' => $month->subMonth()->format('Y-m'), 'page' => null]) }}" aria-label="Mês anterior"><x-heroicon-m-chevron-left class="size-5" /></a>
    <span class="w-36 text-center font-medium">{{ ucfirst($month->locale('pt_BR')->translatedFormat('F Y')) }}</span>
    <a class="rounded-lg border border-slate-300 bg-white px-3 py-1" href="{{ request()->fullUrlWithQuery(['mes' => $month->addMonth()->format('Y-m'), 'page' => null]) }}" aria-label="Próximo mês"><x-heroicon-m-chevron-right class="size-5" /></a>
</nav>
