@extends('layouts.app')

@section('title', 'Data Tanam - Aswana Hidroponik')
@section('page', 'Data Tanam')
@section('back', route('dashboard'))

@section('content')
    @include('tables._styles')

    <div class="row" style="margin-bottom: 14px">
        <span class="chip active">
            Semua Usia
            <span class="count">{{ $batches->count() }}</span>
        </span>
        <div class="spacer"></div>
        <a href="{{ route('meja.index') }}" class="btn sm ghost">Meja</a>
        <a href="{{ route('meja.create') }}" class="btn sm">
            <x-icon name="plus" />
            Tambah Meja
        </a>
    </div>

    @if ($errors->any())
        <div class="alert err">
            <x-icon name="alert" />
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @forelse ($batches as $batch)
        @php
            $status = $batch->status;
            $semaiAktif = $batch->semai_aktif;
            $semaiSelesai = $batch->semai_selesai;
            $tanamanAktif = $batch->tanaman_aktif;
            $awal = $tanamanAktif->where('zona', 'awal')->values();
            $pembesaran = $tanamanAktif->where('zona', 'pembesaran')->values();
            $totalSemaiAktif = (int) $semaiAktif->sum('sisa');
        @endphp

        <div class="table-card">
            <div class="table-top">
                <div style="min-width: 0; flex: 1">
                    <div class="table-code">{{ $batch->nama }}</div>
                    <div class="table-desc">
                        Semai {{ $batch->tanggal_semai?->translatedFormat('d M Y') }}
                        · umur {{ $batch->umur_hari }} hari
                    </div>
                </div>
                <span class="pill {{ $status['class'] }}">{{ $status['label'] }}</span>
            </div>

            @if ($semaiAktif->isNotEmpty())
                <div class="plant-box">
                    <div class="zone-head">
                        <span class="zone-tag zt-semai">SEMAI</span>
                        <span class="zone-title">
                            Persemaian{{ $semaiAktif->first()?->tempat_semai ? ' / ' . $semaiAktif->first()->tempat_semai : '' }}
                        </span>
                        <span class="zone-count">
                            {{ $semaiAktif->isNotEmpty() ? $semaiAktif->count() . ' tanaman' : 'selesai' }}
                        </span>
                    </div>

                    @foreach ($semaiAktif as $entry)
                        @php
                            $plant = $entry->plant;
                            $jalur = $plant?->jalur ?? 'pindah';
                            $tujuan = $jalur === 'langsung_1250'
                                ? '1.250 PPM · Meja Pembesaran'
                                : '750 PPM · Meja Awal';
                        @endphp
                        <div class="plant-row tapable" role="button" tabindex="0"
                            data-row-kind="semai"
                            data-nama="{{ $entry->nama_tanaman }}"
                            data-butir="{{ $entry->jumlah_butir }}"
                            data-stok="{{ (int) ($entry->plant?->benihItem?->stock ?? 0) }}"
                            data-ditanam="{{ $entry->jumlah_ditanam }}"
                            data-gagal="{{ $entry->jumlah_gagal }}"
                            data-sisa="{{ $entry->sisa }}"
                            data-tempat="{{ $entry->tempat_semai }}"
                            data-batch="{{ $batch->nama }}"
                            data-jalur="{{ $jalur }}"
                            data-tujuan="{{ $tujuan }}"
                            data-tanam-url="{{ route('semai.plant', $entry) }}"
                            data-update-url="{{ route('semai.update', $entry) }}"
                            data-delete-url="{{ route('semai.destroy', $entry) }}">
                            <span class="soft-icon"
                                style="width: 30px; height: 30px; border-radius: 9px; background: #fff; color: var(--green700)">
                                <x-icon name="sprout" />
                            </span>
                            <div style="flex: 1; min-width: 0">
                                <div class="plant-name">{{ $entry->nama_tanaman }}</div>
                                <div class="plant-qty">
                                    {{ number_format($entry->jumlah_butir, 0, ',', '.') }} butir disemai
                                    @if ($entry->tempat_semai)
                                        · {{ $entry->tempat_semai }}
                                    @endif
                                    · sisa {{ number_format($entry->sisa, 0, ',', '.') }}
                                </div>
                            </div>
                            <div class="plant-row-actions">
                                <button type="button" class="tanam" data-open="sheet-tanam"
                                    data-from-row="1">Tanam</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- 750 PPM --}}
            <div class="plant-box">
                <div class="zone-head">
                    <span class="zone-tag zt-750">750 PPM</span>
                    <span class="zone-title">Meja Awal / Peremajaan</span>
                    <span class="zone-count">{{ $awal->count() }} tanaman</span>
                </div>
                @forelse ($awal as $item)
                    @include('tables._plant-row', ['item' => $item, 'batch' => $batch])
                @empty
                    <div class="ghost-empty">
                        {{ $semaiAktif->isNotEmpty()
                            ? 'Belum ada tanaman — tanam dari Semai dulu.'
                            : 'Belum ada tanaman di Meja Awal.' }}
                    </div>
                @endforelse
            </div>

            {{-- 1.250 PPM --}}
            <div class="plant-box">
                <div class="zone-head">
                    <span class="zone-tag zt-1250">1.250 PPM</span>
                    <span class="zone-title">Meja Pembesaran</span>
                    <span class="zone-count">{{ $pembesaran->count() }} tanaman</span>
                </div>
                @forelse ($pembesaran as $item)
                    @include('tables._plant-row', ['item' => $item, 'batch' => $batch])
                @empty
                    <div class="ghost-empty">
                        {{ $semaiAktif->contains(fn ($e) => ($e->plant?->jalur) === 'langsung_1250')
                            ? 'Belum ada tanaman — Mint langsung ke sini dari Semai.'
                            : 'Belum ada tanaman di Meja Pembesaran.' }}
                    </div>
                @endforelse
            </div>

            <div class="table-actions">
                <span class="muted">
                    {{ $tanamanAktif->count() }} tanaman ·
                    {{ number_format($batch->total_lubang, 0, ',', '.') }} lubang
                    @if ($totalSemaiAktif > 0)
                        · {{ number_format($totalSemaiAktif, 0, ',', '.') }} butir di semai
                    @endif
                </span>
                <div class="spacer"></div>
                <button type="button" class="pill line" style="border: 0; cursor: pointer"
                    data-open="sheet-editbatch-{{ $batch->id }}">Edit Batch</button>
                <form action="{{ route('batches.destroy', $batch) }}" method="POST"
                    onsubmit="return confirm('Hapus batch {{ $batch->nama }} beserta seluruh tanaman & semainya? Stok benih yang belum ditanam dikembalikan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="pill red" style="border: 0; cursor: pointer">Hapus Batch</button>
                </form>
            </div>
        </div>
    @empty
        <div class="empty-state">
            <b>Belum ada batch tanaman</b>
            <p>Tekan Tambah Batch untuk mencatat semai pertama. Stok benih berkurang otomatis saat semai disimpan.</p>
            <button type="button" class="btn sm" data-open="sheet-tambahbatch">
                <x-icon name="plus" />
                Tambah Batch
            </button>
        </div>
    @endforelse

    <div class="section-label" style="margin-top: 16px">
        <x-icon name="clock" />
        Riwayat Terbaru
    </div>
    @if ($recentActivities->isEmpty())
        <div class="ghost-empty" style="padding: 0 4px">Belum ada riwayat tanam, pindah, atau panen.</div>
    @else
        <div class="history-card">
            @foreach ($recentActivities as $activity)
                <div class="history-row">
                    <span class="soft-icon" style="background: var(--green50); color: var(--green700)">
                        <x-icon name="sprout" />
                    </span>
                    <div class="history-meta">
                        <b>{{ $activity->nama_tanaman }} · {{ $activity->batch?->nama ?? '—' }}</b>
                        <small>
                            {{ $activity->tipe_label }}
                            @if ($activity->jumlah > 0)
                                {{ number_format($activity->jumlah, 0, ',', '.') }}
                                {{ $activity->tipe === 'semai' ? 'butir' : ($activity->tipe === 'pindah' ? 'tanaman' : 'lubang') }}
                            @endif
                            @if ($activity->dari)
                                · dari {{ $activity->dari }}
                            @endif
                            @if ($activity->ke)
                                → {{ $activity->ke }}
                            @endif
                        </small>
                        <small style="display: block">
                            {{ $activity->created_at->translatedFormat('d M Y H:i') }} WIB
                            @if ($activity->user)
                                · {{ $activity->user->name }}
                            @endif
                            @if ($activity->keterangan)
                                · {{ $activity->keterangan }}
                            @endif
                        </small>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection

@section('fab')
    <button type="button" class="fab" aria-label="Tambah Batch" data-open="sheet-tambahbatch">
        <x-icon name="plus" />
    </button>
    @include('tables._sheets')
@endsection

@push('scripts')
    @include('tables._scripts')
@endpush
