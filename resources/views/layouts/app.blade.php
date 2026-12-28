<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#063320">
    <title>@yield('title', 'Aswana Hidroponik')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Poppins:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="app-frame">
        @hasSection('screen')
            <header class="app-header">
                <a href="@yield('back', route('dashboard'))" class="icon-btn" aria-label="Kembali">
                    <x-icon name="arrow-left" />
                </a>
                <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="app-logo">
                <div>
                    <div class="app-title screen-title">@yield('screen')</div>
                    @hasSection('screenSub')
                        <div class="app-subtitle">@yield('screenSub')</div>
                    @endif
                </div>
                <div class="header-actions">
                    @include('layouts._account-menu')
                    <form action="{{ route('logout') }}" method="POST"
                        onsubmit="return confirm('Keluar dari akun ini?')">
                        @csrf
                        <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                            <x-icon name="logout" />
                        </button>
                    </form>
                </div>
            </header>

            <main class="app-content {{ View::hasSection('withNav') ? '' : 'no-nav' }}">
        @else
            <header class="app-header">
                @hasSection('back')
                    <a href="@yield('back')" class="icon-btn" aria-label="Kembali">
                        <x-icon name="arrow-left" />
                    </a>
                @endif
                <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="app-logo">
                <div>
                    <div class="app-title">Aswana Hidroponik</div>
                    <div class="app-subtitle">@yield('page', 'Beranda')</div>
                </div>
                <div class="header-actions">
                    @include('layouts._account-menu')
                    <form action="{{ route('logout') }}" method="POST"
                        onsubmit="return confirm('Keluar dari akun ini?')">
                        @csrf
                        <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                            <x-icon name="logout" />
                        </button>
                    </form>
                </div>
            </header>

            <main class="app-content">
        @endif

            <x-toast />

            @yield('content')
        </main>

        @yield('fab')

        @if (! View::hasSection('screen') || View::hasSection('withNav'))
            <nav class="bottom-nav">
                <a href="{{ route('dashboard') }}"
                    class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-ico"><x-icon name="home" /></span>
                    Beranda
                </a>
                <a href="{{ route('tables.index') }}"
                    class="nav-item {{ request()->routeIs('tables.*', 'plantings.*') ? 'active' : '' }}">
                    <span class="nav-ico"><x-icon name="sprout" /></span>
                    Tanam
                </a>
                @if (auth()->user()?->role === 'owner')
                    <a href="{{ route('pesanan') }}"
                        class="nav-item {{ request()->routeIs('pesanan*') ? 'active' : '' }}">
                        <span class="nav-ico"><x-icon name="receipt" /></span>
                        Pesanan
                    </a>
                @endif
                <a href="{{ route('inventaris') }}"
                    class="nav-item {{ request()->routeIs('inventaris', 'inventory.*', 'nutrition.*') ? 'active' : '' }}">
                    <span class="nav-ico"><x-icon name="box" /></span>
                    Inventaris
                </a>
            </nav>
        @endif
    </div>

    @stack('scripts')

    <script>
        // Menu akun khusus owner: Manajemen User.
        (function () {
            var toggle = document.querySelector('[data-account-toggle]');
            var menu = document.querySelector('[data-account-menu]');
            var sheet = document.querySelector('[data-account-sheet]');
            if (!toggle || !menu || !sheet) return;

            function close() {
                sheet.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }

            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                var willOpen = sheet.hidden;
                sheet.hidden = !willOpen;
                toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });

            document.addEventListener('click', function (event) {
                if (!menu.contains(event.target)) close();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') close();
            });
        })();

        // Skala frame HP di desktop mengikuti tinggi layar, seperti preview Figma.
        (function () {
            var frame = document.querySelector('.app-frame');
            if (!frame) return;

            function fitFrame() {
                if (window.innerWidth < 560) {
                    frame.style.removeProperty('--app-zoom');
                    return;
                }
                var zoom = Math.min(1, (window.innerHeight - 40) / 880);
                frame.style.setProperty('--app-zoom', zoom.toFixed(3));
            }

            fitFrame();
            window.addEventListener('resize', fitFrame);
        })();
    </script>
</body>
</html>