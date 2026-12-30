@props(['month'])
<nav class="flex items-center gap-1 rounded-full bg-white p-1 text-sm shadow-sm" aria-label="Mês">
    <a class="icon-btn" href="{{ request()->fullUrlWithQuery(['mes' => $month->subMonth()->format('Y-m'), 'page' => null]) }}" aria-label="Mês anterior"><x-heroicon-m-chevron-left class="size-4" /></a>
    <span class="w-32 text-center font-medium">{{ ucfirst($month->locale('pt_BR')->translatedFormat('F Y')) }}</span>
    <a class="icon-btn" href="{{ request()->fullUrlWithQuery(['mes' => $month->addMonth()->format('Y-m'), 'page' => null]) }}" aria-label="Próximo mês"><x-heroicon-m-chevron-right class="size-4" /></a>
</nav>
