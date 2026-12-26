@extends('layouts.app')

@section('title', 'Data Tanam - Aswana Hidroponik')
@section('page', 'Data Tanam')
@section('back', route('tables.index'))

@section('content')
    <div class="row" style="margin-bottom: 12px">
        <div>
            <div class="section-title">Data Tanam</div>
            <div class="section-sub">1 meja = 8 baris · Meja Awal 750 PPM · Meja Pembesaran 1.250 PPM</div>
        </div>
        <div class="spacer"></div>
        <a href="{{ route('meja.create') }}" class="btn sm">
            <x-icon name="plus" />
            Tambah Meja
        </a>
    </div>

    @forelse ($mejas as $meja)
        @php
            $aktif = $meja->batchPlants->where('status', 'aktif');
            $awal = $aktif->where('zona', 'awal');
            $pembesaran = $aktif->where('zona', 'pembesaran');
        @endphp
        <div class="table-card">
            <div class="table-top">
                <div style="min-width: 0; flex: 1">
                    <div class="table-code">{{ $meja->label }}</div>
                    <div class="table-desc">
                        {{ $meja->jumlah_baris ?? 8 }} baris
                    </div>
                </div>
                <span class="pill {{ $awal->isNotEmpty() ? 'line' : 'green' }}">
                    {{ $awal->sum('jumlah_lubang') }} lubang · 750
                </span>
                <span class="pill green">{{ $pembesaran->sum('jumlah_lubang') }} lubang · 1.250</span>
            </div>

            <div class="plant-box">
                <div class="plant-head">
                    <span class="soft-icon" style="width:30px;height:30px;border-radius:9px;background:#fff;color:var(--green700)">
                        <x-icon name="grid" />
                    </span>
                    <div style="flex:1;min-width:0">
                        <div class="plant-name">Isi 8 Baris</div>
                        <div class="plant-qty">{{ $aktif->count() }} tanaman aktif di meja ini</div>
                    </div>
                </div>
                @for ($baris = 1; $baris <= ($meja->jumlah_baris ?? 8); $baris++)
                    @php
                        $isi = $aktif->filter(fn ($p) => $p->baris_dari <= $baris && $p->baris_sampai >= $baris);
                    @endphp
                    <div class="plant-row" style="cursor: default">
                        <div style="flex: 1; min-width: 0">
                            <div class="plant-name" style="font-size: 11px">Baris {{ $baris }}</div>
                            @forelse ($isi as $p)
                                <div class="plant-qty">
                                    {{ $p->nama_tanaman }} · {{ $p->zona_ppm }} PPM
                                    @if ($p->batch)
                                        · {{ $p->batch->nama }}
                                    @endif
                                </div>
                            @empty
                                <div class="plant-qty">Kosong — bisa diisi dari Data Tanam.</div>
                            @endforelse
                        </div>
                        @if ($isi->isNotEmpty())
                            <span class="pill {{ $isi->contains('zona', 'pembesaran') ? 'green' : 'line' }}">
                                {{ $isi->sum('jumlah_lubang') }} lubang
                            </span>
                        @endif
                    </div>
                @endfor
            </div>

            <div class="table-actions">
                <span class="muted">
                    {{ $aktif->sum('jumlah_lubang') }} lubang terisi · kapasitas tidak dikunci
                </span>
                <div class="spacer"></div>
                <a href="{{ route('meja.edit', $meja) }}" class="pill line" style="text-decoration: none">Edit</a>
                <form action="{{ route('meja.destroy', $meja) }}" method="POST"
                    onsubmit="return confirm('Hapus {{ $meja->label }}? Meja yang masih berisi tanaman aktif tidak bisa dihapus.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="pill red" style="border: 0; cursor: pointer">Hapus</button>
                </form>
            </div>
        </div>
    @empty
        <div class="empty">
            <span class="soft-icon"><x-icon name="grid" /></span>
            <h3>Belum ada meja</h3>
            <p>Tambahkan meja fisik (Meja 01, Meja 02, dst). Setiap meja punya 8 baris.</p>
            <a href="{{ route('meja.create') }}" class="btn sm">
                <x-icon name="plus" />
                Tambah Meja
            </a>
        </div>
    @endforelse

    <div class="note" style="margin-top: 12px">
        <x-icon name="info" />
        <span>
            Zona 750 / 1.250 PPM menempel pada tanaman (bukan pada meja). Atur penempatan &amp; pindah di
            <a href="{{ route('tables.index') }}" style="color: var(--green700); font-weight: 700">Data Tanam</a>.
        </span>
    </div>
@endsection

@section('fab')
    <a href="{{ route('meja.create') }}" class="fab" aria-label="Tambah Meja">
        <x-icon name="plus" />
    </a>
@endsection
