<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $cred = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $cred['email'] = Str::lower(trim($cred['email']));
        $clave = $cred['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages(['email' => 'Demasiados intentos. Probá de nuevo en '.RateLimiter::availableIn($clave).' segundos.']);
        }
        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            RateLimiter::hit($clave, 60);
            throw ValidationException::withMessages(['email' => 'Email o contraseña incorrectos.']);
        }
        RateLimiter::clear($clave);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
