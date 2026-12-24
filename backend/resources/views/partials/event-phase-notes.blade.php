@if($phaseRecord?->notes || $phaseRecord?->report || $phaseRecord?->observations)
    <div class="event-phase-summary">
        @if($phaseRecord?->notes)
            <p><strong>Notes :</strong> {{ $phaseRecord->notes }}</p>
        @endif
        @if($phaseRecord?->report)
            <p><strong>Compte rendu :</strong> {{ $phaseRecord->report }}</p>
        @endif
        @if($phaseRecord?->observations)
            <p><strong>Constats :</strong> {{ $phaseRecord->observations }}</p>
        @endif
    </div>
@endif
