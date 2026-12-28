@php
    $mejaOptions = $mejas ?? collect();
    $plantOptions = $plants ?? collect();
    $mejaTerisi = $mejaOptions->mapWithKeys(fn ($meja) => [
        $meja->id => $meja->batchPlants
            ->map(fn ($p) => [
                'id' => $p->id,
                'nama' => $p->nama_tanaman,
                'dari' => (int) $p->baris_dari,
                'sampai' => (int) $p->baris_sampai,
            ])
            ->values()
            ->toJson(),
    ]);
@endphp

<div class="scrim" data-close></div>

<div class="sheet" id="sheet-detail">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
        <div class="sheet-title">Detail Tanaman</div>
        <button type="button" class="sheet-close" data-close>✕</button>
    </div>
    <div class="sheet-plant">
        <span class="soft-icon"><x-icon name="sprout" /></span>
        <div style="flex: 1; min-width: 0">
            <div class="plant-name" id="detail-nama">—</div>
            <div class="plant-qty" id="detail-qty">—</div>
        </div>
        <span class="pill green" id="detail-pill">750 PPM</span>
    </div>
    <div class="fact-list">
        <div class="fact"><span>Batch</span><b id="detail-batch">—</b></div>
        <div class="fact"><span>Usia (otomatis)</span><b id="detail-umur">—</b></div>
        <div class="fact"><span>Zona sekarang</span><b id="detail-zona">—</b></div>
        <div class="fact"><span>Jalur tanaman</span><b id="detail-jalur">—</b></div>
    </div>
    <div class="sheet-actions">
        <button type="button" class="btn ghost" id="btn-edit-plant">Edit</button>
        <form id="detail-delete-form" method="POST" onsubmit="return confirm('Hapus tanaman ini dari meja karena gagal sebelum panen? Sisa semai tidak kembali dan stok benih tetap berkurang.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn danger" style="width: 100%">Hapus</button>
        </form>
    </div>
    <div class="sheet-note">Pindah &amp; Panen ada di baris kartu · <b>Hapus</b> untuk tanaman gagal sebelum panen (sisa semai tidak kembali)</div>
</div>

