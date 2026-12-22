@extends('layout')

@section('title', 'Demandes d’adhésion')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Adhésions</span><h1>Demandes reçues</h1><p>Accepter une demande ajoute le membre et active son compte avec le mot de passe choisi lors de l’inscription. Cliquez sur un numéro pour ouvrir WhatsApp ; si le numéro n’y est pas inscrit, WhatsApp l’indiquera.</p></div>
    </section>

    <section class="section admin-page-content">
        @forelse($applications as $application)
            <article class="application application-card">
                <div class="application-details">
                    <b>{{ $application->first_name }} {{ $application->last_name }}</b>
                    <span>{{ $application->age ? $application->age.' ans · ' : '' }}@include('partials.admin-whatsapp-link', ['phone' => $application->phone, 'displayPhone' => '+221 '.$application->phone, 'label' => $application->first_name.' '.$application->last_name]) · {{ $application->city }}</span>
                </div>
                <span class="status-pill status-{{ $application->status }}">{{ ucfirst($application->status) }}</span>
                <div class="application-actions">
                    @if($application->status !== 'acceptee')
                        <form method="post" action="{{ route('admin.application.review', $application) }}">
                            @csrf
                            @method('patch')
                            <input type="hidden" name="status" value="acceptee">
                            <button class="button small-button" type="submit">Accepter et ajouter comme membre</button>
                        </form>
                    @else
                        <span class="accepted-note">Ajoutée à la liste des membres ✓</span>
                    @endif
                    @if($application->status !== 'refusee')
                        <form method="post" action="{{ route('admin.application.review', $application) }}">
                            @csrf
                            @method('patch')
                            <input type="hidden" name="status" value="refusee">
                            <button class="danger" type="submit">Refuser</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty">Aucune demande reçue pour le moment.</div>
        @endforelse
    </section>
@endsection
