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

        .error { color: #b3261e; font-size: 12px; margin-top: 6px; }

        .footer {
            text-align: center;
            font-size: 13px;
            color: var(--ink);
            margin-top: 18px;
        }
        .footer a { color: var(--ink); font-weight: 700; text-decoration: underline; }
        .footer .bar { margin-bottom: 16px; }
        .footer .bar.end { margin: 18px auto 0; }
    </style>
</head>
<body>
    <main class="card">
        <span class="bar top"></span>

        <div class="head">
            <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="logo">

            <h1>Selamat Datang Kembali</h1>
            <p class="subtitle">Senang melihat Anda kembali. Masuk ke akun Aswana Hidroponik di bawah ini.</p>
            <span class="bar"></span>
        </div>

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
                    <a href="#" class="forgot">Lupa kata sandi?</a>
                </div>
                <input class="field" type="password" id="password" name="password"
                       placeholder="Masukkan kata sandi..." required>
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="btn">Masuk</button>
        </form>

        <div class="footer">
            <span class="bar"></span>
            <p style="margin-top:16px;">Belum punya akun? <a href="{{ route('register') }}">Buat Akun</a></p>
            <span class="bar end"></span>
        </div>
    </main>
</body>
</html>