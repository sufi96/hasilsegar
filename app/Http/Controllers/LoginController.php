<?php

namespace App\Http\Controllers;

use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_TRIES = 5;

    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']], [], ['login' => 'email or phone number']);
        $login = str_contains($data['login'], '@') ? ['email' => Str::lower(trim($data['login']))] : ['phone_key' => Phone::key($data['login']) ?? '-'];
        $key = 'login:'.current($login).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            throw ValidationException::withMessages([
                'login' => 'Too many tries. Please wait '.RateLimiter::availableIn($key).' seconds, then try again.',
            ]);
        }

        if (! Auth::attempt($login + ['password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['login' => 'Those details do not match an account. Please try again.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        // Always the role's own home: a remembered link may belong to another role.
        return redirect()->route($request->user()->role->homeRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
