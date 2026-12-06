<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Brownies Kelana</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/kelana/logo-kelana.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/kelana/logo-kelana.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#fcf3e3] px-4 py-12 text-[#2f2118] antialiased">
    <div class="w-full max-w-md rounded-2xl border border-[#efe2ce] bg-white p-8 shadow-sm sm:p-10">
        <div class="mb-5 flex items-center gap-3">
            <img src="{{ asset('images/kelana/logo-kelana.png') }}" alt="Logo Brownies Kelana"
                class="h-10 w-10 rounded-full border border-[#d9c8b4] bg-white object-cover">
            <div>
                <span class="block font-serif text-lg font-bold text-[#593822]">Brownies Kelana</span>
                <span class="block text-[11px] text-[#796b62]">Verifikasi Akun Admin</span>
            </div>
        </div>

        <div class="rounded-xl border px-4 py-3 text-xs font-semibold {{ $ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800' }}">
            {{ $ok ? 'Verifikasi Berhasil' : 'Verifikasi Gagal' }}
        </div>

        <h1 class="mt-4 font-serif text-2xl font-bold text-[#28211c]">{{ $title }}</h1>
        <p class="mt-2 text-xs leading-relaxed text-[#5e4d3e]">{{ $message }}</p>

        <div class="mt-6 flex flex-col gap-2">
            @if(! empty($isLoggedInAdmin))
                <a href="{{ route('admin.settings.index', ['tab' => 'profil']) }}" class="btn-kelana-primary w-full text-center text-xs">
                    Kembali ke Pengaturan Admin
                </a>
            @else
                <a href="{{ route('admin.login') }}" class="btn-kelana-primary w-full text-center text-xs">
                    Buka Halaman Login Admin
                </a>
            @endif
            <a href="{{ route('home') }}" class="btn-kelana-outline w-full text-center text-xs">
                Kembali ke Storefront
            </a>
        </div>
    </div>
</body>
</html>
