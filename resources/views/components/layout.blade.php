<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestão Financeira</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    @auth
        <div class="md:flex">
            <aside class="flex flex-wrap items-center gap-1 bg-slate-900 p-4 text-sm text-slate-300 md:min-h-screen md:w-56 md:flex-col md:items-stretch">
                <p class="mr-4 text-base font-bold text-white md:mb-6 md:mr-0">◆ Gestão Financeira</p>
                @foreach (['dashboard' => 'Painel', 'transactions.index' => 'Lançamentos', 'settings' => 'Planejamento'] as $route => $label)
                    <a href="{{ route($route) }}" class="rounded-lg px-3 py-2 {{ request()->routeIs($route) ? 'bg-white/10 text-white' : 'hover:bg-white/5' }}">{{ $label }}</a>
                @endforeach
                <form method="post" action="{{ route('logout') }}" class="ml-auto md:ml-0 md:mt-auto">@csrf
                    <button class="cursor-pointer px-3 py-2 text-slate-400 hover:text-white">Sair</button>
                </form>
            </aside>
            <main class="min-w-0 flex-1 p-4 md:p-8">
                @if (session('status')) <p role="status" class="mb-4 rounded-lg bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</p> @endif
                @if ($errors->any()) <div role="alert" class="mb-4 rounded-lg bg-rose-50 px-4 py-2 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div> @endif
                {{ $slot }}
            </main>
        </div>
    @else
        <main class="mx-auto max-w-sm px-4 py-16">{{ $slot }}</main>
    @endauth
</body>
</html>
