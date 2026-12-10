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

    @if ($nextHarvest)
        <div class="section">
            <div class="section-head">
                <div class="section-title">Panen Terjadwal</div>
                <div class="spacer"></div>
                <a href="{{ route('tables.index') }}" class="pill line">Lihat Kalender</a>
            </div>

            <div class="card">
                <div class="row">
                    <span class="soft-icon" style="width: 38px; height: 38px; border-radius: 12px; background: rgba(46,125,91,.12); color: var(--green600)">
                        <x-icon name="sprout" />
                    </span>
                    <div style="flex: 1; min-width: 0">
                        <div class="plant-name">{{ $nextHarvest->nama_tanaman }}</div>
                        <div class="plant-qty">
                            {{ str_replace('MEJA-', 'Meja - ', $nextHarvest->plantingTable?->kode_meja ?? '—') }}
                        </div>
                        <div class="plant-dates" style="margin-top: 3px">
                            <x-icon name="scale" />
                            <span>Estimasi {{ $nextHarvest->estimated_yield }} kg</span>
                        </div>
                    </div>
                    <span class="pill">
                        {{ $nextHarvest->days_to_harvest > 0 ? $nextHarvest->days_to_harvest . ' Hari Lagi' : 'Hari Ini' }}
                    </span>
                </div>
            </div>
        </div>
    @endif

    <div class="section mb-0">
        <div class="section-head">
            <div class="section-title">Akses Cepat</div>
        </div>

        <div class="list-card">
            <a href="{{ route('tables.index') }}" class="list-row">
                <span class="soft-icon" style="background: rgba(46,125,91,.12); color: var(--green600)">
                    <x-icon name="sprout" />
                </span>
                <span class="txt">
                    <b>Data Meja Tanam</b>
                    <small>Monitoring modul</small>
                </span>
                <x-icon name="chevron-right" class="chev" />
            </a>

            <a href="{{ route('inventaris') }}" class="list-row">
                <span class="soft-icon" style="background: rgba(217,138,31,.12); color: var(--amber)">
                    <x-icon name="box" />
                </span>
                <span class="txt">
                    <b>Inventaris Gudang</b>
                    <small>Cek ketersediaan pupuk &amp; netpot</small>
                </span>
                <x-icon name="chevron-right" class="chev" />
            </a>
        </div>
    </div>
@endsection
