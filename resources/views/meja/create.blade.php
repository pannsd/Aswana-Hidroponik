@extends('layouts.app')

@section('title', 'Tambah Meja - Aswana Hidroponik')
@section('screen', 'Tambah Meja')
@section('screenSub', '1 meja = 8 baris × 40 lubang · 1 zona PPM')
@section('back', route('meja.index'))

@section('content')
    <form action="{{ route('meja.store') }}" method="POST"
        onsubmit="return confirm('Simpan meja baru ini? Meja langsung punya 8 baris (baris 1–8), masing-masing 40 lubang (total 320 lubang), dan zona PPM yang dipilih.')">
        @csrf

        <div class="field">
            <label for="kode_meja">Nama Meja <span class="req">*</span></label>
            <input id="kode_meja" type="text" name="kode_meja" value="{{ old('kode_meja') }}"
                placeholder="Contoh: Meja 01" autocomplete="off" required>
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
                    <option value="{{ $value }}" @selected(old('zona', 'awal') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('zona')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="note">
            <x-icon name="info" />
            <span>
                Setiap meja hanya punya <b>satu zona PPM</b>: <b>750 PPM</b> untuk Meja Awal atau <b>1.250 PPM</b>
                untuk Meja Pembesaran. Meja punya <b>8 baris</b> (baris 1–8) dengan <b>40 lubang per baris</b>
                (total 320 lubang). Satu baris hanya bisa diisi <b>1 tanaman aktif</b>.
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
