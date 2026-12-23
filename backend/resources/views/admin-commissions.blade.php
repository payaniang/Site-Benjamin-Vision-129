@extends('layout')

@section('title', 'Gestion des commissions')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Organisation</span><h1>Commissions</h1><p>Chaque commission, ses membres et ses comptes rendus sont regroupés ici.</p></div>
        <a class="button" href="{{ route('admin.commission.create') }}">+ Ajouter une commission</a>
    </section>

    <section class="section admin-page-content commission-list">
        @forelse($commissions as $commission)
            <article class="commission-list-card">
                <header class="commission-list-heading">
                    <div>
                        <h2>{{ $commission->name }}</h2>
                        @if($commission->description)<p>{{ $commission->description }}</p>@endif
                        @if($commission->responsible)<small>Responsable : {{ $commission->responsible }}</small>@endif
                    </div>
                    <div class="commission-list-actions">
                        <a class="button button-secondary small-button" href="{{ route('admin.commission.edit', $commission) }}">Modifier</a>
                        <a class="button button-secondary small-button" href="{{ route('admin.member.create', ['commission_id' => $commission->id]) }}">Ajouter un membre</a>
                        <a class="button button-secondary small-button" href="{{ route('admin.followups.index', ['commission_id' => $commission->id]) }}">Ajouter un suivi</a>
                        <a class="danger commission-delete-link" href="{{ route('admin.commission.confirm-delete', $commission) }}">Supprimer</a>
                    </div>
                </header>

                <section class="commission-list-members">
                    <h3>Membres ({{ $commission->members->count() }})</h3>
                    @forelse($commission->members as $member)
                        <div class="commission-member-row">
                            <div class="commission-member-identity">
                                @include('partials.profile-avatar', ['profileName' => $member->first_name.' '.$member->last_name, 'photoPath' => $member->profile_photo_path, 'sizeClass' => 'member-avatar'])
                                <span>{{ $member->first_name }} {{ $member->last_name }} · @include('partials.admin-whatsapp-link', ['phone' => $member->phone, 'displayPhone' => '+221 '.$member->phone, 'label' => $member->first_name.' '.$member->last_name])</span>
                            </div>
                            <div class="admin-post-actions">
                                <a class="button button-secondary small-button" href="{{ route('admin.member.edit', $member) }}">Modifier</a>
                                <form method="post" action="{{ route('admin.member.delete', $member) }}" onsubmit="return confirm('Supprimer ce membre ?')">
                                    @csrf
                                    @method('delete')
                                    <button class="danger" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="muted">Aucun membre affecté à cette commission.</p>
                    @endforelse
                </section>

                <section class="commission-list-followups">
                    <h3>Comptes rendus et documents ({{ $commission->followUps->count() }})</h3>
                    @forelse($commission->followUps as $followUp)
                        @include('partials.followup-entry', ['followUp' => $followUp])
                    @empty
                        <p class="muted">Aucun suivi enregistré pour cette commission.</p>
                    @endforelse
                </section>
            </article>
        @empty
            <div class="empty">Aucune commission pour le moment. Utilisez « Ajouter une commission » pour en créer une.</div>
        @endforelse
    </section>
@endsection