<div class="sheet" id="sheet-editplant">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
        <div class="sheet-title">Edit Tanaman</div>
        <button type="button" class="sheet-close" data-close>✕</button>
    </div>
    <div class="sheet-plant">
        <span class="soft-icon"><x-icon name="sprout" /></span>
        <div style="flex: 1; min-width: 0">
            <div class="plant-name" id="editplant-nama">—</div>
            <div class="plant-qty">Koreksi jumlah lubang, meja, atau baris · {{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang/baris</div>
        </div>
        <span class="zone-tag zt-750" id="editplant-zona">750 PPM</span>
    </div>
    <form id="editplant-form" method="POST">
        @csrf
        @method('PATCH')
        <div class="field">
            <label>Meja</label>
            <select name="planting_table_id" id="editplant-meja" required>
                @foreach ($mejaOptions as $meja)
                    <option value="{{ $meja->id }}" data-zona="{{ $meja->zona }}" data-ppm="{{ $meja->zona_ppm }}" data-terisi="{{ $mejaTerisi[$meja->id] ?? '[]' }}">{{ $meja->label }} ({{ $meja->zona_label }})</option>
                @endforeach
            </select>
        </div>
        <div class="form-grid">
            <div class="field">
                <label>Baris dari</label>
                <select name="baris_dari" id="editplant-dari" required>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}">Baris {{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="field">
                <label>Baris sampai</label>
                <select name="baris_sampai" id="editplant-sampai" required>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}">Baris {{ $i }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="hint" id="editplant-baris-hint" style="margin-bottom: 9px"></div>
        <div class="field" style="margin-bottom: 0">
            <label>Jumlah lubang <span class="req">*</span></label>
            <div class="input-suffix">
                <input type="number" name="jumlah_lubang" id="editplant-jumlah" min="1" max="320" required>
                <span>lubang</span>
            </div>
            <div class="hint">Maksimal {{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang per baris. Stok benih tidak berubah saat data tanaman dikoreksi.</div>
        </div>
        <div class="sheet-actions">
            <button type="button" class="btn ghost" data-close>Batal</button>
            <button type="submit" class="btn">Simpan</button>
        </div>
    </form>
</div>

<div class="sheet" id="sheet-pindah">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
        <div class="sheet-title">Pindah ke Meja Pembesaran</div>
        <button type="button" class="sheet-close" data-close>✕</button>
    </div>
    <div class="sheet-plant">
        <span class="soft-icon"><x-icon name="sprout" /></span>
        <div style="flex: 1; min-width: 0">
            <div class="plant-name" id="pindah-nama">—</div>
            <div class="plant-qty" id="pindah-qty">—</div>
        </div>
        <span class="zone-tag zt-1250" id="pindah-tag">1.250 PPM</span>
    </div>
    <div class="sheet-hint">
        Pindah ke <b>Meja Pembesaran · 1.250 PPM</b>. Usia tetap ikut batch <b id="pindah-batch">—</b> (tidak direset).
        Stok benih tidak tersentuh. Baris tujuan harus kosong; 1 baris = {{ \App\Models\BatchPlant::LUBANG_PER_BARIS }} lubang.
    </div>
    <form id="pindah-form" method="POST">
        @csrf
        <div class="field">
            <label>Meja tujuan</label>
            <select name="planting_table_id" required>
                @foreach ($mejaOptions as $meja)
                    <option value="{{ $meja->id }}" data-zona="{{ $meja->zona }}" data-ppm="{{ $meja->zona_ppm }}" data-terisi="{{ $mejaTerisi[$meja->id] ?? '[]' }}">{{ $meja->label }} ({{ $meja->zona_label }})</option>
                @endforeach
            </select>
        </div>
        <div class="form-grid">
            <div class="field">
                <label>Baris dari</label>
                <select name="baris_dari" id="pindah-dari" required>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}">Baris {{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="field">
                <label>Baris sampai</label>
                <select name="baris_sampai" id="pindah-sampai" required>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}">Baris {{ $i }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="hint" id="pindah-baris-hint" style="margin-bottom: 9px"></div>
        <div class="field" style="margin-bottom: 0">
            <label>Jumlah dipindah</label>
            <div class="input-suffix">
                <input type="number" name="jumlah" id="pindah-jumlah" min="1" required>
                <span>tanaman</span>
            </div>
        </div>
        <div class="sheet-actions">
            <button type="button" class="btn ghost" data-close>Batal</button>
            <button type="submit" class="btn">Pindahkan</button>
        </div>
    </form>
</div>

