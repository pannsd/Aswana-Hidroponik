@props(['target'])

<button type="button" class="pw-toggle" data-pw-toggle="{{ $target }}"
        aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="{{ $target }}">
    {{-- Default: mata tertutup / bersilang (password tersembunyi) --}}
    <svg class="pw-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path class="pw-slash" d="M3 3l18 18"/>
        <path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.4 4.2"/>
        <path d="M6.6 6.6A17.7 17.7 0 0 0 2 12s3.5 7 10 7a10.7 10.7 0 0 0 4.4-.9"/>
        <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
    </svg>
    {{-- Saat diklik: mata terbuka (password terlihat) --}}
    <svg class="pw-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>
</button>
