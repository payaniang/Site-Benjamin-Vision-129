@extends('layout')

@section('title', 'Actualités et publications — Benjamin Vision 129')

@section('content')
    <section class="page-hero publication-page-hero">
        <div>
            <a class="publication-back-link" href="{{ route('home') }}" data-history-back>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m7 7-7-7 7-7"/>
                </svg>
                Retour à la page précédente
            </a>
            <span class="eyebrow">La vie de l’association</span>
            <h1>Toutes les actualités<br><em>et publications</em></h1>
            <p>Retrouvez les informations, annonces et publications de Benjamin Vision 129.</p>
        </div>
    </section>

    <section class="section publication-section publication-page-section" aria-label="Toutes les publications">
        <div class="publication-stream">
            @forelse($posts as $post)
                @include('partials.publication-card', ['post' => $post, 'showDownload' => true])
            @empty
                <p class="empty">Aucune actualité publiée pour le moment.</p>
            @endforelse
        </div>
    </section>
@endsection
