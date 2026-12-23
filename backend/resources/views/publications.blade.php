@extends('layout')

@section('title', 'Actualités et publications — Benjamin Vision 129')

@section('content')
    <section class="page-hero publication-page-hero">
        <div>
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
