@extends('layouts.app')

@section('title', 'Edit Stok - Aswana Hidroponik')
@section('screen', 'Aswana Hidroponik')
@section('screenSub', 'Inventaris')
@section('back', route('inventory.index'))

@section('content')
@include('inventory._styles')

@php
    $mode = old('mode', $mode);

    $tabUrl = fn ($target) => route('inventory.stok.edit', [
        'inventory' => $item,
        'mode' => $target,
    ]);
@endphp

<div class="inv">
    <div class="inv-edit-head">
        <h2>Edit Stok</h2>
        <p>{{ $item->name }}</p>
    </div>

    <div class="inv-tabs">
        @if (auth()->user()?->role === 'owner')
            <a href="{{ $tabUrl('tambah') }}" class="{{ $mode === 'tambah' ? 'on' : '' }}">Tambah Stok</a>
            <a href="{{ $tabUrl('kurang') }}" class="{{ $mode === 'kurang' ? 'on' : '' }}">Kurangi (Pemakaian)</a>
        @else
            <a href="{{ $tabUrl('kurang') }}" class="on">Kurangi (Pemakaian)</a>
        @endif
    </div>

    <div class="inv-stock-info">
        <div>
            <span>Stok Saat Ini</span>
            <b>{{ $item->stock }} {{ $item->unit }}</b>
        </div>
        <div>
            <span>Min. Stok</span>
            <b>{{ $item->min_stock }} {{ $item->unit }}</b>
        </div>
    </div>

    <form action="{{ route('inventory.stok', $item) }}" method="POST" class="form-card"
        onsubmit="return confirm('{{ $mode === 'kurang' ? 'Simpan pemakaian ini? Stok barang akan dikurangi sesuai jumlah.' : 'Simpan penambahan stok ini? Stok barang akan ditambah sesuai jumlah.' }}')">
        @csrf
        <input type="hidden" name="mode" value="{{ $mode }}">

        @if ($mode === 'kurang')
            <div class="inv-form-title">Data Pemakaian</div>

            <div class="field">
                <label for="quantity">Jumlah Dipakai <span class="req">*</span></label>
                <div class="input-suffix">
                    <input id="quantity" type="number" name="quantity" min="1"
                        value="{{ old('quantity') }}" placeholder="Contoh: 5" required>
                    <span>{{ $item->unit }}</span>
                </div>
                @error('quantity') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="tanggal">Tanggal Pemakaian <span class="req">*</span></label>
                <div class="input-icon">
                    <x-icon name="calendar" />
                    <input id="tanggal" type="date" name="tanggal"
                        value="{{ old('tanggal', now()->toDateString()) }}" required>
                </div>
                @error('tanggal') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="used_for">Digunakan Untuk <span class="req">*</span></label>
                <select id="used_for" name="used_for" required>
                    <option value="" disabled {{ old('used_for') ? '' : 'selected' }}>Pilih Meja / Tanaman</option>
                    @foreach ($usageOptions as $option)
                        <option value="{{ $option }}" @selected(old('used_for') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                @error('used_for') <div class="err">{{ $message }}</div> @enderror
            </div>
        @else
            <div class="inv-form-title">Data Penambahan</div>

            <div class="field">
                <label for="quantity">Jumlah Ditambahkan <span class="req">*</span></label>
                <div class="input-suffix">
                    <input id="quantity" type="number" name="quantity" min="1"
                        value="{{ old('quantity') }}" placeholder="Contoh: 5" required>
                    <span>{{ $item->unit }}</span>
                </div>
                @error('quantity') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="tanggal">Tanggal Barang Masuk <span class="req">*</span></label>
                <div class="input-icon">
                    <x-icon name="calendar" />
                    <input id="tanggal" type="date" name="tanggal"
                        value="{{ old('tanggal', now()->toDateString()) }}" required>
                </div>
                @error('tanggal') <div class="err">{{ $message }}</div> @enderror
            </div>
        @endif

        <div class="field" style="margin-bottom: 0">
            <label for="note">Catatan (Opsional)</label>
            <textarea id="note" name="note" rows="3" maxlength="200"
                placeholder="{{ $mode === 'kurang' ? 'Contoh: Pemakaian rutin mingguan.' : 'Contoh: Pembelian rutin mingguan.' }}">{{ old('note') }}</textarea>
            <div class="counter" data-counter="note">0/200</div>
            @error('note') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn block" style="margin-top: 14px">Simpan Perubahan</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-counter]').forEach(function (label) {
        var field = document.getElementById(label.dataset.counter);

        if (!field) return;

        var sync = function () {
            label.textContent = field.value.length + '/' + field.maxLength;
        };

        field.addEventListener('input', sync);
        sync();
    });
</script>
@endpush
