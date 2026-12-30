<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        return $this->enter($request);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::login(User::create($data));

        return $this->enter($request);
    }

    public function demo(Request $request, DemoData $demo): RedirectResponse
    {
        Auth::login($demo->create());

        return $this->enter($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
