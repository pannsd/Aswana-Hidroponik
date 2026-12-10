@extends('layouts.app')

@section('title', 'Input Pesanan Baru - Aswana Hidroponik')
@section('screen', 'Input Pesanan Baru')
@section('back', route('pesanan'))

@section('content')
    @if (($errors ?? null)?->any())
        <div class="alert err">
            <x-icon name="alert" />
            <span>
                <b>Periksa kembali input Anda:</b><br>
                @foreach ($errors->all() as $error)
                    {{ $error }}@unless ($loop->last)<br>@endunless
                @endforeach
            </span>
        </div>
    @endif

    <!-- Banner info -->
    <div class="info-card">
        <div class="info-head">
            <span class="info-bar"></span>
            <div>
                <b>Pencatatan Pesanan Konsumen</b>
                <p>Catat pesanan panen sayuran hidroponik untuk penjadwalan packing dan distribusi.</p>
            </div>
        </div>
    </div>

    <form action="{{ route('pesanan.store') }}" method="POST" class="form-card">
        @csrf

        <div class="section-title">Detail Pesanan</div>
        <div class="section-sub" style="margin-bottom: 14px">Lengkapi data pesanan konsumen</div>

        <div class="field">
            <label for="nama_pesanan">Nama Pesanan <span class="req">*</span></label>
            <div class="input-icon">
                <x-icon name="receipt" />
                <input id="nama_pesanan" name="nama_pesanan" type="text" required
                    value="{{ old('nama_pesanan', $draft['nama_pesanan'] ?? '') }}"
                    placeholder="ID / Keterangan Order">
            </div>
        </div>

        <!-- Repeater item (server-side via PHP) -->
        <div class="field">
            <div class="row between" style="margin-bottom: 6px">
                <label for="item_tanaman_0" style="margin: 0">
                    Daftar Pesanan (Jenis Sayur) <span class="req">*</span>
                </label>
                <span class="text-muted" style="font-size: 12px; font-weight: 600">
                    {{ count($draft['items']) }} baris
                </span>
            </div>

            @foreach ($draft['items'] as $i => $item)
                @php $pilihan = $item['nama_tanaman'] ?? ''; @endphp
                <div class="table-card" style="padding: 11px; margin-bottom: 8px">
                    <div class="row between" style="margin-bottom: 6px">
                        <span class="text-muted" style="font-size: 12px; font-weight: 600">Item {{ $i + 1 }}</span>
                        <button type="submit" name="item_index" value="{{ $i }}"
                            formaction="{{ route('pesanan.item.remove') }}" formnovalidate
                            class="danger" style="border: 0; background: none; font-family: inherit; font-size: 12px; font-weight: 600; cursor: pointer">
                            Hapus
                        </button>
                    </div>

                    <div class="form-grid">
                        <div class="input-icon">
                            <x-icon name="sprout" />
                            <select id="item_tanaman_{{ $i }}" name="items[{{ $i }}][nama_tanaman]" formnovalidate>
                                <option value="">Pilih jenis sayur...</option>
                                @foreach ($varieties as $variety)
                                    <option value="{{ $variety }}" {{ $pilihan === $variety ? 'selected' : '' }}>{{ $variety }}</option>
                                @endforeach
                                @if ($pilihan !== '' && ! in_array($pilihan, $varieties, true))
                                    <option value="{{ $pilihan }}" selected>{{ $pilihan }}</option>
                                @endif
                            </select>
                        </div>
                        <div class="input-suffix">
                            <input id="item_jumlah_{{ $i }}" type="number" min="1" inputmode="numeric"
                                name="items[{{ $i }}][jumlah_ikat]" value="{{ $item['jumlah_ikat'] ?? '' }}"
                                placeholder="Jumlah" formnovalidate>
                            <span>Ikat</span>
                        </div>
                    </div>
                </div>
            @endforeach

            <button type="submit" formaction="{{ route('pesanan.item.add') }}" formnovalidate
                class="btn soft block">
                + Tambah Jenis Sayur
            </button>
        </div>

        <!-- Ringkasan dihitung di server -->
        <div class="card" style="margin-bottom: 12px; background: var(--green50); border-color: var(--green100)">
            <div class="section-title">Ringkasan Pesanan</div>
            <div class="row between" style="margin-top: 8px">
                <span class="text-muted">Total Jenis Sayur</span>
                <b>{{ $summary['jenis'] }} jenis</b>
            </div>
            <div class="row between" style="margin-top: 4px">
                <span class="text-muted">Total Jumlah Pesanan</span>
                <b>{{ $summary['ikat'] }} ikat</b>
            </div>
        </div>

        <div class="field">
            <label for="total_harga">Keterangan Harga <span class="req">*</span></label>
            <div class="input-suffix">
                <input id="total_harga" name="total_harga" type="number" min="0" inputmode="numeric" required
                    value="{{ old('total_harga', $draft['total_harga'] ?? '') }}"
                    placeholder="Nominal harga">
                <span>Rp</span>
            </div>
        </div>

        <div class="field">
            <label for="nama_penerima">Nama Penerima <span class="req">*</span></label>
            <div class="input-icon">
                <x-icon name="user" />
                <input id="nama_penerima" name="nama_penerima" type="text" required
                    value="{{ old('nama_penerima', $draft['nama_penerima'] ?? '') }}"
                    placeholder="Nama penerima pesanan">
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="jam_pesanan">Jam Pesanan <span class="req">*</span></label>
                <div class="input-icon">
                    <x-icon name="clock" />
                    <input id="jam_pesanan" name="jam_pesanan" type="time" required
                        value="{{ old('jam_pesanan', $draft['jam_pesanan'] ?? now()->format('H:i')) }}">
                </div>
            </div>
            <div class="field">
                <label for="tanggal_pesanan">Tanggal Pesanan <span class="req">*</span></label>
                <div class="input-icon">
                    <x-icon name="calendar" />
                    <input id="tanggal_pesanan" name="tanggal_pesanan" type="date" required
                        value="{{ old('tanggal_pesanan', $draft['tanggal_pesanan'] ?? now()->toDateString()) }}">
                </div>
            </div>
        </div>

        <!-- Status awal sistem -->
        <div class="note">
            <x-icon name="info" />
            <span style="flex: 1; min-width: 0">
                <b style="display: block; color: var(--ink)">Status Awal Sistem</b>
                Dicatat otomatis saat disimpan
            </span>
            <span class="pill amber">Perlu Dipersiapkan</span>
        </div>

        <button type="submit" class="btn block" style="margin-top: 16px">
            Simpan Data Pesanan
        </button>
    </form>

    <!-- Riwayat input hari ini -->
    <div class="section-label">
        <x-icon name="clock" />
        Riwayat Input Hari Ini
    </div>

    @forelse ($todayOrders as $order)
        @php $kode = '#ORD-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT); @endphp
        <div class="history-card" style="margin-bottom: 10px">
            <div class="history-row">
                <span class="history-icon">
                    <x-icon name="receipt" />
                </span>
                <div class="history-meta">
                    <b>{{ $kode }} &bull; {{ $order->nama_penerima }}</b>
                    <small>
                        {{ $order->total_jenis }} jenis &bull; {{ $order->total_ikat }} ikat &bull;
                        {{ $order->created_at?->format('H:i') }} WIB
                    </small>
                </div>
                <span class="pill green">Tersimpan</span>
            </div>
        </div>
    @empty
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="receipt" />
            </span>
            <h3>Belum ada catatan</h3>
            <p>Gunakan formulir di atas untuk mencatat pesanan pertama hari ini.</p>
        </div>
    @endforelse
@endsection
