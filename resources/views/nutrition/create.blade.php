@extends('layouts.app')

@section('title', 'Catat Nutrisi - Aswana Hidroponik')
@section('screen', 'Catat Nutrisi')
@section('screenSub', 'Nutrisi Tandon')
@section('back', route('nutrition.index'))

@section('content')
@include('nutrition._styles')

@php
    $selectedSession = old('session', $defaultSession);
    $tandon = $tandoons->firstWhere('id', (int) old('tandon_id', $selectedTandon)) ?? $tandoons->first();
    $todayPagi = $todayUsages->get($tandon->id . ':pagi');
    $todaySore = $todayUsages->get($tandon->id . ':sore');
@endphp

<div class="nut">
    <div class="nut-stock-hint">
        <x-icon name="info" />
        <div>
            Stok tersedia:
            <b>{{ number_format((int) $stock['A']->stock, 0, ',', '.') }} ml A</b>
            dan
            <b>{{ number_format((int) $stock['B']->stock, 0, ',', '.') }} ml B</b>.
            Stok baru berkurang setelah kamu menekan konfirmasi.
        </div>
    </div>

    <form action="{{ route('nutrition.store') }}" method="POST" class="form-card"
        onsubmit="return confirm('Catat pemakaian nutrisi ini? Stok Nutrisi A dan B akan dikurangi sesuai dosis setelah konfirmasi.')">
        @csrf

        <div class="field">
            @if ($lockedTandon)
                <label>Tandon <span class="req">*</span></label>
                <input type="hidden" name="tandon_id" value="{{ $tandon->id }}">
                <div class="nut-locked-value">
                    <x-icon name="sprout" />
                    <span>{{ $tandon->name }} — {{ $tandon->ppm_label }}</span>
                </div>
            @else
                <label for="tandon_id">Tandon <span class="req">*</span></label>
                <select id="tandon_id" name="tandon_id" required>
                    @foreach ($tandoons as $option)
                        <option value="{{ $option->id }}"
                            data-ppm="{{ $option->target_ppm }}"
                            @selected((int) old('tandon_id', $selectedTandon) === $option->id)>
                            {{ $option->name }} — {{ $option->ppm_label }}
                        </option>
                    @endforeach
                </select>
                @error('tandon_id') <div class="err">{{ $message }}</div> @enderror
            @endif

            <div class="nut-today">
                Standar {{ $tandon->ppm_label }} ({{ strtolower($tandon->standard_note) }}).<br>
                Hari ini:
                <b>Pagi</b> {{ $todayPagi ? $todayPagi->dose_a . ' / ' . $todayPagi->dose_b . ' ml' : 'belum dicatat' }} ·
                <b>Sore</b> {{ $todaySore ? $todaySore->dose_a . ' / ' . $todaySore->dose_b . ' ml' : 'belum dicatat' }}
            </div>
        </div>

        <div class="nut-pair">
            <div class="field">
                <label for="usage_date">Tanggal <span class="req">*</span></label>
                <div class="input-icon">
                    <x-icon name="calendar" />
                    <input id="usage_date" type="date" name="usage_date"
                        value="{{ old('usage_date', now()->toDateString()) }}"
                        max="{{ now()->toDateString() }}"
                        min="{{ now()->subDays(30)->toDateString() }}" required>
                </div>
                @error('usage_date') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label>Waktu Pemberian <span class="req">*</span></label>
                @if ($lockedSession)
                    <input type="hidden" name="session" value="{{ $selectedSession }}">
                    <div class="nut-seg">
                        <label class="on">{{ $selectedSession === 'pagi' ? 'Pagi' : 'Sore' }}</label>
                    </div>
                @else
                    <div class="nut-seg">
                        <label class="{{ $selectedSession === 'pagi' ? 'on' : '' }}">
                            <input type="radio" name="session" value="pagi" @checked($selectedSession === 'pagi')>
                            Pagi
                        </label>
                        <label class="{{ $selectedSession === 'sore' ? 'on' : '' }}">
                            <input type="radio" name="session" value="sore" @checked($selectedSession === 'sore')>
                            Sore
                        </label>
                    </div>
                @endif
                @error('session') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="inv-form-title" style="margin-top:6px">Jumlah Nutrisi</div>

        <div class="nut-pair">
            <div class="field">
                <label for="dose_a">Nutrisi A <span class="req">*</span></label>
                <div class="input-suffix">
                    <input id="dose_a" type="number" name="dose_a" min="0" max="100000" step="5"
                        value="{{ old('dose_a', $defaultDose) }}" required>
                    <span>ml</span>
                </div>
                @error('dose_a') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="dose_b">Nutrisi B <span class="req">*</span></label>
                <div class="input-suffix">
                    <input id="dose_b" type="number" name="dose_b" min="0" max="100000" step="5"
                        value="{{ old('dose_b', $defaultDose) }}" required>
                    <span>ml</span>
                </div>
                @error('dose_b') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="hint-line" style="margin:-2px 0 12px">
            200 ml hanya nilai awal. Sesuaikan dengan kebutuhan PPM hari itu.
        </div>

        <div class="nut-pair">
            <div class="field">
                <label for="ppm_before">PPM Sebelum</label>
                <input id="ppm_before" type="number" name="ppm_before" min="0" max="3000"
                    value="{{ old('ppm_before') }}" placeholder="Contoh: 690">
                @error('ppm_before') <div class="err">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="ppm_after">PPM Sesudah</label>
                <input id="ppm_after" type="number" name="ppm_after" min="0" max="3000"
                    value="{{ old('ppm_after') }}" placeholder="Contoh: 750">
                @error('ppm_after') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="field" style="margin-bottom:0">
            <label for="note">Catatan (Opsional)</label>
            <textarea id="note" name="note" rows="3" maxlength="200"
                placeholder="Contoh: Air sumur ditambah 40 liter.">{{ old('note') }}</textarea>
            <div class="counter" data-counter="note">0/200</div>
            @error('note') <div class="err">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn block" style="margin-top:14px">
            Konfirmasi &amp; Kurangi Stok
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
