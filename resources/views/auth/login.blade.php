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

        $buildContacts = function ($raw, $names, $fallbackPrefix) {
            return collect(explode(',', (string) $raw))
                ->map(fn ($number) => preg_replace('/\D+/', '', (string) $number))
                ->filter()
                ->values()
                ->map(function ($number, $index) use ($names, $fallbackPrefix) {
                    $name = $names->get($index) ?: $fallbackPrefix . ' ' . ($index + 1);
                    $display = str_starts_with($number, '62') ? '0' . substr($number, 2) : $number;

                    return [
                        'name' => $name,
                        'display' => $display,
                        'link' => 'https://wa.me/' . $number . '?text=' . rawurlencode('Halo ' . $name . ', saya lupa kata sandi akun Aswana Hidroponik. Mohon bantuannya.'),
                    ];
                });
        };

        $adminContacts = $buildContacts(config('app.admin_whatsapp'), $adminNames, 'Programmer');
        $ownerContacts = $buildContacts(config('app.owner_whatsapp'), collect(['Owner']), 'Owner');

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
                    <a href="#" class="forgot" id="forgotTrigger">Lupa kata sandi?</a>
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
                    @if ($adminContacts->isNotEmpty()) target="_blank" rel="noopener" @else id="waMissing" @endif>Hubungi Programmer</a>
            </p>
            <p class="error" id="waMissingNote" hidden style="text-align:center">
                Nomor WhatsApp programmer belum diatur.
            </p>
            <span class="bar end"></span>
        </div>
    </main>

    @if ($multipleContacts)
        <div class="wa-modal" id="waModal" hidden>
            <div class="wa-sheet" role="dialog" aria-modal="true" aria-labelledby="waTitle">
                <h2 id="waTitle">Hubungi Programmer</h2>
                <p>Pilih nomor WhatsApp programmer yang ingin dihubungi.</p>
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

    <div class="wa-modal" id="forgotModal" hidden>
        <div class="wa-sheet" role="dialog" aria-modal="true" aria-labelledby="forgotTitle">
            <h2 id="forgotTitle">Hubungi</h2>
            <p id="forgotDesc"></p>
            <div class="wa-list" data-forgot-list="owner" hidden>
                @forelse ($ownerContacts as $contact)
                    <a class="wa-item" href="{{ $contact['link'] }}" target="_blank" rel="noopener">
                        <span class="wa-ico">WA</span>
                        <span>
                            <b>{{ $contact['name'] }}</b>
                            <small>{{ $contact['display'] }}</small>
                        </span>
                    </a>
                @empty
                    <p class="wa-note">Nomor WhatsApp owner belum diatur. Hubungi programmer untuk mengisinya.</p>
                @endforelse
            </div>
            <div class="wa-list" data-forgot-list="programmer" hidden>
                @forelse ($adminContacts as $contact)
                    <a class="wa-item" href="{{ $contact['link'] }}" target="_blank" rel="noopener">
                        <span class="wa-ico">WA</span>
                        <span>
                            <b>{{ $contact['name'] }}</b>
                            <small>{{ $contact['display'] }}</small>
                        </span>
                    </a>
                @empty
                    <p class="wa-note">Nomor WhatsApp programmer belum diatur.</p>
                @endforelse
            </div>
            <button type="button" class="wa-cancel" data-forgot-cancel>Batal</button>
        </div>
    </div>

    <div class="wa-modal" id="roleModal" hidden>
        <div class="wa-sheet" role="dialog" aria-modal="true" aria-labelledby="roleTitle">
            <h2 id="roleTitle">Pilih Kategori</h2>
            <p>Pilih Kategori dulu (Owner/Pekerja) sebelum menghubungi.</p>
            <button type="button" class="wa-cancel" id="roleModalOk">Mengerti</button>
        </div>
    </div>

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

        const forgotTrigger = document.getElementById('forgotTrigger');
        const forgotModal = document.getElementById('forgotModal');
        const roleModal = document.getElementById('roleModal');
        const roleSelect = document.getElementById('role');

        if (forgotTrigger && forgotModal && roleModal && roleSelect) {
            const forgotTitle = document.getElementById('forgotTitle');
            const forgotDesc = document.getElementById('forgotDesc');

            forgotTrigger.addEventListener('click', (event) => {
                event.preventDefault();
                const role = roleSelect.value;

                if (!role) {
                    roleModal.hidden = false;
                    return;
                }

                const isWorker = role === 'pekerja';
                forgotTitle.textContent = isWorker ? 'Hubungi Owner' : 'Hubungi Programmer';
                forgotDesc.textContent = isWorker
                    ? 'Pilih nomor WhatsApp owner untuk meminta bantuan reset kata sandi.'
                    : 'Pilih nomor WhatsApp programmer untuk meminta bantuan reset kata sandi.';

                forgotModal.querySelectorAll('[data-forgot-list]').forEach((list) => {
                    list.hidden = list.dataset.forgotList !== (isWorker ? 'owner' : 'programmer');
                });

                forgotModal.hidden = false;
            });

            document.getElementById('roleModalOk')?.addEventListener('click', () => {
                roleModal.hidden = true;
                roleSelect.focus();
            });

            forgotModal.querySelector('[data-forgot-cancel]')?.addEventListener('click', () => {
                forgotModal.hidden = true;
            });

            roleModal.addEventListener('click', (event) => {
                if (event.target === roleModal) {
                    roleModal.hidden = true;
                }
            });

            forgotModal.addEventListener('click', (event) => {
                if (event.target === forgotModal) {
                    forgotModal.hidden = true;
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    roleModal.hidden = true;
                    forgotModal.hidden = true;
                }
            });
        }

    </script>
    @include('auth._pw-toggle-script')
</body>
</html>
