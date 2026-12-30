<?php

namespace App\Http\Controllers;

use App\Models\AccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:agence,proprietaire'],
            'formule' => ['required', 'in:essai,standard,pro'],
            'nom_agence' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:150'],
            'telephone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        AccountRequest::create($data);

        return redirect('/#demande')
            ->with('request_status', 'Votre demande a été envoyée. Notre équipe vous contactera pour créer vos accès.');
    }
}
