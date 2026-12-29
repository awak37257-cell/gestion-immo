<?php

namespace App\Http\Controllers;

use App\Models\JournalActivite;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);

        $journaux = JournalActivite::with('user')
            ->where('agence_id', $user->agence_id)
            ->latest('id')
            ->take(200)
            ->get();

        return view('journal.index', compact('journaux'));
    }
}
