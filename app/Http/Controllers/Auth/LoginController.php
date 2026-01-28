<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('conversaciones.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'usuario'  => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt(['usuario' => $data['usuario'], 'password' => $data['password']], $remember)) {
            $request->session()->regenerate();

            $user = Auth::user();
            if (!empty($user?->optica_id)) {
                $request->session()->put('optica_id', $user->optica_id);
            } else {
                $request->session()->forget('optica_id');
            }

            return redirect()->intended(route('conversaciones.index'));
        }

        return back()
            ->withErrors(['usuario' => 'Usuario o contraseña incorrectos.'])
            ->withInput($request->only('usuario'));
    }

    public function logout(Request $request)
    {
        Auth::guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
