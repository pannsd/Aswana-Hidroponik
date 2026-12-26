@extends('layouts.app')

@section('title', 'Inventaris - Aswana Hidroponik')
@section('page', 'Inventaris')

@section('fab')
    @if (auth()->user()?->role === 'owner')
        <a href="{{ route('inventory.create') }}" class="fab" aria-label="Input Pembelian Barang">
            <x-icon name="plus" />
        </a>
    @endif
@endsection

@section('content')
@include('inventory._styles')

@php
    $groupUrl = fn ($target) => route('inventory.index', array_filter([
        'grup' => $target,
        'q' => $q !== '' ? $q : null,
    ]));
@endphp

<div class="inv inv-list">
    <form method="GET" action="{{ route('inventory.index') }}" class="inv-search">
        <div class="inv-search-box">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari benih, nutrisi, atau sarana…">
            @if ($q !== '')
                <a href="{{ $groupUrl($group) }}" class="inv-clear" aria-label="Hapus pencarian">&times;</a>
            @endif
        </div>
        <input type="hidden" name="grup" value="{{ $group }}">
        <a href="{{ $groupUrl($group === 'semua' ? 'nutrisi_instalasi' : 'semua') }}"
            class="inv-filter {{ $group === 'semua' ? 'on' : '' }}" aria-label="Tampilkan semua kategori">
            <x-icon name="tune" />
        </a>
    </form>

    <div class="chip-row inv-chips">
        <a href="{{ $groupUrl('nutrisi_instalasi') }}"
            class="chip {{ $group === 'nutrisi_instalasi' ? 'active' : '' }}">
            Nutrisi &amp; Instalasi
        </a>
        <a href="{{ $groupUrl('benih') }}"
            class="chip {{ $group === 'benih' ? 'active' : '' }}">
            Benih Tanaman
        </a>
        <a href="{{ route('inventory.laporan') }}" class="chip">
            Laporan
        </a>
        <a href="{{ route('nutrition.index') }}" class="chip">
            Nutrisi Tandon
        </a>
    </div>

    <div class="inv-group-title">{{ $groupLabel }}</div>

    @if ($items->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="box" />
            </span>
            <h3>Barang tidak ditemukan</h3>
            <p>Coba kata kunci lain atau pilih kategori inventaris yang berbeda.</p>
            @if (auth()->user()?->role === 'owner')
                <a href="{{ route('inventory.create') }}" class="btn">
                    <x-icon name="plus" />
                    Tambah Barang
                </a>
            @endif
        </div>
    @else
        @foreach ($items as $item)
            <div class="inv-card">
                <div class="inv-card-top">
                    <span class="soft-icon cat-{{ $item->category }}" style="width: 34px; height: 34px; border-radius: 10px">
                        <x-icon name="box" />
                    </span>
                    <div class="inv-main">
                        <div class="inv-name">{{ $item->name }}</div>
                        <div class="inv-cat">
                            {{ $item->category_short }}
                            @if ($item->is_low)
                                <span class="pill amber">Menipis</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="inv-stats">
                    <div class="inv-stat">
                        <span>Stok</span>
                        <b style="{{ $item->is_low ? 'color: var(--amber)' : '' }}">
                            {{ $item->stock }} {{ $item->unit }}
                        </b>
                    </div>
                    <div class="inv-stat">
                        <span>Min. Stok</span>
                        <b>{{ $item->min_stock }} {{ $item->unit }}</b>
                    </div>
                </div>

                <a href="{{ route('inventory.stok.edit', $item) }}" class="btn ghost block">
                    <x-icon name="edit" />
                    Edit Stok
                </a>
            </div>
        @endforeach

        @include('inventory._pager', ['paginator' => $items])
    @endif
</div>
@endsection
