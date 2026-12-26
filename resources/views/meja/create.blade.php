@extends('layouts.app')

@section('title', 'Tambah Meja - Aswana Hidroponik')
@section('screen', 'Tambah Meja')
@section('screenSub', '1 meja = 8 baris')
@section('back', route('meja.index'))

@section('content')
    <form action="{{ route('meja.store') }}" method="POST"
        onsubmit="return confirm('Simpan meja baru ini? Meja langsung punya 8 baris (baris 1–8).')">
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

        <div class="note">
            <x-icon name="info" />
            <span>
                Setiap meja memiliki <b>8 baris</b> (baris 1–8). Jumlah lubang per baris diisi aktual oleh petugas
                saat menanam, jadi kapasitas tidak dikunci di awal.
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
