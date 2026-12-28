@extends('layouts.app')

@section('title', 'Detail Pesanan - Aswana Hidroponik')
@section('screen', 'Detail Pesanan')
@section('back', route('pesanan'))

@section('content')
@include('orders._styles')

@php
    $statusLabels = [
        'perlu_dipersiapkan' => 'Perlu Dipersiapkan',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai & Diterima',
        'dibatalkan' => 'Dibatalkan',
    ];
    $statusKey = isset($statusLabels[$order->status]) ? $order->status : 'perlu_dipersiapkan';
    $badgeClass = 'ord-badge-'.$statusKey;

    $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    $date = \Carbon\Carbon::parse($order->tanggal_pesanan);
    $tanggalLabel = $date->format('j').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
@endphp

<div class="ord">
    <article class="ord-card ord-detail-card">
        <div class="ord-info">
            <div class="ord-headline">
                <span class="ord-code">#ORD-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</span>
                <span class="ord-badge {{ $badgeClass }}">{{ $statusLabels[$statusKey] }}</span>
            </div>
            <div class="ord-detail-name">{{ $order->nama_penerima }}</div>
            <div class="ord-items">
                {{ $order->items->map(fn ($item) => $item->nama_tanaman.' ('.$item->jumlah_ikat.' ikat)')->implode(', ') ?: $order->nama_pesanan }}
            </div>
            <div class="ord-date">
                <x-icon name="clock" />
                <span>{{ $tanggalLabel }} &bull; {{ substr((string) $order->jam_pesanan, 0, 5) }} WIB</span>
            </div>
        </div>
        <div class="ord-side">
            <div class="ord-price">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</div>
        </div>
    </article>

    <div class="ord-detail-meta">
        <div>
            <span>Nama Pesanan</span>
            <b>{{ $order->nama_pesanan }}</b>
        </div>
        <div>
            <span>Jenis &amp; Jumlah</span>
            <b>{{ $order->total_jenis }} jenis &bull; {{ $order->total_ikat }} ikat</b>
        </div>
        <div>
            <span>Dicatat Oleh</span>
            <b>{{ $order->user?->name ?? '—' }}</b>
        </div>
    </div>

    <div class="ord-detail-actions">
        <a href="{{ route('pesanan.edit', $order) }}" class="btn block">Edit Pesanan</a>

        @if ($statusKey !== 'dibatalkan')
            <form method="POST" action="{{ route('pesanan.destroy', $order) }}" id="cancelOrderForm">
                @csrf
                @method('DELETE')
                <button type="submit" class="ord-detail-cancel">Batalkan Pesanan</button>
            </form>
        @endif

        <a href="{{ route('pesanan') }}" class="ord-detail-back">Kembali ke daftar pesanan</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('cancelOrderForm');
        if (!form) return;

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const button = form.querySelector('button[type="submit"]');
            if (!button || button.disabled) return;

            window.appConfirm('Batalkan pesanan ini?').then(function (ok) {
                if (!ok) return;
                button.disabled = true;
                button.textContent = 'Membatalkan...';
                HTMLFormElement.prototype.submit.call(form);
            });
        });
    })();
</script>
@endpush
