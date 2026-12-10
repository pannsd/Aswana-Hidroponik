@extends('layouts.app')

@section('title', 'Pesanan - Aswana Hidroponik')
@section('screen', 'Aswana Hidroponik')
@section('screenSub', 'Pesanan')
@section('back', route('dashboard'))
@section('withNav', true)

@section('fab')
    <a href="{{ route('pesanan.create') }}" class="fab" aria-label="Input Pesanan Baru">
        <x-icon name="plus" />
    </a>
@endsection

@section('content')
    <!-- Filter tab -->
    <div class="section">
        <div class="chip-row">
            @foreach ([
                ['key' => 'semua', 'label' => 'Semua', 'count' => $hitung['semua']],
                ['key' => 'proses', 'label' => 'Proses', 'count' => $hitung['proses']],
                ['key' => 'selesai', 'label' => 'Selesai', 'count' => $hitung['selesai']],
            ] as $tab)
                <a href="{{ route('pesanan', ['status' => $tab['key']]) }}"
                    class="chip {{ $filter === $tab['key'] ? 'active' : '' }}">
                    {{ $tab['label'] }}
                    <span class="count">{{ $tab['count'] }}</span>
                </a>
            @endforeach

            <a href="{{ route('pesanan', ['status' => 'laporan']) }}"
                class="chip {{ $filter === 'laporan' ? 'active' : '' }}">
                Laporan
            </a>
        </div>
    </div>

    <!-- Laporan omzet selesai hari ini -->
    @if ($filter === 'laporan')
        <div class="section">
            <div class="dist">
                <div class="label">Ringkasan Omzet — Selesai Hari Ini</div>
                <div class="value-row">
                    <span class="value">Rp {{ number_format($omzetSelesaiHariIni, 0, ',', '.') }}</span>
                    <span class="hint">{{ $jumlahSelesaiHariIni }} pesanan diterima</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Kartu ringkasan -->
    <div class="section">
        <div class="section-head">
            <div class="section-title">Distribusi Panen Hari Ini</div>
            <div class="spacer"></div>
            <span class="pill green">Hari ini</span>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(46,125,91,.12); color: var(--green600)">
                        <x-icon name="receipt" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill green">Order</span>
                </div>
                <div class="summary-value">{{ $pesananHariIni }} Order</div>
                <div class="summary-label">Total Pesanan</div>
            </div>

            <div class="summary-card">
                <div class="summary-top">
                    <span class="soft-icon" style="background: rgba(217,138,31,.12); color: var(--amber)">
                        <x-icon name="scale" />
                    </span>
                    <div class="spacer"></div>
                    <span class="pill amber">Rp</span>
                </div>
                <div class="summary-value">Rp {{ number_format($omzetHariIni, 0, ',', '.') }}</div>
                <div class="summary-label">Total Omzet</div>
            </div>
        </div>
    </div>

    <div class="section-label">
        <x-icon name="receipt" />
        Daftar Pesanan
    </div>

    @forelse ($orders as $order)
        @php
            $selesai = $order->status === 'selesai';
            $kode = '#ORD-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
            $waktu = substr((string) $order->jam_pesanan, 0, 5);
            $tanggal = \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->translatedFormat('d M Y');
        @endphp

        <article class="table-card">
            <div class="table-top">
                <div style="flex: 1; min-width: 0">
                    <div class="table-code">{{ $kode }}</div>
                    <div class="table-desc">{{ $waktu }} &bull; {{ $tanggal }} WIB</div>
                </div>
                <span class="pill {{ $selesai ? 'green' : 'amber' }}">
                    {{ $selesai ? 'Selesai & Diterima' : 'Proses' }}
                </span>
            </div>

            <div style="margin-top: 8px">
                <div class="plant-name">{{ $order->nama_penerima }}</div>
                <div class="plant-qty" style="margin-top: 2px">{{ $order->nama_pesanan }}</div>
            </div>

            <div class="plant-box">
                @foreach ($order->items as $item)
                    <div class="row between" style="padding: 2px 0">
                        <span>{{ $item->nama_tanaman }}</span>
                        <b>{{ $item->jumlah_ikat }} Ikat</b>
                    </div>
                @endforeach

                <div class="row between" style="margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--line)">
                    <span class="text-muted">Harga Total</span>
                    <b>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</b>
                </div>
            </div>

            @unless ($selesai)
                <form action="{{ route('pesanan.status', $order) }}" method="POST" style="margin-top: 10px">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="selesai">
                    <button type="submit" class="btn block">✓ Konfirmasi Sampai</button>
                </form>
            @endunless
        </article>
    @empty
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="receipt" />
            </span>
            <h3>Belum ada pesanan</h3>
            <p>Tekan tombol + untuk mencatat pesanan baru.</p>
        </div>
    @endforelse
@endsection
