<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aswana Hidroponik</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Poppins:wght@700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        headline: ['Poppins', 'sans-serif'],
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="font-sans bg-[#D5E6D9] min-h-screen flex items-center justify-center p-0 sm:p-4">

    <div class="relative w-full max-w-[400px] min-h-screen sm:min-h-[800px] bg-gradient-to-b from-[#D8E9DC] via-[#E5F1E8] to-[#DFECE2] sm:rounded-[36px] shadow-2xl overflow-hidden flex flex-col justify-between px-7 pt-16 pb-7">

    
        <svg class="absolute inset-0 w-full h-full pointer-events-none opacity-45" viewBox="0 0 400 800" fill="none">
            <path d="M-40 310 Q 120 270, 230 330 T 450 310" stroke="#B7D1BE" stroke-width="1.5" stroke-dasharray="6 6"/>
            <path d="M-50 480 Q 130 400, 260 470 T 460 450" stroke="#B7D1BE" stroke-width="1.5" stroke-dasharray="6 6"/>
            <path d="M-30 560 Q 140 460, 280 540 T 450 520" stroke="#C5DCCB" stroke-width="1.5"/>
        </svg>

        
        <div class="relative z-10 flex-1 flex flex-col items-center justify-center text-center mt-4">
            <div class="w-28 h-28 rounded-[26px] bg-white/75 backdrop-blur-sm border border-white shadow-[0_14px_34px_rgba(11,58,39,0.10)] flex items-center justify-center mb-7">
                <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="w-16 h-16 object-contain">
            </div>

            
            <h1 class="font-headline font-bold text-[26px] text-[#0B2218] tracking-tight leading-tight">
                Aswana Hidroponik
            </h1>

            
            <p class="font-sans font-normal text-[13px] text-[#4E6356] leading-relaxed max-w-[275px] mt-2.5">
                Sistem manajemen &amp; monitoring presisi perkebunan hidroponik cerdas
            </p>

            
            <div class="mt-6 inline-flex items-center gap-2.5 bg-white/90 px-4 py-2 rounded-full shadow-sm border border-white/80 font-sans font-semibold text-[12px] text-[#143D29]">
                <span class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-[#1E7E48]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-3-7-7-7-11a7 7 0 0 1 14 0c0 4-2.5 8-7 11z"/>
                    </svg>
                    Tanam
                </span>
                <span class="text-slate-300">&bull;</span>
                <span class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-[#1E7E48]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    Inventaris
                </span>
                <span class="text-slate-300">&bull;</span>
                <span class="inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-[#1E7E48]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/>
                    </svg>
                    Pesanan
                </span>
            </div>
        </div>

        
        <div class="relative z-10 w-full">
            <a href="{{ route('login') }}"
            class="w-full bg-[#063320] hover:bg-[#0B472E] active:scale-[0.99] text-white font-sans font-semibold text-[15px] py-4 rounded-2xl shadow-[0_10px_24px_rgba(6,51,32,0.22)] flex items-center justify-center gap-2 transition">
                <span>Selamat Datang</span>
                <span class="text-lg leading-none">&rarr;</span>
            </a>

            <p class="text-center font-sans font-normal text-[13px] text-[#5B6F63] mt-3">
                Sentuh tombol untuk masuk ke Beranda
            </p>

            
            <div class="border-t border-[#C4D7C9] mt-5 pt-3.5 flex items-center justify-between font-sans font-semibold text-[12px] text-[#5B6F63]">
                <span>Aswana Hidroponik</span>
                <span class="inline-flex items-center gap-1.5 text-[#2E5A42]">
                    <span class="w-2 h-2 rounded-full bg-[#22A055]"></span>
                    Greenhouse
                </span>
            </div>

            <div class="w-28 h-1 bg-[#B3C7B9] rounded-full mx-auto mt-4"></div>
        </div>
    </div>

</body>
</html>