<style>
    .pw-wrap { position: relative; }
    .pw-wrap .field,
    .pw-wrap input { padding-right: 46px; }
    .pw-toggle {
        position: absolute;
        top: 50%;
        right: 6px;
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        padding: 0;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: var(--placeholder, #8a918c);
        cursor: pointer;
        transform: translateY(-50%);
    }
    .pw-toggle:hover { background: #eef3ee; color: var(--primary, #063320); }

    .pw-toggle svg {
        position: absolute;
        inset: 0;
        margin: auto;
        width: 19px;
        height: 19px;
        transition: opacity .2s ease, transform .2s ease;
    }

    /* Default: mata tertutup tampil, mata terbuka tersembunyi */
    .pw-toggle .pw-eye-off { opacity: 1; transform: scale(1); }
    .pw-toggle .pw-eye { opacity: 0; transform: scale(.7); }

    /* Garis silang "terbuka" saat password diperlihatkan */
    .pw-toggle .pw-slash {
        stroke-dasharray: 26;
        stroke-dashoffset: 0;
        transition: stroke-dashoffset .2s ease;
    }

    .pw-toggle.is-visible .pw-eye-off { opacity: 0; transform: scale(.85) rotate(-12deg); }
    .pw-toggle.is-visible .pw-eye { opacity: 1; transform: scale(1); }
    .pw-toggle.is-visible .pw-slash { stroke-dashoffset: 26; }

    @media (prefers-reduced-motion: reduce) {
        .pw-toggle svg,
        .pw-toggle .pw-slash { transition: none; }
    }
</style>
