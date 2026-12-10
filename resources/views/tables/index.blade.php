@extends('layouts.app')

@section('title', 'Meja Tanam - Aswana Hidroponik')
@section('page', 'Meja Tanam')

@section('fab')
    <a href="{{ route('plantings.index') }}" class="fab" aria-label="Input Data Baru">
        <x-icon name="plus" />
    </a>
@endsection

@section('content')
    <div class="row" style="margin-bottom: 14px">
        <span class="chip active">
            Semua Meja
            <span class="count">{{ $tables->count() }}</span>
        </span>
        <div class="spacer"></div>
        <a href="{{ route('tables.create') }}" class="btn sm">
            <x-icon name="plus" />
            Tambah Meja
        </a>
    </div>

    @if ($tables->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="sprout" />
            </span>
            <h3>Belum ada meja tanam</h3>
            <p>Tambahkan meja tanam untuk mulai memantau siklus tanaman hidroponik.</p>
            <a href="{{ route('tables.create') }}" class="btn">
                <x-icon name="plus" />
                Tambah Meja
            </a>
        </div>
    @else
        @foreach ($tables as $table)
            @php
                $plantings = $table->plantings;
                $terpakai = (int) ($table->total_ditanam ?? 0);
                $kapasitas = (int) $table->kapasitas_lubang;
                $sisa = max(0, $kapasitas - $terpakai);

                if ($terpakai === 0) {
                    $statusLabel = 'Kosong';
                    $statusClass = 'line';
                } elseif ($sisa === 0) {
                    $statusLabel = 'Penuh';
                    $statusClass = 'red';
                } else {
                    $statusLabel = 'Sisa ' . number_format($sisa, 0, ',', '.') . ' lubang';
                    $statusClass = 'amber';
                }
            @endphp

            <div class="table-card">
                <div class="table-top">
                    <div style="min-width: 0; flex: 1">
                        <div class="table-code">{{ $table->kode_meja }}</div>
                        <div class="table-desc">{{ $table->keterangan ?: 'Deskripsi Lubang' }}</div>
                    </div>
                    <span class="pill {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="plant-box">
                    @forelse ($plantings as $planting)
                        <div class="plant-row">
                            <span class="soft-icon"
                                style="width: 30px; height: 30px; border-radius: 9px; background: #fff; color: var(--green700)">
                                <x-icon name="sprout" />
                            </span>
                            <div style="flex: 1; min-width: 0">
                                <div class="plant-name">{{ $planting->nama_tanaman }}</div>
                                <div class="plant-qty">
                                    {{ number_format($planting->jumlah_tanam, 0, ',', '.') }} netpot
                                    · tanam {{ $planting->tanggal_tanam->translatedFormat('d M Y') }}
                                </div>
                            </div>
                            <div class="plant-row-actions">
                                <form action="{{ route('plantings.harvest', $planting) }}" method="POST"
                                    onsubmit="return confirm('Catat panen {{ $planting->nama_tanaman }} di {{ $table->kode_meja }}?')">
                                    @csrf
                                    <button type="submit">Panen</button>
                                </form>
                                <form action="{{ route('plantings.destroy', $planting) }}" method="POST"
                                    onsubmit="return confirm('Hapus tanaman {{ $planting->nama_tanaman }} dari {{ $table->kode_meja }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="danger">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="row between">
                            <div>
                                <div class="plant-name" style="font-size: 11.5px; color: var(--muted)">
                                    Belum ada tanaman
                                </div>
                                <div class="plant-qty">
                                    {{ number_format($terpakai, 0, ',', '.') }} /
                                    {{ number_format($kapasitas, 0, ',', '.') }} lubang terpakai
                                </div>
                                <div class="plant-qty" style="margin-top: 2px">
                                    Tekan tombol + di bawah untuk mencatat tanam.
                                </div>
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="table-actions">
                    <span class="muted">
                        {{ number_format($terpakai, 0, ',', '.') }} /
                        {{ number_format($kapasitas, 0, ',', '.') }} lubang
                    </span>
                    <div class="spacer"></div>
                    <a href="{{ route('tables.edit', $table) }}" class="pill line">Edit</a>
                    <form action="{{ route('tables.destroy', $table) }}" method="POST"
                        onsubmit="return confirm('Hapus meja {{ $table->kode_meja }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="pill red" style="border: 0; cursor: pointer">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endsection
