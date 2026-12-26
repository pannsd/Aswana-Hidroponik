@php
    $isEdit = isset($order) && $order !== null;
    $totalJenis = count($rows);
    $totalIkat = collect($rows)->sum(fn ($row) => (int) ($row['jumlah_ikat'] ?? 0));

    $statusLabels = [
        'perlu_dipersiapkan' => 'Perlu Dipersiapkan',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai & Diterima',
        'dibatalkan' => 'Dibatalkan',
    ];
    $statusSekarang = $isEdit ? $order->status : 'perlu_dipersiapkan';
@endphp

<form method="POST" action="{{ $action }}" class="ord-form" id="orderForm"
    onsubmit="return confirm('{{ $isEdit ? 'Simpan perubahan data pesanan ini?' : 'Simpan data pesanan baru? Pesanan akan masuk antrean Pesanan Konsumen.' }}')">
    @csrf
    @if ($isEdit)
        @method('PATCH')
    @endif

    <div class="ord-intro">
        <b>{{ $isEdit ? 'Perbarui Pesanan Konsumen' : 'Pencatatan Pesanan Konsumen' }}</b>
        <p>{{ $isEdit
            ? 'Perbarui data pesanan dan jenis sayur yang sudah dicatat sebelumnya.'
            : 'Catat pesanan panen sayuran hidroponik untuk penjadwalan packing dan distribusi.' }}</p>
    </div>

    <div class="ord-form-head">
        <b>{{ $isEdit ? 'Ubah Data Pesanan' : 'Formulir Data Pesanan' }}</b>
        <span><span class="req">*</span> Wajib diisi</span>
    </div>

    @if (($errors ?? null)?->any())
        <div class="ord-err-sticky" role="alert" aria-live="assertive">
            <div class="ord-err-head">
                <x-icon name="alert" />
                <b>Data belum bisa disimpan{{ $errors->count() > 1 ? ' ('.$errors->count().' kesalahan)' : '' }}</b>
            </div>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="field">
        <div class="label-row">
            <label for="nama_pesanan">Nama Pesanan <span class="req">*</span></label>
            <span class="label-hint">ID/Keterangan Order</span>
        </div>
        <input type="text" id="nama_pesanan" name="nama_pesanan"
            value="{{ old('nama_pesanan', $isEdit ? $order->nama_pesanan : '') }}"
            placeholder="Contoh: Order Resto Sehat Alami / Catering #04" required>
    </div>

    <div class="field">
        <div class="label-row">
            <label>Nama Tanaman <span class="req">*</span></label>
            <span class="label-hint">Pilihan Komoditas</span>
        </div>

        <div class="ord-block">
            <div class="ord-block-head">
                <span>Daftar Pesanan (Jenis Sayur) <span class="req">*</span></span>
                <span class="pill green" id="jenisBadge">{{ $totalJenis }} jenis</span>
            </div>

            <div id="itemRows">
                @foreach ($rows as $index => $row)
                    <div class="ord-row">
                        <div class="ord-col">
                            <small>Jenis Tanaman</small>
                            <select name="items[{{ $index }}][nama_tanaman]" required>
                                <option value="">Nama Tanaman</option>
                                @foreach ($commodities as $commodity)
                                    <option value="{{ $commodity }}" {{ ($row['nama_tanaman'] ?? '') === $commodity ? 'selected' : '' }}>
                                        {{ $commodity }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ord-col">
                            <small>Jumlah <span class="req">*</span></small>
                            <div class="ord-qty-wrap">
                                <input type="number" name="items[{{ $index }}][jumlah_ikat]"
                                    min="1" value="{{ (int) ($row['jumlah_ikat'] ?? 1) }}" required>
                                <span>ikat</span>
                            </div>
                        </div>
                        <button type="button" class="ord-del" aria-label="Hapus jenis sayur">
                            <x-icon name="trash" />
                        </button>
                    </div>
                @endforeach
            </div>

            <button type="button" class="ord-add" id="addRow">
                <x-icon name="plus" />
                Tambah Jenis Sayur
            </button>
        </div>
    </div>

    <div class="ord-summary">
        <b>Ringkasan Pesanan</b>
        <div class="ord-sum-row">
            <span>Total Jenis Sayur</span>
            <b id="totalJenis">{{ $totalJenis }} jenis</b>
        </div>
        <div class="ord-sum-row">
            <span>Total Jumlah Pesanan</span>
            <b id="totalIkat">{{ $totalIkat }} ikat</b>
        </div>
    </div>

    <div class="field">
        <div class="label-row">
            <label for="total_harga">Keterangan Harga <span class="req">*</span></label>
        </div>
        <div class="ord-prefix">
            <span>Rp</span>
            <input type="text" id="total_harga" name="total_harga" inputmode="numeric"
                value="{{ old('total_harga', $isEdit ? number_format($order->total_harga, 0, ',', '.') : '') }}"
                placeholder="Contoh: 375.000" required>
        </div>
        <div class="hint">Total Nilai Pesanan (Estimasi acuan Rp 25.000 / kg)</div>
    </div>

    <div class="field">
        <div class="label-row">
            <label for="nama_penerima">Nama Penerima <span class="req">*</span></label>
        </div>
        <div class="ord-field-icon">
            <x-icon name="user" />
            <input type="text" id="nama_penerima" name="nama_penerima"
                value="{{ old('nama_penerima', $isEdit ? $order->nama_penerima : '') }}"
                placeholder="Contoh: Ibu Ratna / Chef Anton (Resto Sehat)" required>
        </div>
    </div>

    <div class="field">
        <div class="label-row">
            <label for="jam_pesanan">Jam &amp; Tanggal Pesanan <span class="req">*</span></label>
        </div>
        <div class="ord-datetime">
            <div class="ord-time">
                <div class="ord-input-icon">
                    <x-icon name="clock" />
                    <input type="time" id="jam_pesanan" name="jam_pesanan"
                        value="{{ old('jam_pesanan', $isEdit ? substr($order->jam_pesanan, 0, 5) : now()->format('H:i')) }}" required>
                </div>
                <span class="ord-wib">WIB</span>
            </div>
            <div class="ord-input-icon">
                <x-icon name="calendar" />
                <input type="date" id="tanggal_pesanan" name="tanggal_pesanan"
                    value="{{ old('tanggal_pesanan', $isEdit ? substr((string) $order->tanggal_pesanan, 0, 10) : now()->format('Y-m-d')) }}" required>
            </div>
        </div>
    </div>

    <div class="ord-statusbox">
        <div class="ord-statusbox-head">
            <span>STATUS {{ $isEdit ? 'PESANAN' : 'AWAL PESANAN' }}</span>
            <span class="ord-status-pill"><span class="dot"></span>{{ $statusLabels[$statusSekarang] ?? 'Perlu Dipersiapkan' }}</span>
        </div>
        <p>Pesanan akan otomatis masuk ke antrean tab Pesanan Konsumen untuk dijadwalkan pemanenan dan validasi tim packing.</p>
    </div>

    <button type="submit" class="btn block ord-submit">{{ $submitLabel ?? ($isEdit ? 'Simpan Perubahan' : 'Simpan Data Pesanan') }}</button>
</form>

<template id="rowTemplate">
    <div class="ord-row">
        <div class="ord-col">
            <small>Jenis Tanaman</small>
            <select name="items[__INDEX__][nama_tanaman]" required>
                <option value="">Nama Tanaman</option>
                @foreach ($commodities as $commodity)
                    <option value="{{ $commodity }}">{{ $commodity }}</option>
                @endforeach
            </select>
        </div>
        <div class="ord-col">
            <small>Jumlah <span class="req">*</span></small>
            <div class="ord-qty-wrap">
                <input type="number" name="items[__INDEX__][jumlah_ikat]" min="1" value="1" required>
                <span>ikat</span>
            </div>
        </div>
        <button type="button" class="ord-del" aria-label="Hapus jenis sayur">
            <x-icon name="trash" />
        </button>
    </div>
</template>

@push('scripts')
<script>
    (function () {
        const rows = document.getElementById('itemRows');
        const template = document.getElementById('rowTemplate');
        const badge = document.getElementById('jenisBadge');
        const totalJenis = document.getElementById('totalJenis');
        const totalIkat = document.getElementById('totalIkat');
        const addRow = document.getElementById('addRow');

        if (!rows || !template) {
            return;
        }

        let nextIndex = {{ $totalJenis }};

        function rowElements() {
            return Array.from(rows.querySelectorAll('.ord-row'));
        }

        function refresh() {
            const items = rowElements();
            const ikat = items.reduce(function (sum, row) {
                const input = row.querySelector('input[type="number"]');
                return sum + (parseInt(input && input.value, 10) || 0);
            }, 0);

            badge.textContent = items.length + ' jenis';
            totalJenis.textContent = items.length + ' jenis';
            totalIkat.textContent = ikat + ' ikat';

            items.forEach(function (row) {
                const remove = row.querySelector('.ord-del');
                if (remove) {
                    remove.disabled = items.length <= 1;
                }
            });
        }

        rows.addEventListener('input', refresh);
        rows.addEventListener('change', refresh);

        rows.addEventListener('click', function (event) {
            const button = event.target.closest('.ord-del');
            if (!button || rowElements().length <= 1) {
                return;
            }

            button.closest('.ord-row').remove();
            refresh();
        });

        addRow.addEventListener('click', function () {
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, nextIndex++));
            refresh();
        });

        refresh();
    })();

    (function () {
        const form = document.getElementById('orderForm');
        const submit = form && form.querySelector('button[type="submit"]');
        if (!form || !submit) return;

        form.addEventListener('submit', function () {
            if (submit.disabled) return;
            submit.disabled = true;
            submit.textContent = 'Menyimpan...';
        });
    })();
</script>
@endpush
