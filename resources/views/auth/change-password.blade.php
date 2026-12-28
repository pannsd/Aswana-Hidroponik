<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - Aswana Hidroponik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Poppins:wght@700&display=swap" rel="stylesheet">

    @include('auth._card-styles')
    @include('auth._pw-toggle-styles')
</head>
<body>
    <main class="card">
        <span class="bar top"></span>

        <div class="head">
            <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="logo">

            <h1>Ganti Kata Sandi</h1>
            <p class="subtitle">Masukkan kata sandi saat ini (atau password sementara), lalu buat kata sandi baru.</p>
            <span class="bar"></span>
        </div>

        @if (session('success'))
            <div class="notice-ok">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('password.change.store') }}">
            @csrf

            <div class="group">
                <div class="label-row"><label for="name">Nama</label></div>
                <input class="field" type="text" id="name" name="name"
                    value="{{ old('name') }}" placeholder="Masukkan nama Anda..." required autofocus>
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="group">
                <div class="label-row"><label for="role">Kategori</label></div>
                <select class="field" id="role" name="role" required>
                    <option value="" disabled {{ old('role') ? '' : 'selected' }}>Pilih Kategori</option>
                    <option value="owner" {{ old('role') == 'owner' ? 'selected' : '' }}>Owner</option>
                    <option value="pekerja" {{ old('role') == 'pekerja' ? 'selected' : '' }}>Pekerja</option>
                </select>
                @error('role') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="group">
                <div class="label-row"><label for="current_password">Password Saat Ini / Sementara</label></div>
                <div class="pw-wrap">
                    <input class="field" type="password" id="current_password" name="current_password"
                        placeholder="Masukkan password saat ini..." required>
                    <x-pw-toggle target="current_password" />
                </div>
                @error('current_password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="group">
                <div class="label-row"><label for="password">Password Baru</label></div>
                <div class="pw-wrap">
                    <input class="field" type="password" id="password" name="password"
                        placeholder="Minimal 6 karakter..." required>
                    <x-pw-toggle target="password" />
                </div>
                <p class="error" style="color: var(--muted)">Minimal 6 karakter dan berbeda dari password saat ini.</p>
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="group">
                <div class="label-row"><label for="password_confirmation">Konfirmasi Password Baru</label></div>
                <div class="pw-wrap">
                    <input class="field" type="password" id="password_confirmation" name="password_confirmation"
                        placeholder="Ulangi password baru..." required>
                    <x-pw-toggle target="password_confirmation" />
                </div>
            </div>

            <button type="submit" class="btn">Simpan Password Baru</button>
        </form>

        <div class="footer">
            <span class="bar"></span>
            <p style="margin-top:16px;">Sudah ingat password? <a href="{{ route('login') }}">Kembali ke Masuk</a></p>
            <span class="bar end"></span>
        </div>
    </main>
    @include('auth._pw-toggle-script')
</body>
</html>
