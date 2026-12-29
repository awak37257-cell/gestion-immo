<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_if($request->session()->has('impersonateur_id'), 403);
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'telephone' => ['required', 'string', 'max:30'],
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        // Seul le gérant modifie les coordonnées de l'organisation.
        if ($user->role === 'gerant') {
            $user->agence->update(['telephone' => $data['telephone']]);
        }

        return redirect()->route('settings')->with('status', 'Profil mis à jour.');
    }

    public function password(Request $request): RedirectResponse
    {
        abort_if($request->session()->has('impersonateur_id'), 403);

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('settings')->with('status', 'Mot de passe modifié.');
    }
}
