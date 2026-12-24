@php
    $hasError = session()->has('error');
    $hasValidation = ($errors ?? null)?->any();
    $isError = $hasError || $hasValidation;
    $hasSuccess = session()->has('success');

    $title = $hasError
        ? session('error')
        : ($hasValidation ? 'Data belum bisa disimpan' : session('success'));
    $detail = $hasError
        ? null
        : ($hasValidation ? $errors->first() : session('toast_detail'));
    $actionUrl = $hasError || $hasValidation ? null : session('toast_action_url');
    $actionLabel = session('toast_action_label', 'Lihat Detail');
    $duration = $isError ? 0 : ($actionUrl ? 4000 : 3000);
@endphp

@if ($isError || $hasSuccess)
    <div class="toast {{ $isError ? 'err' : 'ok' }}"
        id="appToast"
        role="{{ $isError ? 'alert' : 'status' }}"
        aria-live="{{ $isError ? 'assertive' : 'polite' }}"
        data-duration="{{ $duration }}">
        <span class="toast-ico">
            <x-icon name="{{ $isError ? 'alert' : 'check' }}" />
        </span>
        <div class="toast-body">
            <b>{{ $title }}</b>
            @if ($detail)
                <small>{{ $detail }}</small>
            @endif
            @if ($actionUrl)
                <a href="{{ $actionUrl }}" class="toast-action">{{ $actionLabel }}</a>
            @endif
        </div>
        <button type="button" class="toast-close" aria-label="Tutup notifikasi" data-toast-close>
            <x-icon name="close" />
        </button>
    </div>

    @push('scripts')
    <script>
        (function () {
            var toast = document.getElementById('appToast');
            if (!toast) return;

            var duration = parseInt(toast.getAttribute('data-duration'), 10) || 0;
            var timer = null;

            function hide() {
                if (toast.classList.contains('is-leaving')) return;
                clearTimeout(timer);
                toast.classList.add('is-leaving');
                toast.addEventListener('animationend', function () { toast.remove(); }, { once: true });
                setTimeout(function () { toast.remove(); }, 250);
            }

            function start() {
                if (!duration) return;
                clearTimeout(timer);
                timer = setTimeout(hide, duration);
            }

            var close = toast.querySelector('[data-toast-close]');
            if (close) close.addEventListener('click', hide);

            toast.addEventListener('pointerdown', function () { clearTimeout(timer); });
            toast.addEventListener('pointerup', start);
            toast.addEventListener('pointercancel', start);

            start();
        })();
    </script>
    @endpush
@endif
