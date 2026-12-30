<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão Financeira</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    @auth
        <header class="sticky top-0 z-10 border-b border-black/5 bg-white/70 backdrop-blur-xl backdrop-saturate-150">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-3">
                <x-brand />
                <nav class="order-last flex w-full gap-1 rounded-full bg-black/5 p-1 text-sm sm:order-none sm:mx-auto sm:w-auto">
                    @foreach (['dashboard' => ['Painel', 'squares-2x2'], 'transactions.index' => ['Lançamentos', 'arrows-right-left'], 'settings' => ['Planejamento', 'adjustments-horizontal']] as $route => [$label, $icon])
                        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                            class="flex flex-1 items-center justify-center gap-1.5 rounded-full px-2 sm:px-4 py-1.5 transition {{ request()->routeIs($route) ? 'bg-white font-medium shadow-sm' : 'text-muted hover:text-ink' }}">
                            <x-dynamic-component :component="'heroicon-o-'.$icon" class="hidden size-4 sm:block" />{{ $label }}
                        </a>
                    @endforeach
                </nav>
                <form method="post" action="{{ route('logout') }}" class="ml-auto sm:ml-0">@csrf
                    <button class="icon-btn text-muted" title="Sair" aria-label="Sair"><x-heroicon-o-arrow-right-start-on-rectangle class="size-5" /></button>
                </form>
            </div>
        </header>
        <main class="mx-auto max-w-6xl px-5 py-8">
            @if (session('status')) <p role="status" class="mb-5 flex items-center gap-2 rounded-2xl bg-white px-4 py-3 text-sm shadow-sm"><x-heroicon-s-check-circle class="size-5 text-emerald-600" />{{ session('status') }}</p> @endif
            @if ($errors->any()) <div role="alert" class="mb-5 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
            {{ $slot }}
        </main>
    @else
        <main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center px-5 py-10">{{ $slot }}</main>
    @endauth
</body>
</html>
