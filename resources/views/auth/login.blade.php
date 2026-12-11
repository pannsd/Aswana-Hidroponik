<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aswana Hidroponik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Poppins:wght@700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-page: #d8e8dc;
            --card: #ffffff;
            --ink: #1a1a1a;
            --muted: #4b4f4c;
            --field: #f3f6f2;
            --placeholder: #8a918c;
            --primary: #0b3a27;
            --line: #b9c7bd;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--bg-page);
            font-family: 'Inter', system-ui, sans-serif;
            color: var(--ink);
            overflow-y: auto;
        }

        .card {
            position: relative;
            width: 100%;
            max-width: 390px;
            background: var(--card);
            border-radius: 32px;
            padding: 32px 22px 28px;
            box-shadow: 0 8px 30px rgba(11, 58, 39, 0.08);
            margin: auto;
        }

        .bar {
            display: block;
            width: 32px;
            height: 3px;
            border-radius: 2px;
            background: var(--line);
            margin: 0 auto;
        }
        .bar.top { position: absolute; top: 14px; left: 50%; transform: translateX(-50%); }

        .head { text-align: center; padding: 0 8px; }

        .logo { width: 72px; height: auto; margin: 0 auto 14px; display: block; object-fit: contain; }

        h1 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 22px;
            line-height: 1.25;
            letter-spacing: -0.2px;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 13px;
            line-height: 1.6;
            color: var(--muted);
            margin-bottom: 14px;
        }

        form { margin-top: 18px; }

        .group { margin-bottom: 16px; }

        .label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        label, .forgot {
            font-size: 13px;
            font-weight: 500;
            color: var(--ink);
        }
        .forgot { font-weight: 600; text-decoration: none; }
        .forgot:hover { text-decoration: underline; }

        .field {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            border: 1.5px solid transparent;
            border-radius: 14px;
            background: var(--field);
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            color: var(--ink);
            outline: none;
            transition: border-color .15s, background .15s, box-shadow .15s;
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        .field::placeholder { color: var(--placeholder); }
        .field:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(11, 58, 39, 0.12);
        }

        select.field {
            appearance: none;
            -webkit-appearance: none;
            cursor: pointer;
            padding-right: 40px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%231a1a1a' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
        }

        .btn {
            width: 100%;
            height: 50px;
            margin-top: 22px;
            border: 0;
            border-radius: 14px;
            background: var(--primary);
            color: #fff;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(11, 58, 39, 0.25);
            transition: transform .1s, filter .15s;
        }
        .btn:hover { filter: brightness(1.15); }
        .btn:active { transform: scale(0.99); }

        .pw-wrap { position: relative; }
        .pw-wrap .field { padding-right: 46px; }
        .pw-toggle {
            position: absolute;
            top: 50%;
            right: 6px;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--placeholder);
            cursor: pointer;
            transform: translateY(-50%);
        }
        .pw-toggle:hover { background: #eef3ee; color: var(--primary); }
        .pw-toggle svg { width: 19px; height: 19px; }
        .pw-toggle svg[hidden] { display: none; }

        .error { color: #b3261e; font-size: 12px; margin-top: 6px; }

        .notice-ok {
            margin-top: 14px;
            padding: 10px 12px;
            border: 1px solid #cfe6d3;
            border-radius: 12px;
            background: #eef8ef;
            color: #1d6b3a;
            font-size: 12.5px;
            font-weight: 500;
            text-align: center;
        }

        .footer {
            text-align: center;
            font-size: 13px;
            color: var(--ink);
            margin-top: 18px;
        }
        .footer a { color: var(--ink); font-weight: 700; text-decoration: underline; }
        .footer .bar { margin-bottom: 16px; }
        .footer .bar.end { margin: 18px auto 0; }

        /* Pilihan nomor WhatsApp admin */
        .wa-modal {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding: 16px;
            background: rgba(16, 40, 28, 0.45);
        }
        .wa-modal[hidden] { display: none; }
        .wa-sheet {
            width: 100%;
            max-width: 390px;
            padding: 18px 16px 14px;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 18px 40px rgba(11, 58, 39, 0.25);
        }
        .wa-sheet h2 { font-family: 'Poppins', sans-serif; font-size: 17px; margin-bottom: 4px; }
        .wa-sheet > p { font-size: 12.5px; color: var(--muted); margin-bottom: 12px; }
        .wa-list { display: grid; gap: 8px; }
        .wa-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid #dbe8dd;
            border-radius: 14px;
            background: #f6faf5;
            color: var(--ink);
            text-decoration: none;
        }
        .wa-item:active { transform: scale(0.995); }
        .wa-ico {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            flex: 0 0 auto;
            border-radius: 11px;
            background: #25d366;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
        }
        .wa-item b { display: block; font-size: 13px; }
        .wa-item small { display: block; margin-top: 1px; font-size: 11px; color: var(--muted); }
        .wa-cancel {
            width: 100%;
            height: 42px;
            margin-top: 10px;
            border: 0;
            border-radius: 12px;
            background: var(--field);
            color: var(--ink);
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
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
                    <a href="{{ $waLink }}" class="forgot"
                        @if ($multipleContacts) id="waTrigger" @endif
                        @if ($adminContacts->isNotEmpty()) target="_blank" rel="noopener" @else id="waMissing" @endif>Lupa kata sandi?</a>
                </div>
                <div class="pw-wrap">
                    <input class="field" type="password" id="password" name="password"
                           placeholder="Masukkan kata sandi..." required>
                    <button type="button" class="pw-toggle" id="pwToggle"
                            aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg id="pwEye" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg id="pwEyeOff" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true" hidden>
                            <path d="M3 3l18 18"/>
                            <path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.4 4.2"/>
                            <path d="M6.6 6.6A17.7 17.7 0 0 0 2 12s3.5 7 10 7a10.7 10.7 0 0 0 4.4-.9"/>
                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                        </svg>
                    </button>
                </div>
                @error('password') <p class="error">{{ $message }}</p> @enderror
                <p class="error" id="waMissingNote" hidden>
                    Nomor WhatsApp admin belum diatur. Hubungi programmer untuk mengisinya.
                </p>
            </div>

            <button type="submit" class="btn">Masuk</button>
        </form>

        <div class="footer">
            <span class="bar"></span>
            <p style="margin-top:16px;">Belum punya akun? <a href="{{ route('register') }}">Buat Akun</a></p>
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

        const pwToggle = document.getElementById('pwToggle');
        const pwInput = document.getElementById('password');
        const pwEye = document.getElementById('pwEye');
        const pwEyeOff = document.getElementById('pwEyeOff');

        if (pwToggle && pwInput && pwEye && pwEyeOff) {
            pwToggle.addEventListener('click', () => {
                const show = pwInput.type === 'password';
                pwInput.type = show ? 'text' : 'password';
                pwToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                pwToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                pwEye.hidden = show;
                pwEyeOff.hidden = !show;
                pwInput.focus();
            });
        }
    </script>
</body>
</html>