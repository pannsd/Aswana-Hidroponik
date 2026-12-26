@include('nutrition._styles')

@php
    $itemA = $nutrition['items']['A'];
    $itemB = $nutrition['items']['B'];
    $logged = $nutrition['logged'];
    $target = $nutrition['target'];
@endphp

<div class="section">
    <div class="section-head">
        <div class="section-title">Nutrisi Hari Ini</div>
        <div class="spacer"></div>
        <a href="{{ route('nutrition.index') }}" class="pill line">Riwayat</a>
    </div>

    <div class="nut-stock" style="margin-bottom:10px">
        <div class="nut-stock-card">
            <div class="nut-stock-top">
                <span style="width:7px;height:7px;border-radius:50%;background:#3a6fd8;display:inline-block"></span>
                <span>NUTRISI A</span>
            </div>
            <b class="{{ $itemA->is_low ? 'low' : '' }}">{{ number_format((int) $itemA->stock, 0, ',', '.') }}
                <small style="display:inline;font-size:10px">ml</small>
            </b>
            <small>dari min. {{ number_format((int) $itemA->min_stock, 0, ',', '.') }} ml</small>
            <div class="progress"><i style="width: {{ round($itemA->level * 100) }}%"></i></div>
        </div>

        <div class="nut-stock-card">
            <div class="nut-stock-top">
                <span style="width:7px;height:7px;border-radius:50%;background:#7a5af8;display:inline-block"></span>
                <span>NUTRISI B</span>
            </div>
            <b class="{{ $itemB->is_low ? 'low' : '' }}">{{ number_format((int) $itemB->stock, 0, ',', '.') }}
                <small style="display:inline;font-size:10px">ml</small>
            </b>
            <small>dari min. {{ number_format((int) $itemB->min_stock, 0, ',', '.') }} ml</small>
            <div class="progress"><i style="width: {{ round($itemB->level * 100) }}%"></i></div>
        </div>
    </div>

    <div class="list-card">
        @foreach ($nutrition['tandoons'] as $tandon)
            @php
                $pagi = $nutrition['today']->get($tandon->id . ':pagi');
                $sore = $nutrition['today']->get($tandon->id . ':sore');
            @endphp

            <div class="list-row" style="align-items:flex-start">
                <span class="soft-icon" style="background: rgba(46,125,91,.12); color: var(--green600)">
                    <x-icon name="sprout" />
                </span>
                <span class="txt">
                    <b>{{ $tandon->name }}</b>
                    <small>{{ $tandon->ppm_label }} · {{ strtolower($tandon->standard_note) }}</small>
                    <span style="display:flex; gap:6px; margin-top:6px">
                        @if ($pagi)
                            <span class="pill gray">Pagi</span>
                        @else
                            <a href="{{ route('nutrition.create', ['tandon' => $tandon->id, 'session' => 'pagi']) }}"
                                class="pill">Pagi</a>
                        @endif
                        @if ($sore)
                            <span class="pill gray">Sore</span>
                        @else
                            <a href="{{ route('nutrition.create', ['tandon' => $tandon->id, 'session' => 'sore']) }}"
                                class="pill">Sore</a>
                        @endif
                    </span>
                </span>
            </div>
        @endforeach
    </div>

    <a href="{{ route('nutrition.create') }}" class="btn block" style="margin-top:10px">
        <x-icon name="plus" />
        Catat Nutrisi
        <span style="opacity:.7; font-weight:600">· {{ $logged }}/{{ $target }}</span>
    </a>
</div>
