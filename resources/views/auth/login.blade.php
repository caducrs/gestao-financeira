<x-layout>
    <div class="mb-8 text-center">
        <span class="mx-auto mb-4 grid size-16 place-items-center rounded-[20px] bg-ink text-white shadow-xl"><x-heroicon-s-banknotes class="size-8" /></span>
        <h1 class="text-3xl font-semibold tracking-tight">Gestão Financeira</h1>
        <p class="mt-1 text-muted">Seu dinheiro, com clareza.</p>
    </div>
    <div class="card space-y-4">
        <form method="post" action="{{ route('login') }}" class="space-y-3">@csrf
            <input class="field" type="email" name="email" value="{{ old('email') }}" placeholder="E-mail" aria-label="E-mail" required>
            <input class="field" type="password" name="password" placeholder="Senha" aria-label="Senha" required>
            @error('email') <p class="text-sm text-rose-700">{{ $message }}</p> @enderror
            <button class="btn w-full">Entrar</button>
        </form>
        <form method="post" action="{{ route('demo') }}">@csrf
            <button class="btn btn-soft w-full">Entrar na demonstração</button>
        </form>
        <p class="text-center text-xs text-muted">A demonstração usa dados fictícios, apagados em 24h.</p>
    </div>
    <p class="mt-5 text-center"><a class="link" href="{{ route('register') }}">Criar uma conta</a></p>
</x-layout>
