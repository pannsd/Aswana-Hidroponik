@extends('layouts.app')

@section('title', 'Tambah User - Aswana Hidroponik')
@section('page', 'Tambah User')
@section('back', route('users.index'))

@section('content')
    <div class="section-head">
        <div>
            <div class="section-title">User Baru</div>
            <div class="section-sub">Buat akun Owner atau Pekerja Kebun.</div>
        </div>
    </div>

    <form action="{{ route('users.store') }}" method="POST" class="form-card"
        onsubmit="return confirm('Simpan user baru ini? Akun langsung aktif dan bisa masuk ke aplikasi.')">
        @csrf

        <div class="field">
            <label for="name">Nama Pengguna</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            @error('name')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="role">Peran</label>
            <select id="role" name="role">
                <option value="pekerja" {{ old('role') === 'pekerja' ? 'selected' : '' }}>Pekerja</option>
                <option value="owner" {{ old('role') === 'owner' ? 'selected' : '' }}>Owner</option>
            </select>
            @error('role')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
            @error('password')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">
                <x-icon name="check" />
                Simpan
            </button>
            <a href="{{ route('users.index') }}" class="link">Batal</a>
        </div>
    </form>
@endsection
