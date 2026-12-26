@extends('layouts.app')

@section('title', 'Beranda - Aswana Hidroponik')
@section('page', 'Beranda')

@section('content')
    <div class="welcome">
        <div class="welcome-top">
            <h2>Selamat Datang!</h2>
            <span class="welcome-pill">Optimal</span>
        </div>
        <p>Sistem Hidroponik Aktif • Seluruh sirkulasi nutrisi beroperasi normal tanpa kendala.</p>
    </div>

    <div class="section mt-3">
        <div class="section-head">
            <div class="section-title">Ringkasan Hari Ini</div>
            <div class="spacer"></div>
            <span class="section-sub">Update 10m lalu</span>
        </div>

        <div class="summary-grid">
            <div class="summary-card tint-green">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(46,125,91,.14); color: var(--green600)">
                        <x-icon name="sprout" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill green">+{{ $siapPanenCount }} Siap</span>
                </div>
                <div class="summary-value">{{ number_format($totalTanamanAktif, 0, ',', '.') }}</div>
                <div class="summary-label">Tanaman Aktif</div>
            </div>

            <div class="summary-card tint-amber">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(217,138,31,.16); color: var(--amber)">
                        <x-icon name="box" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill amber">{{ $lowStockCount }} Menipis</span>
                </div>
                <div class="summary-value">{{ number_format($totalItems, 0, ',', '.') }} Item</div>
                <div class="summary-label">Stok Bahan</div>
            </div>
        </div>
    </div>

    @if ($nutrition)
        @include('nutrition._dashboard')
    @endif
@endsection
