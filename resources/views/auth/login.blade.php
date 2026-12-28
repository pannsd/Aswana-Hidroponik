<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aswana Hidroponik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Poppins:wght@700&display=swap" rel="stylesheet">

    @include('auth._card-styles')
    @include('auth._pw-toggle-styles')
</head>
<body>
    @php
        $adminNames = collect(explode(',', (string) config('app.admin_whatsapp_names')))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->values();

        $adminContacts = collect(explode(',', (string) config('app.admin_whatsapp')))
            ->map(fn ($number) => preg_replace('/\D+/', '', (string) $number))
            ->filter()
            ->values()
            ->map(function ($number, $index) use ($adminNames) {
                $name = $adminNames->get($index) ?: 'Admin ' . ($index + 1);
                $display = str_starts_with($number, '62') ? '0' . substr($number, 2) : $number;

                return [
                    'name' => $name,
                    'display' => $display,
                    'link' => 'https://wa.me/' . $number . '?text=' . rawurlencode('Halo ' . $name . ', saya lupa kata sandi akun Aswana Hidroponik. Mohon bantuannya.'),
                ];
            });

        $multipleContacts = $adminContacts->count() > 1;
        $waLink = $adminContacts->count() === 1 ? $adminContacts->first()['link'] : '#';
    @endphp

    <main class="card">
        <span class="bar top"></span>

        <div class="head">
            <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="logo">

            <h1>Selamat Datang Kembali</h1>
            <p class="subtitle">Senang melihat Anda kembali. Masuk ke akun Aswana Hidroponik di bawah ini.</p>
            <span class="bar"></span>
        </div>

        @if (session('success'))
            <div class="notice-ok">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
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
                <div class="label-row">
                    <label for="password">Kata Sandi</label>
                    <a href="{{ route('password.change') }}" class="forgot">Lupa kata sandi?</a>
                </div>
                <div class="pw-wrap">
                    <input class="field" type="password" id="password" name="password"
                           placeholder="Masukkan kata sandi..." required>
                    <x-pw-toggle target="password" />
                </div>
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn">Masuk</button>
        </form>

        <div class="footer">
            <span class="bar"></span>
            <p style="margin-top:16px;">Belum punya akun? <a href="{{ route('register') }}">Buat Akun</a></p>
            <p style="margin-top:10px;">
                Butuh bantuan akun?
                <a href="{{ $waLink }}" class="forgot"
                    @if ($multipleContacts) id="waTrigger" @endif
                    @if ($adminContacts->isNotEmpty()) target="_blank" rel="noopener" @else id="waMissing" @endif>Hubungi Admin</a>
            </p>
            <p class="error" id="waMissingNote" hidden style="text-align:center">
                Nomor WhatsApp admin belum diatur. Hubungi programmer untuk mengisinya.
            </p>
            <span class="bar end"></span>
        </div>
    </main>

    @if ($multipleContacts)
        <div class="wa-modal" id="waModal" hidden>
            <div class="wa-sheet" role="dialog" aria-modal="true" aria-labelledby="waTitle">
                <h2 id="waTitle">Hubungi Admin</h2>
                <p>Pilih nomor WhatsApp admin yang ingin dihubungi.</p>
                <div class="wa-list">
                    @foreach ($adminContacts as $contact)
                        <a class="wa-item" href="{{ $contact['link'] }}" target="_blank" rel="noopener">
                            <span class="wa-ico">WA</span>
                            <span>
                                <b>{{ $contact['name'] }}</b>
                                <small>{{ $contact['display'] }}</small>
                            </span>
                        </a>
                    @endforeach
                </div>
                <button type="button" class="wa-cancel" id="waCancel">Batal</button>
            </div>
        </div>
    @endif

    <script>
        const waModal = document.getElementById('waModal');
        const waTrigger = document.getElementById('waTrigger');

        if (waModal && waTrigger) {
            waTrigger.addEventListener('click', (event) => {
                event.preventDefault();
                waModal.hidden = false;
            });

            document.getElementById('waCancel')?.addEventListener('click', () => {
                waModal.hidden = true;
            });

            waModal.addEventListener('click', (event) => {
                if (event.target === waModal) {
                    waModal.hidden = true;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    waModal.hidden = true;
                }
            });
        }

        const waMissing = document.getElementById('waMissing');
        const waMissingNote = document.getElementById('waMissingNote');

        if (waMissing && waMissingNote) {
            waMissing.addEventListener('click', (event) => {
                event.preventDefault();
                waMissingNote.hidden = false;
            });
        }

    </script>
    @include('auth._pw-toggle-script')
</body>
</html>
