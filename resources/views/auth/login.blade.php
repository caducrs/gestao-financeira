<x-layout>
    <h1 class="mb-6 text-center text-2xl font-bold">◆ Gestão Financeira</h1>
    <div class="card space-y-4">
        <form method="post" action="{{ route('demo') }}">@csrf
            <button class="btn w-full !bg-blue-600">Entrar na demonstração</button>
        </form>
        <p class="text-center text-xs text-slate-500">Cria uma conta temporária com dados fictícios, apagada em 24h.</p>
        <hr class="border-slate-200">
        <form method="post" action="{{ route('login') }}" class="space-y-3">@csrf
            <label class="block text-sm">E-mail<input class="field" type="email" name="email" value="{{ old('email') }}" required></label>
            <label class="block text-sm">Senha<input class="field" type="password" name="password" required></label>
            @error('email') <p class="text-sm text-rose-700">{{ $message }}</p> @enderror
            <button class="btn w-full">Entrar</button>
        </form>
        <p class="text-center text-sm"><a class="link" href="{{ route('register') }}">Criar uma conta</a></p>
    </div>
</x-layout>
