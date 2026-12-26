@extends('layouts.app')

@section('title', 'Edit Meja - Aswana Hidroponik')
@section('screen', 'Edit Meja')
@section('screenSub', $meja->label)
@section('back', route('meja.index'))

@section('content')
    <form action="{{ route('meja.update', $meja) }}" method="POST"
        onsubmit="return confirm('Simpan perubahan meja ini? Tanaman, zona PPM, dan usia batch tidak berubah.')">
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

        <div class="note">
            <x-icon name="info" />
            <span>Mengubah nama meja tidak mengubah tanaman, zona PPM, maupun usia batch di dalamnya.</span>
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
