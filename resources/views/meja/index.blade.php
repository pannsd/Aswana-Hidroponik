@extends('layouts.app')

@section('title', 'Data Tanam - Aswana Hidroponik')
@section('page', 'Data Tanam')
@section('back', route('tables.index'))

@section('content')
    <div class="row" style="margin-bottom: 12px">
        <div>
            <div class="section-title">Data Tanam</div>
            <div class="section-sub">1 meja = 8 baris × 40 lubang · setiap meja punya satu zona PPM (750 atau 1.250 PPM)</div>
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
        @endphp
        <div class="table-card">
            <div class="table-top">
                <div style="min-width: 0; flex: 1">
                    <div class="table-code">{{ $meja->label }}</div>
                    <div class="table-desc">
                        {{ $meja->jumlah_baris ?? 8 }} baris × {{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang · {{ $meja->zona_nama }}
                    </div>
                </div>
                <span class="pill {{ $meja->zona === 'pembesaran' ? 'green' : 'line' }}">
                    {{ $meja->zona_label }}
                </span>
            </div>

            <div class="plant-box">
                <div class="plant-head">
                    <span class="soft-icon" style="width:30px;height:30px;border-radius:9px;background:#fff;color:var(--green700)">
                        <x-icon name="grid" />
                    </span>
                    <div style="flex:1;min-width:0">
                        <div class="plant-name">Isi {{ $meja->jumlah_baris ?? 8 }} Baris</div>
                        <div class="plant-qty">{{ $aktif->count() }} tanaman aktif · 1 baris = {{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang · maks. 1 tanaman per baris</div>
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
                                    {{ $p->nama_tanaman }}
                                    @if ($p->batch)
                                        · {{ $p->batch->nama }}
                                    @endif
                                </div>
                            @empty
                                <div class="plant-qty">Kosong — {{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang, bisa diisi dari Data Tanam.</div>
                            @endforelse
                        </div>
                        @if ($isi->isNotEmpty())
                            <span class="pill {{ $meja->zona === 'pembesaran' ? 'green' : 'line' }}">
                                {{ $isi->sum('jumlah_lubang') }}/{{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang
                            </span>
                        @else
                            <span class="pill line">0/{{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang</span>
                        @endif
                    </div>
                @endfor
            </div>

            <div class="table-actions">
                <span class="muted">
                    {{ $aktif->sum('jumlah_lubang') }} / {{ $meja->kapasitas_total }} lubang terisi · kapasitas terkunci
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
            <p>Tambahkan meja fisik (Meja 01, Meja 02, dst). Setiap meja punya 8 baris × 40 lubang dan satu zona PPM (750 atau 1.250 PPM).</p>
            <a href="{{ route('meja.create') }}" class="btn sm">
                <x-icon name="plus" />
                Tambah Meja
            </a>
        </div>
    @endforelse

    <div class="note" style="margin-top: 12px">
        <x-icon name="info" />
        <span>
            Zona PPM menempel pada meja: satu meja hanya <b>750 PPM</b> atau hanya <b>1.250 PPM</b>.
            Pindah zona dilakukan dengan memindahkan tanaman ke meja 1.250 PPM lewat
            <a href="{{ route('tables.index') }}" style="color: var(--green700); font-weight: 700">Data Tanam</a>.
            Setiap baris berkapasitas <b>40 lubang</b> dan hanya untuk <b>1 tanaman aktif</b>; baris yang sudah terisi terkunci
            sampai tanaman dipindah, dipanen, atau dihapus.
        </span>
    </div>
@endsection
