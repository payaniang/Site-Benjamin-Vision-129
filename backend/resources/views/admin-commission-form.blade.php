@extends('layout')

@section('title', $commission->exists ? 'Modifier une commission' : 'Ajouter une commission')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Organisation</span><h1>{{ $commission->exists ? 'Modifier la commission' : 'Ajouter une commission' }}</h1><p>Renseignez les informations de la commission.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card commission-form-card">
            <form method="post" action="{{ $commission->exists ? route('admin.commission.update', $commission) : route('admin.commission.save') }}">
                @csrf
                @if($commission->exists)
                    @method('put')
                @endif
                <label>Nom
                    <input name="name" required maxlength="150" value="{{ old('name', $commission->name) }}">
                </label>
                <label>Description
                    <textarea name="description" rows="4">{{ old('description', $commission->description) }}</textarea>
                </label>
                <label>Responsable
                    <input name="responsible" maxlength="150" value="{{ old('responsible', $commission->responsible) }}">
                </label>
                <div class="event-editor-actions">
                    <a class="button button-secondary" href="{{ route('admin.commissions.index') }}">Annuler</a>
                    <button class="button" type="submit">{{ $commission->exists ? 'Enregistrer les modifications' : 'Ajouter la commission' }}</button>
                </div>
            </form>
        </div>
    </section>
@endsection
