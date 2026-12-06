<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Aktivasi Akun Admin Baru — Brownies Kelana</title>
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
                <span class="block text-[11px] text-[#796b62]">Aktivasi Admin Baru (Verifikasi Tahap 2)</span>
            </div>
        </div>

        <h1 class="font-serif text-2xl font-bold text-[#593822]">Buat Password Akun Admin</h1>
        <p class="mt-1.5 text-xs leading-relaxed text-[#6f5a4a]">
            Email Anda telah terkonfirmasi. Buat password minimal 8 karakter untuk mengaktifkan akses Panel Admin Brownies Kelana.
        </p>

        <div class="mt-4 rounded-xl border border-[#e8dfd3] bg-[#fdfbf6] p-3 text-xs text-[#52311a]">
            <div><span class="text-[#796b62]">Nama Admin:</span> <strong>{{ $invitation->name }}</strong></div>
            <div class="mt-1"><span class="text-[#796b62]">Email Login:</span> <strong>{{ $invitation->email }}</strong></div>
        </div>

        <form method="POST" action="{{ $postActionUrl }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="password" class="kelana-label">Password Baru (min. 8 karakter) *</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required minlength="8" autofocus
                        placeholder="Minimal 8 karakter" class="kelana-input pr-10">
                    <button type="button" data-toggle-password="password" aria-label="Tampilkan password"
                        class="absolute inset-y-0 right-3 flex items-center text-[#8f7968] transition hover:text-[#593822]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="kelana-label">Konfirmasi Password *</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                    placeholder="Ulangi password baru" class="kelana-input">
            </div>

            <button type="submit" class="btn-kelana-primary w-full rounded-lg py-2.5 text-sm">
                Aktifkan Akun Admin Saya
            </button>
        </form>
    </div>
</body>
</html>
