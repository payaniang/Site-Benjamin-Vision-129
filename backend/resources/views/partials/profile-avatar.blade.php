@php
    $profileName = trim($profileName ?? '');
    $photoPath = $photoPath ?? null;
    $sizeClass = $sizeClass ?? '';
    $initials = collect(preg_split('/\s+/', $profileName) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
@if($photoPath)
    @php($photoUrl = app(\App\Support\VercelBlobStorage::class)->publicUrl($photoPath))
    <button class="profile-avatar {{ $sizeClass }} profile-avatar-trigger" type="button"
        data-profile-photo="{{ $photoUrl }}"
        data-profile-name="{{ $profileName }}"
        aria-label="Agrandir la photo de profil de {{ $profileName }}">
        <img data-lazy-src="{{ $photoUrl }}" alt="" loading="lazy" decoding="async">
        <noscript><img src="{{ $photoUrl }}" alt=""></noscript>
    </button>
@else
    <span class="profile-avatar {{ $sizeClass }}" role="img" aria-label="{{ $profileName ? 'Photo de profil de '.$profileName : 'Photo de profil' }}">
        <span aria-hidden="true">{{ $initials ?: '?' }}</span>
    </span>
@endif
