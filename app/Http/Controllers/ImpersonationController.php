<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, Agence $agence): RedirectResponse
    {
        $gerant = $agence->users()->where('role', 'gerant')->oldest('id')->first();

        if (! $gerant) {
            return back()->with('error', "Cette organisation n'a aucun compte gérant.");
        }

        $superAdminId = $request->user()->id;
        Auth::login($gerant);
        $request->session()->regenerate();
        $request->session()->put('impersonateur_id', $superAdminId);

        return redirect()->route('dashboard');
    }

    public function stop(Request $request): RedirectResponse
    {
        $id = $request->session()->pull('impersonateur_id');
        abort_unless($id, 403);

        Auth::login(User::where('role', 'super_admin')->findOrFail($id));
        $request->session()->regenerate();

        return redirect()->route('admin.organisations.index');
    }
}
