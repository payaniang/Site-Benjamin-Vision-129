<article class="followup-entry">
    <div class="followup-entry-heading">
        <h4>{{ $followUp->title }}</h4>
        <div class="followup-entry-meta">
            <span>Ajouté par {{ $followUp->author_name }}</span>
            <time datetime="{{ $followUp->created_at->toIso8601String() }}">{{ $followUp->created_at->format('d.m.Y à H:i') }}</time>
        </div>
    </div>
    @if($followUp->report)<p><strong>Compte rendu :</strong> {{ $followUp->report }}</p>@endif
    @if($followUp->observations)<p><strong>Constats :</strong> {{ $followUp->observations }}</p>@endif
    @if($followUp->attachment_path)
        <div class="followup-file-actions">
            <a class="followup-file-link" href="{{ route('admin.followups.view', $followUp) }}" target="_blank" rel="noopener noreferrer">
                Ouvrir pour lire {{ $followUp->attachment_name }} ↗
            </a>
            <a class="followup-file-link" href="{{ route('admin.followups.download', $followUp) }}">
                Télécharger {{ $followUp->attachment_name }} ↧
            </a>
        </div>
    @endif
    @if($followUp->user_id === auth()->id())
        <div class="followup-owner-actions">
            <a class="button button-secondary small-button" href="{{ route('admin.followups.edit', $followUp) }}">Modifier</a>
            <form method="post" action="{{ route('admin.followups.delete', $followUp) }}" onsubmit="return confirm('Supprimer ce suivi et son fichier joint ?')">
                @csrf
                @method('delete')
                <button class="danger" type="submit">Supprimer</button>
            </form>
        </div>
    @endif
</article>
