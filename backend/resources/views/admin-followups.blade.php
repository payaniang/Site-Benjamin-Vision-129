@extends('layout')

@section('title', 'Suivis des commissions')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Espace réservé aux administrateurs</span><h1>Suivis des commissions</h1><p>Comptes rendus, constats et documents sont classés par commission et restent privés.</p></div>
    </section>

    <section class="section admin-page-content followup-page">
        <div class="admin-card followup-create">
            <h2>Ajouter un compte rendu</h2>
            <p class="muted">Enregistré sous le nom de <strong>{{ auth()->user()->name }}</strong>.</p>
            <form method="post" action="{{ route('admin.followups.store') }}" enctype="multipart/form-data">
                @csrf
                <label>Commission
                    <select name="commission_id" required>
                        <option value="">Choisir une commission</option>
                        @foreach($commissions as $commission)
                            <option value="{{ $commission->id }}" @selected(old('commission_id', $selectedCommissionId) == $commission->id)>{{ $commission->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Titre
                    <input name="title" required maxlength="180" value="{{ old('title') }}" placeholder="Ex. Réunion de préparation">
                </label>
                <label>Compte rendu
                    <textarea name="report" rows="5" placeholder="Résumé des actions ou de la réunion">{{ old('report') }}</textarea>
                </label>
                <label>Constats
                    <textarea name="observations" rows="4" placeholder="Observations et points à suivre">{{ old('observations') }}</textarea>
                </label>
                <label>Document ou autre fichier <span class="optional">(PDF, document, image…)</span>
                    <input type="file" name="attachment">
                </label>
                <button class="button" type="submit">Enregistrer le suivi <span>↗</span></button>
            </form>
        </div>

        <div class="admin-card followup-history">
            <h2>Historique par commission</h2>
            @forelse($commissions as $commission)
                <section class="followup-commission">
                    <h3>{{ $commission->name }}</h3>
                    @forelse($commission->followUps as $followUp)
                        @include('partials.followup-entry', ['followUp' => $followUp])
                    @empty
                        <p class="muted">Aucun suivi pour le moment.</p>
                    @endforelse
                </section>
            @empty
                <p class="muted">Créez d’abord une commission avant d’ajouter un suivi.</p>
            @endforelse

            @foreach($unassignedFollowUps as $commissionName => $archivedFollowUps)
                <section class="followup-commission">
                    <h3>{{ $commissionName }} · archives</h3>
                    @foreach($archivedFollowUps as $followUp)
                        @include('partials.followup-entry', ['followUp' => $followUp])
                    @endforeach
                </section>
            @endforeach
        </div>
    </section>
@endsection
