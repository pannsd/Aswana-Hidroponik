@php
    /** @var \App\Models\BatchPlant $item */
    $jalur = $item->plant?->jalur ?? 'pindah';
    $bisaPindah = $item->butuh_pindah;
@endphp

<div class="plant-row tapable" role="button" tabindex="0"
    data-row-kind="plant"
    data-nama="{{ $item->nama_tanaman }}"
    data-jumlah="{{ $item->jumlah_lubang }}"
    data-meja-id="{{ $item->planting_table_id }}"
    data-meja="{{ $item->meja?->label }}"
    data-barisdari="{{ $item->baris_dari }}"
    data-barissampai="{{ $item->baris_sampai }}"
    data-zona="{{ $item->zona }}"
    data-zona-label="{{ $item->zona_label }}"
    data-zona-ppm="{{ $item->zona_ppm }}"
    data-jalur="{{ $jalur }}"
    data-jalur-label="{{ \App\Models\Plant::jalurLabel($jalur) }}"
    data-bisa-pindah="{{ $bisaPindah ? '1' : '0' }}"
    data-tanggal="{{ $item->tanggal_tanam?->translatedFormat('d M Y') }}"
    data-batch="{{ $batch->nama }}"
    data-batch-tanggal="{{ $batch->tanggal_semai?->translatedFormat('d M Y') }}"
    data-umur="{{ $batch->umur_hari }}"
    data-update-url="{{ route('tanaman.update', $item) }}"
    data-delete-url="{{ route('tanaman.destroy', $item) }}"
    data-move-url="{{ route('tanaman.move', $item) }}"
    data-harvest-url="{{ route('tanaman.harvest', $item) }}">
    <span class="soft-icon"
        style="width: 30px; height: 30px; border-radius: 9px; background: #fff; color: var(--green700)">
        <x-icon name="sprout" />
    </span>
    <div style="flex: 1; min-width: 0">
        <div class="plant-name">{{ $item->nama_tanaman }}</div>
        <div class="plant-qty">
            {{ number_format($item->jumlah_lubang, 0, ',', '.') }} lubang · {{ $item->lokasi }}
        </div>
    </div>
    <div class="plant-row-actions">
        @if ($bisaPindah)
            <button type="button" class="pindah" data-open="sheet-pindah">Pindah</button>
        @endif
        <form action="{{ route('tanaman.harvest', $item) }}" method="POST"
            onsubmit="return confirm('Catat panen {{ $item->nama_tanaman }} {{ $item->jumlah_lubang }} lubang di {{ $item->lokasi }}?')">
            @csrf
            <button type="submit" class="panen">Panen</button>
        </form>
    </div>
</div>
