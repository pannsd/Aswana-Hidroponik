@extends('layouts.app')

@section('title', 'Edit User - Aswana Hidroponik')
@section('page', 'Edit User')
@section('back', route('users.index'))

@section('content')
    @php($canChangeRole = auth()->user()?->role === 'owner' && $user->id !== auth()->id())
    <div class="section-head">
        <div>
            <div class="section-title">{{ $user->name }}</div>
            <div class="section-sub">Perbarui nama, peran, atau password.</div>
        </div>
    </div>

    <form action="{{ route('users.update', $user) }}" method="POST" class="form-card"
        onsubmit="return confirm('Simpan perubahan data user ini?')">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">Nama Pengguna</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="role">Peran</label>
            @if ($canChangeRole)
                <select id="role" name="role">
                    <option value="pekerja" {{ old('role', $user->role) === 'pekerja' ? 'selected' : '' }}>Pekerja</option>
                    <option value="owner" {{ old('role', $user->role) === 'owner' ? 'selected' : '' }}>Owner</option>
                </select>
            @else
                <input type="hidden" name="role" value="{{ $user->role }}">
                <input id="role" type="text" value="{{ ucfirst($user->role) }}" disabled>
                <div class="hint">Peran tidak dapat diubah.</div>
            @endif
            @error('role')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password Baru</label>
            <input id="password" type="password" name="password">
            <div class="hint">Kosongkan jika tidak ingin mengganti password.</div>
            @error('password')
                <div class="err">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi Password Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">
                <x-icon name="check" />
                Perbarui
            </button>
            <a href="{{ route('users.index') }}" class="link">Batal</a>
        </div>
    </form>
@endsection
