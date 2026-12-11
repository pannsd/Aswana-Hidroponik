@extends('layouts.app')

@section('title', 'Laporan Inventaris - Aswana Hidroponik')
@section('page', 'Laporan Inventaris')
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

<div class="inv inv-report">
    <div class="rpt-head">
        <span class="rpt-head-icon">
            <x-icon name="calendar" />
        </span>
        <div>
            <h2>Laporan Mingguan</h2>
            <p>Ringkasan penggunaan barang selama 1 minggu terakhir</p>
        </div>
    </div>

    <details class="rpt-period">
        <summary>
            <x-icon name="calendar" />
            <span>{{ $rentang }}</span>
            <x-icon name="chevron-right" class="chev" />
        </summary>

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
    </details>

    <div class="rpt-toggle">
        <a href="{{ $toggleUrl('masuk') }}" class="{{ $flow === 'masuk' ? 'on' : '' }}">
            Barang Masuk
        </a>
        <a href="{{ $toggleUrl('keluar') }}" class="{{ $flow === 'keluar' ? 'on' : '' }}">
            Barang Keluar
        </a>
    </div>

    <div class="rpt-total">
        <small>Total {{ $flowLabel }}</small>
        <div class="rpt-total-value">
            <b>{{ $totalItems }}</b><span>Item</span>
        </div>
    </div>

    <div class="rpt-section">
        <x-icon name="list" />
        <h3>Daftar {{ $flowLabel }}</h3>
    </div>

    @if ($summary->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="box" />
            </span>
            <h3>Belum ada data</h3>
            <p>Tidak ada catatan {{ strtolower($flowLabel) }} pada periode ini.</p>
        </div>
    @else
        <div class="rpt-list">
            @foreach ($summary as $row)
                <div class="rpt-row">
                    <span class="rpt-name">{{ $row->name }}</span>
                    <span class="rpt-qty">
                        <b>{{ $row->quantity }}</b>
                        @if ($row->unit)
                            <em>{{ ucfirst($row->unit) }}</em>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
