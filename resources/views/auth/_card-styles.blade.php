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
        .wa-list[hidden] { display: none; }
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
        .wa-note {
            margin: 0;
            padding: 10px 12px;
            border: 1px dashed #dbe8dd;
            border-radius: 12px;
            font-size: 12px;
            line-height: 1.45;
            color: var(--muted);
        }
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
