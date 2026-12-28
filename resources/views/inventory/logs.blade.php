@extends('layouts.app')

@section('title', 'Mutasi Stok - Aswana Hidroponik')
@section('screen', 'Mutasi Stok')
@section('back', route('inventory.index'))

@section('content')
@include('inventory._styles')

<div class="inv">
    <div class="inv-detail">
        <div>
            <span>Masuk Bulan Ini</span>
            <b style="color: var(--green600)">{{ \App\Models\InventoryItem::formatStock($summary['in_month']) }}</b>
        </div>
        <div>
            <span>Keluar Bulan Ini</span>
            <b style="color: var(--amber)">{{ \App\Models\InventoryItem::formatStock($summary['out_month']) }}</b>
        </div>
        <div>
            <span>Item Stok Minim</span>
            <b style="color: var(--red)">{{ $summary['low_stock'] }}</b>
        </div>
    </div>

    <form action="{{ route('inventory.logs.store') }}" method="POST" class="form-card"
        onsubmit="return confirm('Simpan mutasi stok ini? Stok item akan diperbarui sesuai tipe mutasi.')">
        @csrf

        <div class="field">
            <label>Item</label>
            <select name="inventory_item_id" required>
                <option value="">-- Pilih item --</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" @selected(old('inventory_item_id') == $item->id)>
                        {{ $item->name }} (stok: {{ $item->stock_label }})
                    </option>
                @endforeach
            </select>
            @error('inventory_item_id') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="form-grid">
            <div class="field">
                <label>Tipe</label>
                @if (auth()->user()?->role === 'owner')
                    <select name="type" required>
                        <option value="in" @selected(old('type') === 'in')>Masuk</option>
                        <option value="out" @selected(old('type') === 'out')>Keluar</option>
                    </select>
                @else
                    <input type="hidden" name="type" value="out">
                    <input type="text" value="Keluar (Pemakaian)" disabled>
                @endif
            </div>
            <div class="field">
                <label>Jumlah</label>
                <input type="number" name="quantity" min="1" value="{{ old('quantity') }}" required>
                @error('quantity') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field">
            <label>Catatan</label>
            <input type="text" name="note" value="{{ old('note') }}" placeholder="Opsional">
            @error('note') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn block">Simpan Mutasi</button>
    </form>

    <div class="section-head" style="margin-top: 16px">
        <div class="section-title" style="font-size: 13px">Riwayat Mutasi</div>
    </div>

    @if ($logs->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="clock" />
            </span>
            <h3>Belum ada mutasi</h3>
            <p>Catat stok masuk atau keluar untuk mulai mengisi riwayat.</p>
        </div>
    @else
        <div class="list-card">
            @foreach ($logs as $log)
                <div class="list-row">
                    <span class="soft-icon {{ $log->type === 'in' ? 'cat-benih' : 'cat-media' }}">
                        <x-icon name="{{ $log->type === 'in' ? 'plus' : 'scale' }}" />
                    </span>
                    <div class="txt">
                        <b>{{ $log->item?->name ?? 'Barang dihapus' }}</b>
                        <small>
                            {{ $log->created_at->translatedFormat('d M Y H:i') }}
                            &middot; {{ $log->user?->name ?? 'Sistem' }}
                        </small>
                        @if ($log->used_for || $log->note)
                            <small style="display: block; margin-top: 1px">
                                {{ $log->used_for ?? $log->note }}
                            </small>
                        @endif
                    </div>
                    <span class="inv-log-qty {{ $log->type }}">
                        {{ $log->type === 'in' ? '+' : '-' }}{{ \App\Models\InventoryItem::formatStock($log->quantity) }}
                        {{ $log->item?->unit ?? '' }}
                    </span>
                </div>
            @endforeach
        </div>

        @include('inventory._pager', ['paginator' => $logs])
    @endif
</div>
@endsection
