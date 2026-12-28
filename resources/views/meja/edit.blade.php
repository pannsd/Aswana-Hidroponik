@extends('layouts.app')

@section('title', 'Edit Meja - Aswana Hidroponik')
@section('screen', 'Edit Meja')
@section('screenSub', $meja->label . ' · ' . $meja->zona_label)
@section('back', route('meja.index'))

@section('content')
    <form action="{{ route('meja.update', $meja) }}" method="POST"
        onsubmit="return confirm('Simpan perubahan meja ini? Tanaman dan usia batch tidak berubah.')">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="kode_meja">Nama Meja <span class="req">*</span></label>
            <input id="kode_meja" type="text" name="kode_meja"
                value="{{ old('kode_meja', $meja->label) }}" placeholder="Contoh: Meja 01" autocomplete="off" required>
            <div class="hint-line">
                <x-icon name="info" />
                <span>Nama meja ditampilkan sebagai Meja 01, Meja 02, dst.</span>
            </div>
            @error('kode_meja')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="zona">Zona PPM <span class="req">*</span></label>
            <select id="zona" name="zona" required>
                @foreach (\App\Models\PlantingTable::ZONA_OPTIONS as $value => $label)
                    <option value="{{ $value }}" @selected(old('zona', $meja->zona) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('zona')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="note">
            <x-icon name="info" />
            <span>
                Satu meja hanya untuk satu zona PPM. Zona bisa diubah bila meja <b>tidak sedang berisi tanaman aktif</b>.
                Mengubah nama meja tidak mengubah tanaman maupun usia batch di dalamnya. Setiap baris berkapasitas
                <b>40 lubang</b> (total <b>320 lubang</b> per meja) dan hanya untuk <b>1 tanaman aktif</b>.
            </span>
        </div>

        <div class="btn-row">
            <a href="{{ route('meja.index') }}" class="btn ghost">Batal</a>
            <button type="submit" class="btn">
                <x-icon name="check" />
                Simpan
            </button>
        </div>
    </form>
@endsection
