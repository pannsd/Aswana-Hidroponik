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
                    @if (auth()->user()?->role === 'owner')
                        <a href="{{ route('users.index') }}" class="icon-btn"
                            aria-label="Manajemen pengguna" title="Manajemen pengguna">
                            <x-icon name="users" />
                        </a>
                    @elseif (auth()->check())
                        <span class="icon-btn" aria-label="Akun {{ auth()->user()->name }}"
                            title="{{ auth()->user()->name }}">
                            <x-icon name="user" />
                        </span>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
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
                <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="app-logo">
                <div>
                    <div class="app-title">Aswana Hidroponik</div>
                    <div class="app-subtitle">@yield('page', 'Beranda')</div>
                </div>
                <div class="header-actions">
                    @if (auth()->user()?->role === 'owner')
                        <a href="{{ route('users.index') }}" class="icon-btn"
                            aria-label="Manajemen pengguna" title="Manajemen pengguna">
                            <x-icon name="users" />
                        </a>
                    @elseif (auth()->check())
                        <span class="icon-btn" aria-label="Akun {{ auth()->user()->name }}"
                            title="{{ auth()->user()->name }}">
                            <x-icon name="user" />
                        </span>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                            <x-icon name="logout" />
                        </button>
                    </form>
                </div>
            </header>

            <main class="app-content">
        @endif

            @if (session('success'))
                <div class="alert ok">
                    <x-icon name="check" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="alert err">
                    <x-icon name="alert" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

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
                    Meja
                </a>
<<<<<<< HEAD
                <a href="{{ route('pesanan') }}"
                    class="nav-item {{ request()->routeIs('pesanan*') ? 'active' : '' }}">
                    <span class="nav-ico"><x-icon name="receipt" /></span>
                    Pesanan
                </a>
=======
                @if (auth()->user()?->role === 'owner')
                    <a href="{{ route('pesanan') }}"
                        class="nav-item {{ request()->routeIs('pesanan') ? 'active' : '' }}">
                        <span class="nav-ico"><x-icon name="receipt" /></span>
                        Pesanan
                    </a>
                @endif
>>>>>>> 7b6ce0fc6da1c875dad40936c5c10c166009fed2
                <a href="{{ route('inventaris') }}"
                    class="nav-item {{ request()->routeIs('inventaris', 'inventory.*') ? 'active' : '' }}">
                    <span class="nav-ico"><x-icon name="box" /></span>
                    Inventaris
                </a>
            </nav>
        @endif
    </div>

    @stack('scripts')
</body>
</html>
