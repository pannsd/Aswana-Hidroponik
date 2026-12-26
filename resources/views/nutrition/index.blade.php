@extends('layouts.app')

@section('title', 'Nutrisi - Aswana Hidroponik')
@section('page', 'Nutrisi')

@section('fab')
    <a href="{{ route('nutrition.create') }}" class="fab" aria-label="Catat Nutrisi">
        <x-icon name="plus" />
    </a>
@endsection

@section('content')
@include('nutrition._styles')

@php
    $periodUrl = fn (int $target) => route('nutrition.index', array_filter([
        'hari' => $target,
        'tandon' => $tandonId,
    ]));

    $itemA = $stock['A'];
    $itemB = $stock['B'];

    $groups = $usages->groupBy(fn ($usage) => $usage->usage_date->toDateString());
@endphp

<div class="nut">
    <div class="nut-stock">
        <div class="nut-stock-card">
            <div class="nut-stock-top">
                <span class="dot" style="width:7px;height:7px;border-radius:50%;background:#3a6fd8"></span>
                <span>NUTRISI A</span>
            </div>
            <b class="{{ $itemA->is_low ? 'low' : '' }}">
                {{ number_format((int) $itemA->stock, 0, ',', '.') }} <small style="display:inline;font-size:10px">ml</small>
            </b>
            <small>Min. {{ number_format((int) $itemA->min_stock, 0, ',', '.') }} ml</small>
            <div class="progress"><i style="width: {{ round($itemA->level * 100) }}%"></i></div>
        </div>

        <div class="nut-stock-card">
            <div class="nut-stock-top">
                <span class="dot" style="width:7px;height:7px;border-radius:50%;background:#7a5af8"></span>
                <span>NUTRISI B</span>
            </div>
            <b class="{{ $itemB->is_low ? 'low' : '' }}">
                {{ number_format((int) $itemB->stock, 0, ',', '.') }} <small style="display:inline;font-size:10px">ml</small>
            </b>
            <small>Min. {{ number_format((int) $itemB->min_stock, 0, ',', '.') }} ml</small>
            <div class="progress"><i style="width: {{ round($itemB->level * 100) }}%"></i></div>
        </div>
    </div>

    @if ($itemA->is_low || $itemB->is_low)
        <div class="alert err" style="margin-bottom:10px">
            <x-icon name="alert" />
            <span>
                Stok menipis:
                @if ($itemA->is_low) Nutrisi A sisa {{ (int) $itemA->stock }} ml. @endif
                @if ($itemB->is_low) Nutrisi B sisa {{ (int) $itemB->stock }} ml. @endif
                Segera tambah stok lewat Inventaris.
            </span>
        </div>
    @endif

    <div class="section-head" style="margin-bottom:8px">
        <div class="section-title">Hari Ini</div>
        <div class="spacer"></div>
        <span class="section-sub">{{ now()->translatedFormat('d M Y') }}</span>
    </div>

    <div class="list-card" style="margin-bottom:14px">
        @foreach ($tandoons as $tandon)
            @php
                $pagi = $todayUsages->get($tandon->id . ':pagi');
                $sore = $todayUsages->get($tandon->id . ':sore');
            @endphp

            <div class="nut-tandon">
                <div class="nut-tandon-head">
                    <span class="soft-icon" style="width:30px;height:30px;border-radius:9px;background:rgba(46,125,91,.12);color:var(--green600)">
                        <x-icon name="sprout" />
                    </span>
                    <div style="flex:1;min-width:0">
                        <b>{{ $tandon->name }}</b>
                        <small>{{ $tandon->ppm_label }} · {{ $tandon->standard_note }}</small>
                    </div>
                </div>

                <div class="nut-sessions">
                    @foreach (['pagi' => $pagi, 'sore' => $sore] as $session => $usage)
                        <div class="nut-session {{ $usage ? 'done' : '' }}">
                            <span>
                                {{ ucfirst($session) }}
                                <small>
                                    @if ($usage)
                                        {{ $usage->dose_a }} / {{ $usage->dose_b }} ml
                                    @else
                                        Belum dicatat
                                    @endif
                                </small>
                            </span>
                            @if ($usage)
                                <x-icon name="check" />
                            @else
                                <a href="{{ route('nutrition.create', ['tandon' => $tandon->id, 'session' => $session]) }}"
                                    class="pill line" style="font-size:8.5px;padding:3px 7px">Catat</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="inv-info" style="margin-bottom:14px">
        <x-icon name="info" />
        <div>
            <b>Stok berkurang setelah konfirmasi</b>
            <p>
                Jumlah 200 ml hanya nilai awal. Petugas menyesuaikan sesuai PPM hari itu
                (panas &amp; penguapan tinggi biasanya lebih banyak), lalu stok A dan B
                dipotong otomatis sebesar angka yang dikonfirmasi.
            </p>
        </div>
    </div>

    <div class="nut-toolbar">
        @foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari'] as $value => $label)
            <a href="{{ $periodUrl($value) }}" class="chip {{ $days === $value ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('nutrition.index') }}" class="nut-filter">
        <input type="hidden" name="hari" value="{{ $days }}">
        <select name="tandon" onchange="this.form.submit()">
            <option value="">Semua tandon</option>
            @foreach ($tandoons as $tandon)
                <option value="{{ $tandon->id }}" @selected($tandonId === $tandon->id)>{{ $tandon->name }}</option>
            @endforeach
        </select>
    </form>

    <div class="nut-total">
        <div>
            <span>Total Nutrisi A</span>
            <b>{{ number_format($totals['a'], 0, ',', '.') }} <small>ml</small></b>
        </div>
        <div>
            <span>Total Nutrisi B</span>
            <b>{{ number_format($totals['b'], 0, ',', '.') }} <small>ml</small></b>
        </div>
    </div>

    @if ($usages->isEmpty())
        <div class="card empty">
            <span class="soft-icon" style="background: rgba(107,127,114,.12); color: var(--muted)">
                <x-icon name="list" />
            </span>
            <h3>Belum ada riwayat</h3>
            <p>Pemakaian nutrisi yang dikonfirmasi akan muncul di sini.</p>
            <a href="{{ route('nutrition.create') }}" class="btn">
                <x-icon name="plus" />
                Catat Nutrisi
            </a>
        </div>
    @else
        @foreach ($groups as $date => $rows)
            <div class="nut-group-title">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d M Y') }}</div>

            @foreach ($rows as $usage)
                <div class="nut-log {{ $usage->is_void ? 'void' : '' }}">
                    <div class="nut-log-top">
                        <div class="nut-log-title">
                            <b>{{ $usage->tandon?->name ?? 'Tandon' }}</b>
                            <small>
                                {{ $usage->sessionLabel }} · {{ $usage->created_at->format('H:i') }} WIB
                                @if ($usage->is_void)
                                    · dibatalkan {{ $usage->voidedBy?->name ? 'oleh ' . $usage->voidedBy->name : '' }}
                                @endif
                            </small>
                        </div>
                        <div class="nut-log-qty">
                            <b>{{ $usage->dose_a }} ml A</b>
                            <b>{{ $usage->dose_b }} ml B</b>
                            @if ($usage->is_void)
                                <small>dikembalikan</small>
                            @elseif ($usage->ppm_before || $usage->ppm_after)
                                <small>{{ $usage->ppm_before ?? '—' }} → {{ $usage->ppm_after ?? '—' }} PPM</small>
                            @endif
                        </div>
                    </div>

                    <div class="nut-log-meta">
                        <x-icon name="user" />
                        <span>{{ $usage->user?->name ?? 'Petugas tidak tercatat' }}</span>
                        @if ($usage->note)
                            <span>· {{ $usage->note }}</span>
                        @endif
                        @if ($usage->is_void)
                            <span class="pill red" style="font-size:8px;padding:2px 6px">Dibatalkan</span>
                        @endif
                    </div>

                    @unless ($usage->is_void)
                        <div class="nut-log-actions">
                            <a href="{{ route('nutrition.edit', $usage) }}" class="btn ghost sm">
                                <x-icon name="edit" />
                                Koreksi
                            </a>
                            <form action="{{ route('nutrition.void', $usage) }}" method="POST"
                                onsubmit="return confirm('Batalkan catatan ini? Stok A dan B akan dikembalikan.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn danger sm">
                                    <x-icon name="trash" />
                                    Batalkan
                                </button>
                            </form>
                        </div>
                    @endunless
                </div>
            @endforeach
        @endforeach
    @endif
</div>
@endsection
