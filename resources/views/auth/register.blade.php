<x-layout>
    <h1 class="mb-6 text-center text-2xl font-bold">Criar conta</h1>
    <form method="post" action="{{ route('register') }}" class="card space-y-3">@csrf
        <label class="block text-sm">Nome<input class="field" name="name" value="{{ old('name') }}" required></label>
        <label class="block text-sm">E-mail<input class="field" type="email" name="email" value="{{ old('email') }}" required></label>
        <label class="block text-sm">Senha (mínimo 8)<input class="field" type="password" name="password" required></label>
        <label class="block text-sm">Repita a senha<input class="field" type="password" name="password_confirmation" required></label>
        @foreach ($errors->all() as $error) <p class="text-sm text-rose-700">{{ $error }}</p> @endforeach
        <button class="btn w-full">Cadastrar</button>
        <p class="text-center text-sm"><a class="link" href="{{ route('login') }}">Já tenho conta</a></p>
    </form>
</x-layout>
