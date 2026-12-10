@extends('layouts.app')

@section('title', 'Beranda - Aswana Hidroponik')
@section('page', 'Beranda')

@section('content')
    @php
        $maxSales = max(1, max($weeklySales));
        $highlight = 4;
    @endphp

    <div class="welcome">
        <h2>Selamat Datang!</h2>
        <p>Sistem Hidroponik Aktif • Seluruh sirkulasi nutrisi beroperasi normal tanpa kendala.</p>
    </div>

    <div class="section mt-3">
        <div class="section-head">
            <div>
                <div class="section-title">Laporan Distribusi</div>
                <div class="section-sub">Evaluasi distribusi</div>
            </div>
            <div class="spacer"></div>
            <span class="pill line">Mingguan</span>
        </div>

        <div class="dist">
            <div class="label">Total Pesanan</div>
            <div class="value-row">
                <span class="value">{{ $weeklyOrderTotal }} Order</span>
                <span class="hint">Pesanan Terpenuhi</span>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="card">
            <div class="section-title">Tren Penjualan</div>
            <div class="section-sub">Frekuensi Penjualan Harian</div>

            <div class="chart">
                @foreach ($weeklySales as $i => $value)
                    @php
                        $pct = $value > 0 ? max(4, round($value / $maxSales * 100)) : 0;
                    @endphp
                    <div class="chart-col">
                        <div class="chart-tip">
                            @if ($i === $highlight)
                                <div class="box">
                                    <small>{{ $weekDays[$i] }} (Panen)</small>
                                    <b>{{ $value }} Ikat</b>
                                </div>
                            @endif
                        </div>
                        <div class="chart-track">
                            <div class="chart-fill" style="height: {{ $pct }}%"></div>
                        </div>
                        <div class="chart-day {{ $i === $highlight ? 'hl' : '' }}">{{ $weekDays[$i] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-head">
            <div class="section-title">Ringkasan Hari Ini</div>
            <div class="spacer"></div>
            <span class="section-sub">Update 10m lalu</span>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(46,125,91,.12); color: var(--green600)">
                        <x-icon name="sprout" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill green">+{{ $siapPanenCount }} Siap</span>
                </div>
                <div class="summary-value">{{ number_format($totalTanamanAktif, 0, ',', '.') }}</div>
                <div class="summary-label">Tanaman Aktif</div>
            </div>

            <div class="summary-card">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(217,138,31,.12); color: var(--amber)">
                        <x-icon name="box" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill amber">{{ $lowStockCount }} Menipis</span>
                </div>
                <div class="summary-value">{{ $totalItems }} Item</div>
                <div class="summary-label">Stok Bahan</div>
            </div>

            <div class="summary-card">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(58,111,216,.12); color: var(--blue)">
                        <x-icon name="receipt" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill green">Hari ini</span>
                </div>
                <div class="summary-value">{{ $todayOrderCount }} Order</div>
                <div class="summary-label">Pesanan Masuk</div>
            </div>

            <div class="summary-card">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(201,79,69,.12); color: var(--red)">
                        <x-icon name="alert" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill red">Prioritas</span>
                </div>
                <div class="summary-value">{{ $pendingBatches }} Batch</div>
                <div class="summary-label">Perlu Konfirmasi</div>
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
                    <span class="pill">{{ $nextHarvest->days_to_harvest }} Hari Lagi</span>
                </div>
            </div>
        </div>
    @endif

    <div class="section mb-0">
        <div class="section-head">
            <div class="section-title">Akses Cepat</div>
        </div>

        <div class="list-card">
            <a href="{{ route('plantings.index') }}" class="list-row">
                <span class="soft-icon" style="background: rgba(46,125,91,.12); color: var(--green600)">
                    <x-icon name="plus" />
                </span>
                <span class="txt">
                    <b>Input Data Baru</b>
                    <small>Pencatatan stok, hasil, atau panen</small>
                </span>
                <x-icon name="chevron-right" class="chev" />
            </a>

            <a href="{{ route('tables.index') }}" class="list-row">
                <span class="soft-icon" style="background: rgba(58,111,216,.12); color: var(--blue)">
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
