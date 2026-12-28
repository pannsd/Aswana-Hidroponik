@extends('layouts.app')

@section('title', 'Pesanan - Aswana Hidroponik')
@section('screen', 'Aswana Hidroponik')
@section('withNav', '1')

@if ($mode !== 'laporan')
    @section('fab')
        <a href="{{ route('pesanan.create') }}" class="fab" aria-label="Input Pesanan Baru">
            <x-icon name="plus" />
        </a>
    @endsection
@endif

@section('content')
@include('orders._styles')

@php
    $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    $statusLabels = [
        'perlu_dipersiapkan' => 'Perlu Dipersiapkan',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    $listUrl = function (array $overrides = []) use ($mode, $status, $q, $weekStart) {
        $params = array_merge([
            'mode' => $mode === 'laporan' ? 'laporan' : null,
            'status' => $status !== 'semua' ? $status : null,
            'q' => $q !== '' ? $q : null,
            'minggu' => $mode === 'laporan' && $weekStart ? $weekStart->toDateString() : null,
        ], $overrides);

        return route('pesanan', array_filter($params, fn ($value) => $value !== null && $value !== ''));
    };

    $dateLabel = function ($value) use ($months) {
        $date = \Carbon\Carbon::parse($value);

        return $date->format('j').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
    };
@endphp

<div class="ord">
    <form method="GET" action="{{ route('pesanan') }}" class="ord-search" role="search">
        @if ($mode === 'laporan')
            <input type="hidden" name="mode" value="laporan">
            <input type="hidden" name="minggu" value="{{ $weekStart->toDateString() }}">
        @endif
        @if ($status !== 'semua')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="ord-search-box">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama pelanggan atau pesanan...">
        </div>
        <a href="{{ route('pesanan') }}"
            class="ord-filter {{ $mode === 'daftar' && $status === 'semua' && $q === '' ? 'on' : '' }}"
            aria-label="Tampilkan semua pesanan" title="Tampilkan semua pesanan">
            <x-icon name="tune" />
        </a>
    </form>

    @if ($mode !== 'laporan')
        <div class="chip-row ord-chips">
            <a href="{{ $listUrl(['mode' => null, 'status' => null, 'minggu' => null]) }}"
                class="chip {{ $mode === 'daftar' && $status === 'semua' ? 'active' : '' }}">
                Semua <span class="count">{{ $counts['semua'] }}</span>
            </a>
            <a href="{{ $listUrl(['mode' => null, 'status' => 'proses', 'minggu' => null]) }}"
                class="chip {{ $mode === 'daftar' && $status === 'proses' ? 'active' : '' }}">
                Proses <span class="count bad">{{ $counts['proses'] }}</span>
            </a>
            <a href="{{ $listUrl(['mode' => null, 'status' => 'selesai', 'minggu' => null]) }}"
                class="chip {{ $mode === 'daftar' && $status === 'selesai' ? 'active' : '' }}">
                Selesai <span class="count">{{ $counts['selesai'] }}</span>
            </a>
            <a href="{{ $listUrl(['mode' => 'laporan', 'status' => 'semua', 'minggu' => null]) }}"
                class="chip {{ $mode === 'laporan' ? 'active' : '' }}">
                Laporan
            </a>
        </div>
    @endif

    @if ($mode === 'laporan')
        <div class="ord-report">
            <div class="ord-report-head">
                <span class="ord-report-ico"><x-icon name="calendar" /></span>
                <div>
                    <h2>Laporan Mingguan</h2>
                    <p>Ringkasan penggunaan barang selama 1 minggu terakhir</p>
                </div>
            </div>

            <form method="GET" action="{{ route('pesanan') }}" class="ord-period">
                <input type="hidden" name="mode" value="laporan">
                @if ($status !== 'semua')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                @if ($q !== '')
                    <input type="hidden" name="q" value="{{ $q }}">
                @endif
                <x-icon name="calendar" />
                <span>{{ $periodShort }}</span>
                <x-icon name="chevron-right" class="ord-period-chev" />
                <input type="date" name="minggu" value="{{ $weekStart->toDateString() }}"
                    aria-label="Pilih minggu laporan" onchange="this.form.submit()">
            </form>

            <div class="ord-metrics">
                <div class="ord-metric">
                    <span>Total Pesanan</span>
                    <b>{{ number_format($summary['total'], 0, ',', '.') }}</b>
                    <small>pesanan</small>
                </div>
                <div class="ord-metric">
                    <span>Total Nilai Pesanan</span>
                    <b>Rp {{ number_format($summary['nilai'], 0, ',', '.') }}</b>
                </div>
            </div>
        </div>
    @endif

    <div class="ord-list-head">
        <div class="ord-list-title">
            <x-icon name="receipt" />
            Riwayat Pesanan
        </div>

        <form method="GET" action="{{ route('pesanan') }}" class="ord-select">
            @if ($mode === 'laporan')
                <input type="hidden" name="mode" value="laporan">
                <input type="hidden" name="minggu" value="{{ $weekStart->toDateString() }}">
            @endif
            @if ($q !== '')
                <input type="hidden" name="q" value="{{ $q }}">
            @endif
            <select name="status" aria-label="Filter status pesanan" onchange="this.form.submit()">
                <option value="semua" {{ $status === 'semua' ? 'selected' : '' }}>Semua Status</option>
                <option value="proses" {{ $status === 'proses' ? 'selected' : '' }}>Proses</option>
                <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="dibatalkan" {{ $status === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
            <x-icon name="chevron-right" />
        </form>
    </div>

    @if ($orders->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="receipt" />
            </span>
            <h3>{{ $q !== '' ? 'Pesanan tidak ditemukan' : 'Belum ada pesanan' }}</h3>
            <p>
                {{ $q !== ''
                    ? 'Coba kata kunci lain atau ubah filter status pesanan.'
                    : 'Catat pesanan pelanggan pertama untuk mulai menjadwalkan packing dan distribusi.' }}
            </p>
            @if ($q === '' && $mode === 'daftar')
                <a href="{{ route('pesanan.create') }}" class="btn">
                    <x-icon name="plus" />
                    Input Pesanan
                </a>
            @endif
        </div>
    @else
        @foreach ($orders as $order)
            @php
                $statusKey = $order->status;
                $badgeClass = 'ord-badge-'.(isset($statusLabels[$statusKey]) ? $statusKey : 'perlu_dipersiapkan');
                $date = \Carbon\Carbon::parse($order->tanggal_pesanan);
            @endphp

            <article class="ord-card">
                <div class="ord-info">
                    <div class="ord-headline">
                        <span class="ord-code">#ORD-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</span>
                        <span class="ord-name">{{ $order->nama_penerima }}</span>
                    </div>
                    <div class="ord-items">
                        {{ $order->items->map(fn ($item) => $item->nama_tanaman.' ('.$item->jumlah_ikat.')')->implode(', ') ?: $order->nama_pesanan }}
                    </div>
                    <div class="ord-date">
                        <x-icon name="clock" />
                        <span>{{ $dateLabel($order->tanggal_pesanan) }} &bull; {{ substr($order->jam_pesanan, 0, 5) }} WIB</span>
                    </div>
                </div>

                <div class="ord-side">
                    <div class="ord-price">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</div>
                    <form method="POST" action="{{ route('pesanan.status', $order) }}" class="ord-status">
                        @csrf
                        @method('PATCH')
                        <select name="status" id="ord-status-{{ $order->id }}"
                            class="ord-badge {{ $badgeClass }}"
                            aria-label="Ubah status pesanan ini"
                            onchange="var sel = this, prev = '{{ $statusKey }}'; appConfirm('Ubah status pesanan menjadi ' + sel.options[sel.selectedIndex].text + '?').then(function (ok) { if (ok) { HTMLFormElement.prototype.submit.call(sel.form); } else { sel.value = prev; } });">
                            @foreach ($statusLabels as $value => $label)
                                <option value="{{ $value }}" {{ $statusKey === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <label class="ord-chev" for="ord-status-{{ $order->id }}" aria-hidden="true">
                    <x-icon name="chevron-right" />
                </label>

                <div class="ord-actions">
                    <a href="{{ route('pesanan.show', $order) }}">Detail</a>
                    <a href="{{ route('pesanan.edit', $order) }}">Edit</a>
                    @if ($statusKey !== 'dibatalkan')
                        <form method="POST" action="{{ route('pesanan.destroy', $order) }}"
                            onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Batalkan</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    @endif

    @if ($mode === 'laporan')
        <div class="ord-note">
            <x-icon name="info" />
            <p>Laporan ini menampilkan riwayat pesanan pelanggan selama periode {{ $periodLong }}.</p>
        </div>
    @endif
</div>
@endsection