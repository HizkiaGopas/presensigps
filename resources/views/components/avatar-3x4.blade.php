@props([
    'src' => null,
    'nama' => '',
    'variant' => 'topbar',
    'alt' => null,
])

@php
    $bersihNama = trim((string) preg_replace('/\b(prof|dr|ir|h|hj|drs|dra|kolonel|letkol|mayjen|laksma|marsda|lettu|pratu|penata|muda|tk|gol|pppk|s\.?kom|s\.?t|m\.?kom|m\.?t|m\.?han|m\.?si|ph\.?d)\b\.?/iu', ' ', (string) $nama));
    $kata = preg_split('/[^\p{L}\p{N}]+/u', $bersihNama, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($kata) >= 2) {
        $inisial = mb_strtoupper(mb_substr($kata[0], 0, 1) . mb_substr($kata[1], 0, 1));
    } elseif (count($kata) === 1) {
        $inisial = mb_strtoupper(mb_substr($kata[0], 0, 2));
    } else {
        $inisial = 'UN';
    }
    $variantClass = 'pt-photo-3x4--' . $variant;
    $altText = $alt ?? ($nama !== '' ? 'Foto ' . $nama : 'Foto profil');
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $altText }}" {{ $attributes->merge(['class' => 'pt-photo-3x4 ' . $variantClass]) }}>
@else
    <span role="img" aria-label="{{ $altText }}" {{ $attributes->merge(['class' => 'pt-avatar-initials ' . $variantClass]) }}>{{ $inisial }}</span>
@endif
