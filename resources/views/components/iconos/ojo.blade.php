{{-- La línea diagonal indica que la categoría está oculta en la carta. --}}
@props(['visible' => true])
<svg class="icono" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z" />
    <circle cx="12" cy="12" r="2.5" />
    @unless ($visible)<path d="m3 3 18 18" />@endunless
</svg>
