@extends('layouts.app')
@section('title', 'Journal d’activité')
@section('content')
<div class="page-head">
    <div>
        <div class="crumbs">ImmoSuite <span>/</span> Journal d’activité</div>
        <h1>Journal d’activité</h1>
        <p>Traçabilité des encaissements, modifications et suppressions effectués par votre équipe.</p>
    </div>
</div>

<section class="card data-card">
    <div class="table-tools">
        <label class="table-search">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" placeholder="Filtrer par utilisateur, action ou détail..." data-table-search>
        </label>
        <span class="table-count" data-table-count>{{ $journaux->count() }} {{ $journaux->count() > 1 ? 'événements' : 'événement' }}</span>
    </div>

    @if($journaux->isEmpty())
        <div class="empty-state">
            <h3>Aucune activité enregistrée</h3>
            <p>Les prochains encaissements, créations et suppressions apparaîtront ici.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table" data-filterable-table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Détail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($journaux as $entry)
                        @php
                            $isDelete = str_contains($entry->action, 'supprime');
                            $isPay = str_contains($entry->action, 'paiement');
                            $pill = $isDelete ? 'pill-rose' : ($isPay ? 'pill-green' : 'pill-indigo');
                        @endphp
                        <tr>
                            <td>{{ $entry->created_at?->format('d/m/Y H:i') }}</td>
                            <td>
                                <strong>{{ $entry->user->name ?? 'Système' }}</strong>
                                @if($entry->user)
                                    <span class="cell-sub">{{ ucfirst($entry->user->role) }}</span>
                                @endif
                            </td>
                            <td><span class="pill {{ $pill }}">{{ $entry->action }}</span></td>
                            <td>{{ $entry->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