<div class="sheet" id="sheet-semai">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
        <div class="sheet-title">Detail Semai</div>
        <button type="button" class="sheet-close" data-close>✕</button>
    </div>
    <div class="sheet-plant">
        <span class="soft-icon"><x-icon name="sprout" /></span>
        <div style="flex: 1; min-width: 0">
            <div class="plant-name" id="semai-nama">—</div>
            <div class="plant-qty" id="semai-qty">—</div>
        </div>
        <span class="zone-tag zt-semai">SEMAI</span>
    </div>
    <div class="fact-list">
        <div class="fact"><span>Batch</span><b id="semai-batch">—</b></div>
        <div class="fact"><span>Jumlah disemai</span><b id="semai-butir">—</b></div>
        <div class="fact"><span>Sudah ditanam ke meja</span><b id="semai-ditanam">—</b></div>
        <div class="fact"><span>Gagal semai</span><b id="semai-gagal">—</b></div>
        <div class="fact"><span>Sisa di semai</span><b id="semai-sisa">—</b></div>
    </div>
    <form id="semai-form" method="POST">
        @csrf
        @method('PATCH')
        <div class="form-grid">
            <div class="field">
                <label>Jumlah butir disemai <span class="req">*</span></label>
                <div class="input-suffix">
                    <input type="number" name="jumlah_butir" id="semai-input-butir" min="1" required>
                    <span>butir</span>
                </div>
            </div>
            <div class="field">
                <label>Pemakaian benih <span class="req">*</span></label>
                <div class="input-suffix">
                    <input type="number" name="gram_dipakai" id="semai-input-gram" step="0.01" min="0.01" max="100000" value="0.25" required>
                    <span>gram</span>
                </div>
            </div>
        </div>
        <div class="field">
            <label>Tempat semai</label>
            <input type="text" name="tempat_semai" id="semai-input-tempat" maxlength="60" placeholder="Contoh: Baki A">
        </div>
        <div class="semai-stock-note" id="semai-stock-note"></div>
        <div class="sheet-note" style="text-align: left; margin-top: 0" id="semai-hint">
            Ubah jumlah butir → stok tetap. Ubah gram dipakai → stok dikoreksi selisihnya + log audit.
        </div>
        <div class="sheet-actions">
            <button type="button" class="btn ghost" data-close>Batal</button>
            <button type="submit" class="btn">Simpan</button>
        </div>
    </form>
    <form id="semai-delete-form" method="POST" style="margin-top: 9px"
        onsubmit="return confirm('Hapus entri semai ini (salah input)? Stok benih dikembalikan sesuai gram yang tercatat bila belum ada yang ditanam.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn danger" style="width: 100%" id="semai-delete-btn">Hapus Semai</button>
    </form>
    <div class="sheet-note">Hapus hanya bisa jika belum ada bibit yang ditanam ke meja.</div>
</div>

