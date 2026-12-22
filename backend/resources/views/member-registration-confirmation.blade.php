@extends('layout')

@section('title', 'Demande envoyée — Benjamin Vision 129')

@section('content')
    <section class="registration-confirmation">
        <div class="registration-confirmation-content">
            <div class="registration-confirmation-message">
                <h1>Demande envoyée.</h1>
                <p data-member-approval-check="{{ route('member.registration.check') }}" role="status" aria-live="polite">
                    Le statut de votre demande sera actualisé automatiquement ici.
                </p>
            </div>
            <a class="button" href="{{ route('home') }}">← Retour à l’accueil</a>
        </div>
    </section>
@endsection
