@extends('layout')

@section('title', 'Modifier un suivi')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Suivi de commission</span><h1>Modifier le suivi</h1><p>Vous pouvez modifier uniquement les suivis que vous avez ajoutés.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card post-edit-card">
            <form method="post" action="{{ route('admin.followups.update', $followUp) }}" enctype="multipart/form-data">
                @csrf
                @method('patch')
                <label>Commission
                    <select name="commission_id" required>
                        @foreach($commissions as $commission)
                            <option value="{{ $commission->id }}" @selected(old('commission_id', $followUp->commission_id) == $commission->id)>{{ $commission->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Titre
                    <input name="title" required maxlength="180" value="{{ old('title', $followUp->title) }}">
                </label>
                <label>Compte rendu
                    <textarea name="report" rows="5">{{ old('report', $followUp->report) }}</textarea>
                </label>
                <label>Constats
                    <textarea name="observations" rows="4">{{ old('observations', $followUp->observations) }}</textarea>
                </label>
                @if($followUp->attachment_path)
                    <p class="muted">Fichier actuel : {{ $followUp->attachment_name }}</p>
                    <label class="checkbox-label"><input type="checkbox" name="remove_attachment" value="1"> Supprimer le fichier actuel</label>
                @endif
                <label>Remplacer ou ajouter un fichier
                    <input type="file" name="attachment">
                </label>
                <div class="event-editor-actions">
                    <a class="button button-secondary" href="{{ route('admin.followups.index') }}">Annuler</a>
                    <button class="button" type="submit">Enregistrer les modifications <span>↗</span></button>
                </div>
            </form>
        </div>
    </section>
@endsection
