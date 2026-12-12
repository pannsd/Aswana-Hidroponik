@extends('layouts.app')

@section('title', 'Input Pesanan Baru - Aswana Hidroponik')
@section('screen', 'Input Pesanan Baru')
@section('back', route('pesanan'))

@section('content')
@include('orders._styles')

@php
    $rows = array_values(old('items', [['nama_tanaman' => '', 'jumlah_ikat' => 1]]));
    $totalJenis = count($rows);
    $totalIkat = collect($rows)->sum(fn ($row) => (int) ($row['jumlah_ikat'] ?? 0));
@endphp

<form method="POST" action="{{ route('pesanan.store') }}" class="ord-form" id="orderForm">
    @csrf

    <div class="ord-intro">
        <b>Pencatatan Pesanan Konsumen</b>
        <p>Catat pesanan panen sayuran hidroponik untuk penjadwalan packing dan distribusi.</p>
    </div>

    <div class="ord-form-head">
        <b>Formulir Data Pesanan</b>
        <span><span class="req">*</span> Wajib diisi</span>
    </div>

    @if ($errors->any())
        <div class="alert err">
            <x-icon name="alert" />
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="field">
        <div class="label-row">
            <label for="nama_pesanan">Nama Pesanan <span class="req">*</span></label>
            <span class="label-hint">ID/Keterangan Order</span>
        </div>
        <input type="text" id="nama_pesanan" name="nama_pesanan"
            value="{{ old('nama_pesanan') }}"
            placeholder="Contoh: Order Resto Sehat Alami / Catering #04" required>
    </div>

    <div class="field">
        <div class="label-row">
            <label>Nama Tanaman <span class="req">*</span></label>
            <span class="label-hint">Pilihan Komoditas</span>
        </div>

        <div class="ord-block">
            <div class="ord-block-head">
                <span>Daftar Pesanan (Jenis Sayur) <span class="req">*</span></span>
                <span class="pill green" id="jenisBadge">{{ $totalJenis }} jenis</span>
            </div>

            <div id="itemRows">
                @foreach ($rows as $index => $row)
                    <div class="ord-row">
                        <div class="ord-col">
                            <small>Jenis Tanaman</small>
                            <select name="items[{{ $index }}][nama_tanaman]" required>
                                <option value="">Nama Tanaman</option>
                                @foreach ($commodities as $commodity)
                                    <option value="{{ $commodity }}" {{ ($row['nama_tanaman'] ?? '') === $commodity ? 'selected' : '' }}>
                                        {{ $commodity }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ord-col">
                            <small>Jumlah <span class="req">*</span></small>
                            <div class="ord-qty-wrap">
                                <input type="number" name="items[{{ $index }}][jumlah_ikat]"
                                    min="1" value="{{ (int) ($row['jumlah_ikat'] ?? 1) }}" required>
                                <span>ikat</span>
                            </div>
                        </div>
                        <button type="button" class="ord-del" aria-label="Hapus jenis sayur">
                            <x-icon name="trash" />
                        </button>
                    </div>
                @endforeach
            </div>

            <button type="button" class="ord-add" id="addRow">
                <x-icon name="plus" />
                Tambah Jenis Sayur
            </button>
        </div>
    </div>

    <div class="ord-summary">
        <b>Ringkasan Pesanan</b>
        <div class="ord-sum-row">
            <span>Total Jenis Sayur</span>
            <b id="totalJenis">{{ $totalJenis }} jenis</b>
        </div>
        <div class="ord-sum-row">
            <span>Total Jumlah Pesanan</span>
            <b id="totalIkat">{{ $totalIkat }} ikat</b>
        </div>
    </div>

    <div class="field">
        <div class="label-row">
            <label for="total_harga">Keterangan Harga <span class="req">*</span></label>
        </div>
        <div class="ord-prefix">
            <span>Rp</span>
            <input type="text" id="total_harga" name="total_harga" inputmode="numeric"
                value="{{ old('total_harga') }}" placeholder="Contoh: 375.000" required>
        </div>
        <div class="hint">Total Nilai Pesanan (Estimasi acuan Rp 25.000 / kg)</div>
    </div>

    <div class="field">
        <div class="label-row">
            <label for="nama_penerima">Nama Penerima <span class="req">*</span></label>
        </div>
        <div class="ord-field-icon">
            <x-icon name="user" />
            <input type="text" id="nama_penerima" name="nama_penerima"
                value="{{ old('nama_penerima') }}"
                placeholder="Contoh: Ibu Ratna / Chef Anton (Resto Sehat)" required>
        </div>
    </div>

    <div class="field">
        <div class="label-row">
            <label for="jam_pesanan">Jam &amp; Tanggal Pesanan <span class="req">*</span></label>
        </div>
        <div class="ord-datetime">
            <div class="ord-time">
                <div class="ord-input-icon">
                    <x-icon name="clock" />
                    <input type="time" id="jam_pesanan" name="jam_pesanan"
                        value="{{ old('jam_pesanan', now()->format('H:i')) }}" required>
                </div>
                <span class="ord-wib">WIB</span>
            </div>
            <div class="ord-input-icon">
                <x-icon name="calendar" />
                <input type="date" id="tanggal_pesanan" name="tanggal_pesanan"
                    value="{{ old('tanggal_pesanan', now()->format('Y-m-d')) }}" required>
            </div>
        </div>
    </div>

    <div class="ord-statusbox">
        <div class="ord-statusbox-head">
            <span>STATUS AWAL PESANAN</span>
            <span class="ord-status-pill"><span class="dot"></span>Perlu Dipersiapkan</span>
        </div>
        <p>Pesanan akan otomatis masuk ke antrean tab Pesanan Konsumen untuk dijadwalkan pemanenan dan validasi tim packing.</p>
    </div>

    <button type="submit" class="btn block ord-submit">Simpan Data Pesanan</button>
</form>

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

<template id="rowTemplate">
    <div class="ord-row">
        <div class="ord-col">
            <small>Jenis Tanaman</small>
            <select name="items[__INDEX__][nama_tanaman]" required>
                <option value="">Nama Tanaman</option>
                @foreach ($commodities as $commodity)
                    <option value="{{ $commodity }}">{{ $commodity }}</option>
                @endforeach
            </select>
        </div>
        <div class="ord-col">
            <small>Jumlah <span class="req">*</span></small>
            <div class="ord-qty-wrap">
                <input type="number" name="items[__INDEX__][jumlah_ikat]" min="1" value="1" required>
                <span>ikat</span>
            </div>
        </div>
        <button type="button" class="ord-del" aria-label="Hapus jenis sayur">
            <x-icon name="trash" />
        </button>
    </div>
</template>
@endsection

@push('scripts')
<script>
    (function () {
        const rows = document.getElementById('itemRows');
        const template = document.getElementById('rowTemplate');
        const badge = document.getElementById('jenisBadge');
        const totalJenis = document.getElementById('totalJenis');
        const totalIkat = document.getElementById('totalIkat');
        const addRow = document.getElementById('addRow');

        if (!rows || !template) {
            return;
        }

        let nextIndex = {{ $totalJenis }};

        function rowElements() {
            return Array.from(rows.querySelectorAll('.ord-row'));
        }

        function refresh() {
            const items = rowElements();
            const ikat = items.reduce(function (sum, row) {
                const input = row.querySelector('input[type="number"]');
                return sum + (parseInt(input && input.value, 10) || 0);
            }, 0);

            badge.textContent = items.length + ' jenis';
            totalJenis.textContent = items.length + ' jenis';
            totalIkat.textContent = ikat + ' ikat';

            items.forEach(function (row) {
                const remove = row.querySelector('.ord-del');
                if (remove) {
                    remove.disabled = items.length <= 1;
                }
            });
        }

        rows.addEventListener('input', refresh);
        rows.addEventListener('change', refresh);

        rows.addEventListener('click', function (event) {
            const button = event.target.closest('.ord-del');
            if (!button || rowElements().length <= 1) {
                return;
            }

            button.closest('.ord-row').remove();
            refresh();
        });

        addRow.addEventListener('click', function () {
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, nextIndex++));
            refresh();
        });

        refresh();
    })();
</script>
@endpush