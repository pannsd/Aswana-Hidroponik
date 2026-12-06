@extends('layouts.app')

@section('title', 'Laporan Inventaris - Aswana Hidroponik')
@section('screen', 'Laporan Inventaris')
@section('back', route('inventory.index'))

@section('content')
@include('inventory._styles')

@php
    $toggleUrl = fn ($target) => route('inventory.laporan', [
        'aliran' => $target,
        'dari' => $start->toDateString(),
        'sampai' => $end->toDateString(),
    ]);
@endphp

<div class="inv">
    <div class="section" style="margin-bottom: 10px">
        <div class="section-title" style="font-size: 17px; letter-spacing: -0.4px">Laporan Mingguan</div>
        <div class="section-sub">Ringkasan penggunaan barang selama 1 minggu terakhir</div>
    </div>

    <form method="GET" action="{{ route('inventory.laporan') }}" class="inv-range">
        <input type="hidden" name="aliran" value="{{ $flow }}">
        <div class="field">
            <label>Dari</label>
            <input type="date" name="dari" value="{{ $start->toDateString() }}">
        </div>
        <div class="field">
            <label>Sampai</label>
            <input type="date" name="sampai" value="{{ $end->toDateString() }}">
        </div>
        <button type="submit" class="btn sm">Terapkan</button>
    </form>

    <div class="inv-toggle">
        <a href="{{ $toggleUrl('masuk') }}" class="{{ $flow === 'masuk' ? 'on' : '' }}">
            Barang Masuk
        </a>
        <a href="{{ $toggleUrl('keluar') }}" class="{{ $flow === 'keluar' ? 'on' : '' }}">
            Barang Keluar
        </a>
    </div>

    <div class="inv-total">
        <small>Total {{ $flowLabel }}</small>
        <div class="inv-total-row">
            <b>{{ $totalItems }} Item</b>
            <span>{{ $totalQty }} total kuantitas</span>
        </div>
    </div>

    <div class="section-head">
        <div class="section-title" style="font-size: 13px">Daftar {{ $flowLabel }}</div>
        <div class="spacer"></div>
        <span class="pill line">{{ $rentang }}</span>
    </div>

    @if ($logs->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="box" />
            </span>
            <h3>Belum ada data</h3>
            <p>Tidak ada catatan {{ strtolower($flowLabel) }} pada periode ini.</p>
        </div>
    @else
        <div class="list-card" style="margin-bottom: 12px">
            @foreach ($logs as $log)
                <div class="list-row">
                    <span class="soft-icon {{ $flow === 'masuk' ? 'cat-benih' : 'cat-media' }}">
                        <x-icon name="{{ $flow === 'masuk' ? 'plus' : 'scale' }}" />
                    </span>
                    <div class="txt">
                        <b>{{ $log->item?->name ?? 'Barang dihapus' }}</b>
                        <small>
                            {{ ($log->purchase_date ?? $log->created_at)->translatedFormat('d M Y') }}
                            @if ($log->note)
                                &middot; {{ $log->note }}
                            @endif
                        </small>
                    </div>
                    <span class="inv-log-qty {{ $log->type }}">
                        {{ $flow === 'masuk' ? '+' : '-' }}{{ $log->quantity }}
                        {{ $log->item?->unit ?? '' }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="inv-info">
        <x-icon name="info" />
        <div>
            <b>Ringkasan Periode</b>
            <p>
                Laporan ini menampilkan pergerakan barang
                {{ strtolower($flowLabel) }} selama periode
                {{ $rentang }}.
            </p>
        </div>
    </div>
</div>
@endsection
