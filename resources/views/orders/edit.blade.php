@extends('layouts.app')

@section('title', 'Edit Pesanan - Aswana Hidroponik')
@section('screen', 'Edit Pesanan')
@section('back', route('pesanan.show', $order))

@section('content')
@include('orders._styles')

@php
    $rows = array_values(old('items', $order->items->map(fn ($item) => [
        'nama_tanaman' => $item->nama_tanaman,
        'jumlah_ikat' => $item->jumlah_ikat,
    ])->all()));

    if ($rows === []) {
        $rows = [['nama_tanaman' => '', 'jumlah_ikat' => 1]];
    }
@endphp

@include('orders._form', [
    'action' => route('pesanan.update', $order),
    'order' => $order,
    'rows' => $rows,
    'commodities' => $commodities,
    'submitLabel' => 'Simpan Perubahan',
])
@endsection
