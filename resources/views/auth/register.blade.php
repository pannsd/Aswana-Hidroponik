<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Akun Baru - Aswana Hidroponik</title>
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
    @include('auth._pw-toggle-styles')
</head>
<body class="font-sans bg-[#E3EFE6] min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-[390px] bg-white rounded-[32px] shadow-xl px-7 py-8">
        <div class="w-8 h-1 bg-slate-200 rounded-full mx-auto mb-5"></div>

        
        <div class="text-center mb-6">
            <img src="{{ asset('images/Logo.png') }}" alt="Logo Aswana Hidroponik" class="w-12 h-12 mx-auto mb-3 object-contain">
            <h1 class="font-headline font-bold text-[22px] text-[#0B2218]">Buat Akun Baru</h1>
            <p class="font-sans font-normal text-[13px] text-slate-500 mt-1">
                Daftarkan akun untuk mulai mengelola kebun Aswana Hidroponik.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 font-sans font-normal text-[13px] text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ url('/register') }}" method="POST" class="space-y-4"
            onsubmit="return confirm('Daftarkan akun baru dengan data ini?')">
            @csrf

            <div>
                
                <label class="block font-sans font-semibold text-[13px] text-slate-700 mb-1.5">Nama</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Masukkan nama Anda..." required
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 font-sans font-normal text-[13px] focus:outline-none focus:border-[#063320]">
            </div>

            <div>
                <label class="block font-sans font-semibold text-[13px] text-slate-700 mb-1.5">Kategori</label>
                <select name="role" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 font-sans font-normal text-[13px] bg-white focus:outline-none focus:border-[#063320]">
                    <option value="">Pilih Kategori</option>
                    <option value="owner" {{ old('role') == 'owner' ? 'selected' : '' }}>Owner</option>
                    <option value="pekerja" {{ old('role') == 'pekerja' ? 'selected' : '' }}>Pekerja</option>
                </select>
            </div>

            <div>
                <label class="block font-sans font-semibold text-[13px] text-slate-700 mb-1.5">Kata Sandi</label>
                <div class="pw-wrap">
                    <input type="password" id="register_password" name="password" placeholder="Masukkan kata sandi..." required
                            class="w-full px-4 py-3 rounded-xl border border-slate-300 font-sans font-normal text-[13px] focus:outline-none focus:border-[#063320]">
                    <x-pw-toggle target="register_password" />
                </div>
            </div>

            <div>
                <label class="block font-sans font-semibold text-[13px] text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
                <div class="pw-wrap">
                    <input type="password" id="register_password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi..." required
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 font-sans font-normal text-[13px] focus:outline-none focus:border-[#063320]">
                    <x-pw-toggle target="register_password_confirmation" />
                </div>
            </div>

        
            <button type="submit"
                    class="w-full bg-[#063320] hover:bg-[#0B472E] text-white font-sans font-semibold text-[14px] py-3.5 rounded-xl shadow-md transition mt-2">
                Daftar Akun
            </button>
        </form>

        <div class="w-8 h-1 bg-slate-200 rounded-full mx-auto mt-6 mb-3"></div>
        <p class="text-center font-sans font-normal text-[13px] text-slate-600">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-[#0B2218] underline">Masuk</a>
        </p>
    </div>

    @include('auth._pw-toggle-script')
    @include('layouts._confirm')
</body>
</html>