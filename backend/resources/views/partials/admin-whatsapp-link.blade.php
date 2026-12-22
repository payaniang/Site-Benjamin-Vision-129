@php
    $normalizedPhone = \App\Support\PhoneNumber::normalize((string) $phone);
    $whatsappPhone = strlen($normalizedPhone) === 9 ? '221'.$normalizedPhone : $normalizedPhone;
@endphp
<a class="admin-whatsapp-link" href="https://wa.me/{{ $whatsappPhone }}" target="_blank" rel="noopener noreferrer"
    aria-label="Ouvrir WhatsApp pour {{ $label ?? $displayPhone ?? $phone }}"
    title="Ouvrir WhatsApp. Si ce numéro n’est pas inscrit, WhatsApp l’indiquera.">{{ $displayPhone ?? $phone }}</a>
