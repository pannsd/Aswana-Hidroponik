<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#cde6d6">
    <title>Aswana Hidroponik</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="splash-body">
    <main class="splash-card">

        <div class="splash-aura" aria-hidden="true">
            <span class="splash-glow splash-glow--top"></span>
            <span class="splash-glow splash-glow--bottom"></span>
            <img class="splash-wave" src="{{ asset('images/welcome-wave.svg') }}" alt="">
        </div>

        <section class="splash-main">
            <div class="splash-logo">
                <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik">
            </div>

            <h1 class="splash-title">Aswana Hidroponik</h1>

            <p class="splash-tagline">
                Sistem manajemen &amp; monitoring presisi<br>
                perkebunan hidroponik cerdas
            </p>

            <ul class="splash-badges">
                <li><x-icon name="sprout" /> Tanam</li>
                <li class="splash-badges__dot" aria-hidden="true">&bull;</li>
                <li><x-icon name="box" /> Inventaris</li>
                <li class="splash-badges__dot" aria-hidden="true">&bull;</li>
                <li><x-icon name="receipt" /> Pesanan</li>
            </ul>
        </section>

        <footer class="splash-foot">
            <a href="{{ route('login') }}" class="splash-cta">
                <span>Selamat Datang</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 12h16" />
                    <path d="m14 6 6 6-6 6" />
                </svg>
            </a>

            <p class="splash-hint">Sentuh tombol untuk masuk ke Beranda</p>

            <div class="splash-meta">
                <span>Aswana Hidroponik</span>
                <span class="splash-greenhouse">
                    <i aria-hidden="true"></i>
                    Greenhouse
                </span>
            </div>

            <span class="splash-handle" aria-hidden="true"></span>
        </footer>

    </main>

    <script>
        // Skala kartu splash di desktop mengikuti tinggi layar, seperti preview Figma.
        (function () {
            var card = document.querySelector('.splash-card');
            if (!card) return;

            function fitCard() {
                if (window.innerWidth < 560) {
                    card.style.removeProperty('--splash-zoom');
                    return;
                }
                var zoom = Math.min(1, (window.innerHeight - 48) / 924);
                card.style.setProperty('--splash-zoom', zoom.toFixed(3));
            }

            fitCard();
            window.addEventListener('resize', fitCard);
        })();
    </script>
</body>
</html>
