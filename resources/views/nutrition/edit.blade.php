@extends('layouts.app')

@section('title', 'Koreksi Nutrisi - Aswana Hidroponik')
@section('screen', 'Koreksi Catatan')
@section('screenSub', 'Nutrisi Tandon')
@section('back', route('nutrition.index'))

@section('content')
@include('nutrition._styles')

<div class="nut">
    <div class="nut-readonly">
        <div>
            <span>Tandon</span>
            <b>{{ $usage->tandon?->name ?? 'Tandon' }}</b>
        </div>
        <div>
            <span>Sesi</span>
            <b>{{ $usage->sessionLabel }}, {{ $usage->usage_date->translatedFormat('d M Y') }}</b>
        </div>
        <div>
            <span>Dicatat oleh</span>
            <b>{{ $usage->user?->name ?? 'Petugas' }}</b>
        </div>
        <div>
            <span>Stok saat ini</span>
            <b>{{ (int) $stock['A']->stock }} / {{ (int) $stock['B']->stock }} ml</b>
        </div>
    </div>

    <div class="inv-info">
        <x-icon name="info" />
        <div>
            <b>Hanya jumlah yang bisa dikoreksi</b>
            <p>
                Stok A dan B disesuaikan dengan selisih angka baru, bukan dihitung ulang.
                Kalau catatan ini dibatalkan, stok dikembalikan penuh.
            </p>
        </div>
    </div>

    <form action="{{ route('nutrition.update', $usage) }}" method="POST" class="form-card"
        onsubmit="return confirm('Simpan koreksi catatan ini? Stok Nutrisi A dan B disesuaikan dengan selisih dosis baru.')">
        @csrf
        @method('PATCH')

        <div class="inv-form-title">Jumlah Nutrisi</div>

        <div class="nut-pair">
            <div class="field">
                <label for="dose_a">Nutrisi A <span class="req">*</span></label>
                <div class="input-suffix">
                    <input id="dose_a" type="number" name="dose_a" min="0" max="100000" step="5"
                        value="{{ old('dose_a', $usage->dose_a) }}" required>
                    <span>ml</span>
                </div>
                @error('dose_a') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="dose_b">Nutrisi B <span class="req">*</span></label>
                <div class="input-suffix">
                    <input id="dose_b" type="number" name="dose_b" min="0" max="100000" step="5"
                        value="{{ old('dose_b', $usage->dose_b) }}" required>
                    <span>ml</span>
                </div>
                @error('dose_b') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="nut-pair">
            <div class="field">
                <label for="ppm_before">PPM Sebelum</label>
                <input id="ppm_before" type="number" name="ppm_before" min="0" max="3000"
                    value="{{ old('ppm_before', $usage->ppm_before) }}">
                @error('ppm_before') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="ppm_after">PPM Sesudah</label>
                <input id="ppm_after" type="number" name="ppm_after" min="0" max="3000"
                    value="{{ old('ppm_after', $usage->ppm_after) }}">
                @error('ppm_after') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field" style="margin-bottom:0">
            <label for="note">Catatan (Opsional)</label>
            <textarea id="note" name="note" rows="3" maxlength="200">{{ old('note', $usage->note) }}</textarea>
            <div class="counter" data-counter="note">0/200</div>
            @error('note') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn block" style="margin-top:14px">Simpan Koreksi</button>
    </form>

    <form action="{{ route('nutrition.void', $usage) }}" method="POST" style="margin-top:10px"
        onsubmit="return confirm('Batalkan catatan ini? Stok A dan B akan dikembalikan.');">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn danger block">
            <x-icon name="trash" />
            Batalkan Catatan
        </button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-counter]').forEach(function (label) {
        var field = document.getElementById(label.dataset.counter);

        if (!field) return;

        var sync = function () {
            label.textContent = field.value.length + '/' + field.maxLength;
        };

        field.addEventListener('input', sync);
        sync();
    });
</script>
@endpush
