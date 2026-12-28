@extends('layouts.app')

@section('title', 'Input Pembelian Barang - Aswana Hidroponik')
@section('screen', 'Aswana Hidroponik')
@section('back', route('inventory.index'))

@section('content')
@include('inventory._styles')

<div class="inv">
    <form action="{{ route('inventory.store') }}" method="POST" class="form-card"
        onsubmit="return confirm('Simpan data pembelian barang ini? Stok barang akan ditambah otomatis.')">
        @csrf

        <div class="inv-form-head">
            <h2>Input Pembelian Barang</h2>
            <span class="soft-icon cat-nutrisi">
                <x-icon name="box" />
            </span>
        </div>

        <div class="field">
            <label for="name">Nama Barang <span class="req">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                placeholder="Contoh: Nutrisi AB Mix 5 Liter" required>
            @error('name') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="category">Kategori Barang <span class="req">*</span></label>
            <select id="category" name="category" required>
                <option value="" disabled {{ old('category') ? '' : 'selected' }}>Pilih Kategori</option>
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}"
                        data-unit="{{ \App\Models\InventoryItem::unitForCategory($key) }}"
                        @selected(old('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('category') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="quantity">Jumlah Masuk <span class="req">*</span></label>
                <input id="quantity" type="number" name="quantity" min="1"
                    value="{{ old('quantity') }}" placeholder="Contoh: 10" required>
                @error('quantity') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="unit">Satuan</label>
                <input id="unit" type="text" name="unit" readonly
                    value="{{ old('category') ? \App\Models\InventoryItem::unitForCategory(old('category')) : '' }}">
            </div>
        </div>

        <div class="field">
            <label for="purchase_date">Tanggal Pembelian / Masuk <span class="req">*</span></label>
            <div class="input-icon">
                <x-icon name="calendar" />
                <input id="purchase_date" type="date" name="purchase_date"
                    value="{{ old('purchase_date', now()->toDateString()) }}" required>
            </div>
            @error('purchase_date') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="price">Harga Beli (Total)</label>
            <div class="inv-prefix">
                <span>Rp</span>
                <input id="price" type="number" name="price" min="0"
                    value="{{ old('price') }}" placeholder="Contoh: 150.000">
            </div>
            @error('price') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label for="note">Catatan / Supplier</label>
            <textarea id="note" name="note" rows="3" maxlength="200"
                placeholder="Contoh: CV Tani Subur Makmur, invoice #INV-2025-091">{{ old('note') }}</textarea>
            <div class="counter" data-counter="note">0/200</div>
            @error('note') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn block">Simpan Data Barang</button>
    </form>

    <div class="inv-integration">
        <span class="soft-icon" style="background: var(--green50); color: var(--green700)">
            <x-icon name="gear" />
        </span>
        <div>
            <b>Integrasi Otomatis</b>
            <p>Barang yang disimpan akan langsung tercatat di modul Inventaris Gudang dan menentukan ketersediaan nutrisi.</p>
        </div>
    </div>

    <div class="inv-last-head">
        <span>
            @if ($lastLog)
                Terakhir Disimpan {{ $lastLog->created_at->isToday() ? 'Hari Ini' : $lastLog->created_at->translatedFormat('d M Y') }}
            @else
                Belum Ada Data Tersimpan
            @endif
        </span>
        <span class="inv-sync"><i></i>Real-Time Sync</span>
    </div>

    @if ($lastLog)
        <div class="inv-last-card">
            <span class="soft-icon cat-nutrisi">
                <x-icon name="box" />
            </span>
            <div class="txt">
                <b>{{ $lastLog->item?->name ?? 'Barang dihapus' }}</b>
                <small>
                    {{ \App\Models\InventoryItem::formatStock($lastLog->quantity) }} {{ $lastLog->item?->unit ?? '' }}
                    &bull;
                    {{ $lastLog->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB
                </small>
            </div>
            <span class="pill green">Tersimpan</span>
        </div>
    @else
        <div class="inv-last-empty">Belum ada pembelian yang tercatat.</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var category = document.getElementById('category');
        var unit = document.getElementById('unit');
        if (!category || !unit) return;

        var syncUnit = function () {
            var option = category.options[category.selectedIndex];
            unit.value = (option && option.dataset.unit) ? option.dataset.unit : '';
        };

        category.addEventListener('change', syncUnit);
        syncUnit();
    })();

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