<div class="sheet" id="sheet-tanam">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
        <div class="sheet-title" id="tanam-title">Tanam ke Meja Awal</div>
        <button type="button" class="sheet-close" data-close>✕</button>
    </div>
    <div class="sheet-plant">
        <span class="soft-icon"><x-icon name="sprout" /></span>
        <div style="flex: 1; min-width: 0">
            <div class="plant-name" id="tanam-nama">—</div>
            <div class="plant-qty" id="tanam-qty">—</div>
        </div>
        <span class="zone-tag zt-semai">SEMAI</span>
    </div>
    <div class="sheet-hint amber">
        Stok benih sudah dipotong saat semai — di langkah ini <b>tidak memotong stok lagi</b>.
        <span id="tanam-tujuan"></span>
    </div>
    <form id="tanam-form" method="POST">
        @csrf
        <div class="field">
            <label>Meja tujuan <span class="req">*</span></label>
            <select name="planting_table_id" required>
                @foreach ($mejaOptions as $meja)
                    <option value="{{ $meja->id }}" data-zona="{{ $meja->zona }}" data-ppm="{{ $meja->zona_ppm }}" data-terisi="{{ $mejaTerisi[$meja->id] ?? '[]' }}">{{ $meja->label }} ({{ $meja->zona_label }})</option>
                @endforeach
            </select>
        </div>
        <div class="form-grid">
            <div class="field">
                <label>Baris dari</label>
                <select name="baris_dari" required>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}">Baris {{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="field">
                <label>Baris sampai</label>
                <select name="baris_sampai" required>
                    @for ($i = 1; $i <= 8; $i++)
                        <option value="{{ $i }}">Baris {{ $i }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="hint" id="tanam-baris-hint" style="margin-bottom: 9px"></div>
        <div class="field">
            <label>Jumlah hidup <span class="req">*</span></label>
            <div class="input-suffix">
                <input type="number" name="jumlah_hidup" id="tanam-hidup" min="0" required>
                <span>lubang</span>
            </div>
        </div>
        <div class="form-grid" style="align-items: center">
            <div class="summary-pair" style="margin-bottom: 0">
                <div class="sum-box ok"><span>DITANAM KE MEJA</span><b id="tanam-sum-hidup">0 lubang</b></div>
                <div class="sum-box bad"><span>GAGAL / RUSAK SEMAI</span><b id="tanam-sum-gagal">0 butir</b></div>
            </div>
        </div>
        <div class="field" style="margin-bottom: 0; margin-top: 9px">
            <label style="display: flex; align-items: center; gap: 7px; font-size: 10px; color: var(--ink); cursor: pointer">
                <input type="checkbox" name="selesai" value="1" id="tanam-selesai" checked
                    style="width: 14px; height: 14px; padding: 0; accent-color: var(--green700)">
                Tandai sisa yang belum ditanam sebagai gagal semai
            </label>
            <div class="hint" id="tanam-note">
                Selisih jumlah semai − jumlah hidup otomatis dicatat gagal semai; stok benih tidak kembali.
            </div>
        </div>
        <div class="sheet-actions">
            <button type="button" class="btn ghost" data-close>Batal</button>
            <button type="submit" class="btn">Tanam</button>
        </div>
    </form>
</div>

<div class="sheet" id="sheet-tambahbatch">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
        <div class="sheet-title">Tambah Batch</div>
        <button type="button" class="sheet-close" data-close>✕</button>
    </div>
    <form action="{{ route('batches.store') }}" method="POST" id="tambahbatch-form" class="js-stock-form"
        data-confirm="Simpan batch dan semai ini? Stok benih dipotong sesuai gram dipakai tiap entri (default 0,25 gram).">
        @csrf
        <div class="form-grid form-grid-batch">
            <div class="field">
                <label>Tanggal semai <span class="req">*</span></label>
                <div class="input-icon">
                    <x-icon name="calendar" />
                    <input type="date" name="tanggal_semai" value="{{ now()->toDateString() }}" required>
                </div>
            </div>
            <div class="field">
                <label>Nama / label batch</label>
                <input type="text" name="nama" maxlength="60" placeholder="Otomatis: {{ \App\Models\PlantBatch::nextDefaultName() }}">
            </div>
        </div>
        <div class="field">
            <label>Catatan (opsional)</label>
            <input type="text" name="catatan" maxlength="150" placeholder="Contoh: semai di baki A">
        </div>

        <div class="sheet-section">
            <b>Tanaman yang disemai</b>
        </div>
        <div id="tambah-items"></div>
        <button type="button" class="add-plant" id="btn-add-item">
            <x-icon name="plus" />
            Tambah Tanaman
        </button>

        <div class="rules-box" style="margin-top: 10px">
            <div class="rules-head" style="padding: 8px 11px 6px; background: var(--amber-soft); border-bottom: 1px solid #F0D9B4; font-size: 10px; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; color: #7B4A0E; border-radius: 12px 12px 0 0">
                Aturan stok benih
            </div>
            <div style="padding: 8px 11px; font-size: 9.5px; line-height: 1.45; color: #6B4A1C; background: #FFF9EE; border-radius: 0 0 12px 12px">
                Stok benih berkurang <b>sesuai pemakaian gram tiap entri semai</b> setelah kamu menekan Simpan.
                Default <b>0,25 gram</b> (1 gram = 4 kali semai); kalau sesi itu butuh lebih, ubah angkanya (mis. 0,5 gram).
                Jumlah butir tetap dicatat untuk bibit yang disemai. Stok kurang → batch ditolak dan stok tidak berubah.
                Benih gagal semai tidak mengembalikan stok.
            </div>
        </div>

        <div class="sheet-actions">
            <button type="button" class="btn ghost" data-close>Batal</button>
            <button type="submit" class="btn">Simpan</button>
        </div>
    </form>
</div>

<template id="tpl-semai-item">
    <div class="semai-item-row">
        <div class="field">
            <label>Tanaman</label>
            <select name="items[__IDX__][plant_id]" required>
                <option value="" disabled selected>Pilih</option>
                @foreach ($plantOptions as $plant)
                    <option value="{{ $plant->id }}"
                        data-nama="{{ $plant->nama }}"
                        data-stok="{{ (float) ($plant->benihItem?->stock ?? 0) }}">{{ $plant->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Butir</label>
            <input type="number" name="items[__IDX__][jumlah_butir]" min="1" max="100000" placeholder="50" required>
        </div>
        <div class="field">
            <label>Gram</label>
            <input type="number" name="items[__IDX__][gram_dipakai]" step="0.01" min="0.01" max="100000" value="0.25" required>
        </div>
        <div class="field">
            <label>Tempat semai</label>
            <input type="text" name="items[__IDX__][tempat_semai]" maxlength="60" placeholder="Baki A">
        </div>
        <button type="button" class="remove-item" aria-label="Hapus baris">✕</button>
        <div class="semai-stock-note"></div>
    </div>
</template>

@foreach ($batches as $batch)
    <div class="sheet" id="sheet-editbatch-{{ $batch->id }}">
        <div class="sheet-handle"></div>
        <div class="sheet-head">
            <div class="sheet-title">Edit Batch · {{ $batch->nama }}</div>
            <button type="button" class="sheet-close" data-close>✕</button>
        </div>

        <form id="editbatch-form-{{ $batch->id }}" action="{{ route('batches.update', $batch) }}" method="POST"
            onsubmit="return confirm('Simpan perubahan batch ini? Usia semua tanaman dihitung ulang dari tanggal semai baru; tidak ada yang dipindah atau dipanen otomatis.')">
            @csrf
            @method('PATCH')
            <div class="form-grid form-grid-batch">
                <div class="field">
                    <label>Tanggal semai <span class="req">*</span></label>
                    <div class="input-icon">
                        <x-icon name="calendar" />
                        <input type="date" name="tanggal_semai" value="{{ $batch->tanggal_semai?->toDateString() }}" required>
                    </div>
                </div>
                <div class="field">
                    <label>Nama / label batch</label>
                    <input type="text" name="nama" value="{{ $batch->nama }}" maxlength="60">
                </div>
            </div>
            <div class="field" style="margin-bottom: 0">
                <label>Catatan (opsional)</label>
                <input type="text" name="catatan" value="{{ $batch->catatan }}" maxlength="150" placeholder="Contoh: semai di baki A">
            </div>
        </form>

        <div class="sheet-section">
            <b>Tanaman di batch ini</b>
            <small>{{ $batch->semaiEntries->count() + $batch->plants->count() }} entri</small>
        </div>
        <div class="batch-list">
            @foreach ($batch->semaiEntries as $entry)
                <div class="bp-row">
                    <div class="bp-main">
                        <div class="bp-name">{{ $entry->nama_tanaman }} <span class="zone-tag zt-semai" style="font-size: 8px; padding: 2px 5px">SEMAI</span></div>
                        <div class="bp-meta">
                            {{ number_format($entry->jumlah_butir, 0, ',', '.') }} butir disemai
                            · {{ \App\Models\InventoryItem::formatStock($entry->gram_dipakai ?? 0.25) }} gram
                            · ditanam {{ number_format($entry->jumlah_ditanam, 0, ',', '.') }}
                            · gagal {{ number_format($entry->jumlah_gagal, 0, ',', '.') }}
                            @if ($entry->tempat_semai)
                                · {{ $entry->tempat_semai }}
                            @endif
                        </div>
                    </div>
                    <span class="bp-qty">{{ number_format($entry->sisa, 0, ',', '.') }} butir sisa</span>
                    @if ($entry->jumlah_ditanam === 0)
                        <form action="{{ route('semai.destroy', $entry) }}" method="POST"
                            onsubmit="return confirm('Hapus semai {{ $entry->nama_tanaman }} {{ $entry->jumlah_butir }} butir (salah input)? Stok benih dikembalikan sesuai gram yang tercatat.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bp-del">Hapus</button>
                        </form>
                    @endif
                </div>
            @endforeach
            @foreach ($batch->plants as $item)
                <div class="bp-row">
                    <div class="bp-main">
                        <div class="bp-name">{{ $item->nama_tanaman }}</div>
                        <div class="bp-meta">
                            {{ $item->zona_ppm }} PPM · {{ $item->lokasi }}
                            @if (! $item->isAktif())
                                · sudah panen
                            @endif
                        </div>
                    </div>
                    <span class="bp-qty">{{ number_format($item->jumlah_lubang, 0, ',', '.') }} lubang</span>
                    <form action="{{ route('tanaman.destroy', $item) }}" method="POST"
                        onsubmit="return confirm('Hapus {{ $item->nama_tanaman }} {{ $item->jumlah_lubang }} lubang di {{ $item->lokasi }} karena gagal sebelum panen? Sisa semai tidak kembali dan stok benih tetap berkurang.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bp-del">Hapus</button>
                    </form>
                </div>
            @endforeach
            @if ($batch->semaiEntries->isEmpty() && $batch->plants->isEmpty())
                <div class="bp-row">
                    <div class="bp-main"><div class="bp-meta">Belum ada tanaman di batch ini.</div></div>
                </div>
            @endif
        </div>

        <button type="button" class="add-plant" data-toggle="inline-add-{{ $batch->id }}">
            <x-icon name="plus" />
            Tambah Tanaman (semai baru)
        </button>

        <div class="inline-add" id="inline-add-{{ $batch->id }}">
            <form action="{{ route('semai.store', $batch) }}" method="POST" class="js-stock-form"
                data-confirm="Tambah semai ke batch ini? Stok benih berkurang sesuai gram dipakai (default 0,25 gram).">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label>Jenis tanaman</label>
                        <select name="plant_id" required>
                            <option value="" disabled selected>Pilih</option>
                            @foreach ($plants as $plant)
                                <option value="{{ $plant->id }}"
                                    data-nama="{{ $plant->nama }}"
                                    data-stok="{{ (float) ($plant->benihItem?->stock ?? 0) }}">{{ $plant->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>Jumlah butir</label>
                        <div class="input-suffix">
                            <input type="number" name="jumlah_butir" min="1" max="100000" placeholder="50" required>
                            <span>butir</span>
                        </div>
                    </div>
                    <div class="field">
                        <label>Pemakaian benih</label>
                        <div class="input-suffix">
                            <input type="number" name="gram_dipakai" step="0.01" min="0.01" max="100000" value="0.25" required>
                            <span>gram</span>
                        </div>
                    </div>
                    <div class="field">
                        <label>Tempat semai</label>
                        <input type="text" name="tempat_semai" maxlength="60" placeholder="Baki A">
                    </div>
                </div>
                <div class="semai-stock-note"></div>
                <button type="submit" class="btn block sm">Simpan Semai · stok benih berkurang</button>
                <div style="height: 8px"></div>
            </form>
        </div>

        <div class="sheet-note" style="text-align: left">
            Ubah tanggal semai → <b>usia semua tanaman ikut berubah</b>; tidak ada yang dipindah/dipanen otomatis.
            Stok benih dipotong sesuai gram dipakai per sesi semai (default 0,25 gram; 1 gram = 4 kali semai). Hapus semai/batch = salah input — gram dikembalikan hanya bila belum ada yang ditanam. Gagal semai dicatat saat tanam ke meja; hapus tanaman di meja <b>tidak menyentuh stok</b>.
        </div>

        <div class="sheet-actions">
            <button type="button" class="btn ghost" data-close>Batal</button>
            <button type="submit" class="btn" form="editbatch-form-{{ $batch->id }}">Simpan</button>
        </div>
    </div>
@endforeach
