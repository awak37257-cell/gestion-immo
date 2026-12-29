<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgenceActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->role === 'super_admin') {
            return redirect()->route('admin.index');
        }

        abort_unless($user->agence, 403);

        // Le super-admin en mode assistance peut entrer dans un espace bloqué.
        if (! $user->agence->estActive() && ! $request->session()->has('impersonateur_id')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => "Votre abonnement est expiré ou suspendu. Contactez l'administrateur.",
            ]);
        }

        return $next($request);
    }
}
