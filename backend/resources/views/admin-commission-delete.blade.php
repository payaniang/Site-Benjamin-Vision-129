@extends('layout')

@section('title', 'Supprimer une commission')

@section('content')
    <section class="admin-page-heading">
        <div><span class="eyebrow">Confirmation</span><h1>Supprimer la commission</h1><p>Vérifiez les conséquences avant de confirmer.</p></div>
    </section>

    <section class="section admin-page-content">
        <div class="admin-card commission-delete-card">
            <h2>{{ $commission->name }}</h2>
            <p>Les membres resteront dans le registre, mais ne seront plus affectés à cette commission. Les suivis déjà enregistrés seront conservés dans les archives.</p>
            <div class="event-editor-actions">
                <a class="button button-secondary" href="{{ route('admin.commissions.index') }}">Annuler</a>
                <form method="post" action="{{ route('admin.commission.delete', $commission) }}">
                    @csrf
                    @method('delete')
                    <button class="danger" type="submit">Confirmer la suppression</button>
                </form>
            </div>
        </div>
    </section>
@endsection
