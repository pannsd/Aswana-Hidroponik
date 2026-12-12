@extends('layouts.app')

@section('title', 'Input Pesanan Baru - Aswana Hidroponik')
@section('screen', 'Input Pesanan Baru')
@section('back', route('pesanan'))

@section('content')
@include('orders._styles')

@php
    $rows = array_values(old('items', [['nama_tanaman' => '', 'jumlah_ikat' => 1]]));
@endphp

@include('orders._form', [
    'action' => route('pesanan.store'),
    'order' => null,
    'rows' => $rows,
    'commodities' => $commodities,
    'submitLabel' => 'Simpan Data Pesanan',
])

@if ($todayOrders->isNotEmpty())
    <div class="ord-history">
        <div class="ord-history-head">
            <x-icon name="clock" />
            <b>Riwayat Input Hari Ini</b>
            <span class="ord-history-count">{{ $todayOrders->count() }} Pesanan</span>
        </div>

        @foreach ($todayOrders as $order)
            <div class="ord-history-card">
                <span class="ord-history-ico">
                    <x-icon name="{{ $loop->even ? 'receipt' : 'box' }}" />
                </span>
                <div class="ord-history-info">
                    <b>{{ $order->nama_penerima }} &bull; {{ $order->items->map(fn ($item) => $item->nama_tanaman)->implode(', ') }}</b>
                    <small>
                        Rp {{ number_format($order->total_harga, 0, ',', '.') }} &bull;
                        {{ $order->total_jenis }} jenis &bull;
                        {{ $order->total_ikat }} ikat &bull;
                        {{ substr($order->jam_pesanan, 0, 5) }} WIB
                    </small>
                </div>
                <span class="ord-history-badge">Tersimpan</span>
            </div>
        @endforeach
    </div>
@endif
@endsection
