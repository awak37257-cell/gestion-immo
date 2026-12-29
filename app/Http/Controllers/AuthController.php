<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function connexion(Request $request)
    {
        $d = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (! Auth::attempt($d)) {
            return back()->withErrors(['email' => 'Email ou mot de passe incorrect.'])->onlyInput('email');
        }

        $user = $request->user();
        if (! $user->actif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Ce compte utilisateur a été désactivé par le gérant.'])
                ->onlyInput('email');
        }

        if ($user->role !== 'super_admin' && ! $user->agence?->estActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => "L'espace de votre organisation est suspendu ou expiré. Contactez l'administrateur pour le renouveler."])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($user->estLectureSeule()) {
            return redirect()->route('espace.index');
        }

        return redirect()->intended('/accueil');
    }

    public function deconnexion(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/connexion');
    }
}
