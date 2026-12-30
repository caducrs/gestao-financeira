<x-layout>
    <h1 class="mb-6 text-center text-3xl font-semibold tracking-tight">Criar conta</h1>
    <form method="post" action="{{ route('register') }}" class="card space-y-3">@csrf
        <input class="field" name="name" value="{{ old('name') }}" placeholder="Nome" aria-label="Nome" required>
        <input class="field" type="email" name="email" value="{{ old('email') }}" placeholder="E-mail" aria-label="E-mail" required>
        <input class="field" type="password" name="password" placeholder="Senha (mínimo 8)" aria-label="Senha" required>
        <input class="field" type="password" name="password_confirmation" placeholder="Repita a senha" aria-label="Repita a senha" required>
        @foreach ($errors->all() as $error) <p class="text-sm text-rose-700">{{ $error }}</p> @endforeach
        <button class="btn w-full">Cadastrar</button>
    </form>
    <p class="mt-5 text-center"><a class="link" href="{{ route('login') }}">Já tenho conta</a></p>
</x-layout>
