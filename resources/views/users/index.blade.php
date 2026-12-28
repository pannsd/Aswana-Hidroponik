@extends('layouts.app')

@section('title', 'Manajemen User - Aswana Hidroponik')
@section('page', 'Manajemen User')

@section('content')
    @php($isOwner = auth()->user()?->role === 'owner')
    <div class="section-head">
        <div>
            <div class="section-title">Manajemen Pengguna</div>
            <div class="section-sub">Kelola akun owner dan pekerja yang masuk ke aplikasi.</div>
        </div>
        <div class="spacer"></div>
        @if ($isOwner)
            <a href="{{ route('users.create') }}" class="btn sm">
                <x-icon name="plus" />
                Tambah
            </a>
        @endif
    </div>

    @if (session('temporary_password'))
        @php($temporary = session('temporary_password'))
        <div class="temp-password">
            <div class="temp-password-head">
                <span class="soft-icon" style="background: rgba(46, 125, 91, .12); color: var(--green600)">
                    <x-icon name="key" />
                </span>
                <div>
                    <b>Password baru {{ $temporary['name'] }}</b>
                    <small>Catat sekarang, password hanya ditampilkan sekali.</small>
                </div>
            </div>
            <code>{{ $temporary['password'] }}</code>
            <small>Serahkan password ini ke pengguna untuk masuk. Pengguna bisa menggantinya sendiri lewat Edit akun.</small>
        </div>
    @endif

    <div class="user-summary">
        <div class="card">
            <div class="user-summary-label">Total akun</div>
            <div class="user-summary-value">{{ $totalCount }}</div>
        </div>
        <div class="card">
            <div class="user-summary-label">Aktif</div>
            <div class="user-summary-value green">{{ $activeCount }}</div>
        </div>
        <div class="card">
            <div class="user-summary-label">Nonaktif</div>
            <div class="user-summary-value red">{{ $inactiveCount }}</div>
        </div>
    </div>

    <form action="{{ route('users.index') }}" method="GET" class="user-search">
        <div class="user-search-input">
            <x-icon name="search" />
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama pengguna...">
        </div>
        @if ($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <button type="submit" class="pill line">Cari</button>
    </form>

    <div class="chip-row" style="margin-bottom: 10px">
        <a href="{{ route('users.index', array_filter(['search' => $search])) }}"
            class="chip {{ ! $status ? 'active' : '' }}">
            Semua
        </a>
        <a href="{{ route('users.index', array_filter(['search' => $search, 'status' => 'aktif'])) }}"
            class="chip {{ $status === 'aktif' ? 'active' : '' }}">
            Aktif
        </a>
        <a href="{{ route('users.index', array_filter(['search' => $search, 'status' => 'nonaktif'])) }}"
            class="chip {{ $status === 'nonaktif' ? 'active' : '' }}">
            Nonaktif
        </a>
    </div>

    <div class="card" style="padding: 2px 14px">
        @forelse ($users as $user)
            @php($isSelf = $user->id === auth()->id())
            <div class="user-row">
                <div class="avatar {{ $user->is_active ? '' : 'muted' }}">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="user-meta">
                    <b>
                        {{ $user->name }}
                        @if ($isSelf)
                            <span class="pill green">Anda</span>
                        @endif
                    </b>
                    <small>
                        {{ ucfirst($user->role) }}
                        &bull;
                        {{ $user->last_login_at
                            ? 'Masuk ' . $user->last_login_at->translatedFormat('d M Y, H:i')
                            : 'Belum pernah masuk' }}
                    </small>
                </div>
                <span class="pill {{ $user->is_active ? 'green' : 'red' }}">
                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
                <div class="user-actions">
                    @if ($isOwner || $isSelf)
                        <a href="{{ route('users.edit', $user) }}" class="pill line">Edit</a>
                    @endif

                    @if (($isOwner && ! $isSelf) || (! $isOwner && $isSelf))
                        <form action="{{ route('users.reset-password', $user) }}" method="POST"
                            onsubmit="return confirm('Reset password {{ $user->name }}? Password lama tidak akan berlaku lagi.')">
                            @csrf
                            <button type="submit" class="pill line" style="border: 0; cursor: pointer">
                                Reset
                            </button>
                        </form>
                    @endif

                    @if ($isOwner && ! $isSelf)
                        <form action="{{ route('users.status', $user) }}" method="POST"
                            onsubmit="return confirm('{{ $user->is_active
                                ? 'Nonaktifkan ' . $user->name . '? Akun tidak akan bisa masuk sampai diaktifkan kembali.'
                                : 'Aktifkan ' . $user->name . '?' }}')">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                            <button type="submit"
                                class="pill {{ $user->is_active ? 'red' : 'green' }}"
                                style="border: 0; cursor: pointer">
                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty">
                <span class="soft-icon">
                    <x-icon name="user" />
                </span>
                <h3>Pengguna tidak ditemukan</h3>
                <p>Coba kata kunci lain atau ubah filter status akun.</p>
            </div>
        @endforelse
    </div>
@endsection
