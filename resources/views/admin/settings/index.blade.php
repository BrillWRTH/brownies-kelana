@extends('layouts.admin')

@section('title', 'Pengaturan Toko & Operasional — Panel Admin')
@section('kicker', 'PENGATURAN TOKO, ONGKIR & KEAMANAN')

@section('content')
    @php
        $dayDefinitions = [
            'monday' => 'Senin',
            'tuesday' => 'Selasa',
            'wednesday' => 'Rabu',
            'thursday' => 'Kamis',
            'friday' => 'Jumat',
            'saturday' => 'Sabtu',
            'sunday' => 'Minggu',
        ];
        $hours = $storeSetting->operating_hours ?? [];
        $slotsText = implode("\n", $storeSetting->delivery_slots ?? ['09.00-11.00 WIB', '13.00-15.00 WIB']);
    @endphp

    <div class="card-breadcrumb-scope mx-auto max-w-6xl space-y-5">
        @include('partials.breadcrumb', ['items' => ['Panel Admin' => route('admin.dashboard'), 'Pengaturan Toko' => null]])

        <div class="rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5">
            <h1 class="font-serif text-xl font-bold text-[#28211c] sm:text-2xl">Pengaturan Operasional Brownies Kelana</h1>
            <p class="mt-1 text-xs text-[#796b62]">
                Pilih bagian di bawah melalui breadcrumb tab untuk mengelola identitas toko, jadwal H-1, pembayaran QRIS, atau tarif ongkir &amp; pickup secara ringkas.
            </p>
        </div>

        {{-- Navigasi Breadcrumb Pengaturan agar tidak menumpuk panjang ke bawah --}}
        <nav data-card-breadcrumbs data-default-tab="profil" data-sync-url-param="tab" aria-label="Kategori Pengaturan"
            class="flex flex-wrap items-center justify-start gap-1.5 rounded-2xl border border-[#d9c8b4] bg-white/95 p-2 shadow-xs sm:justify-between sm:gap-2">
            <button type="button" data-card-tab="profil"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">1</span>
                <span>Profil &amp; Keamanan</span>
            </button>

            <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>

            <button type="button" data-card-tab="jadwal"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">2</span>
                <span>Jadwal &amp; Hari Libur</span>
            </button>

            <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>

            <button type="button" data-card-tab="pembayaran"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">3</span>
                <span>Pembayaran QRIS</span>
            </button>

            <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>

            <button type="button" data-card-tab="ongkir"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">4</span>
                <span>Ongkir &amp; Pickup</span>
            </button>
        </nav>

        {{-- PANEL 1: Profil Toko & Keamanan Admin --}}
        <div data-card-panel="profil">
            <div class="grid gap-5 lg:grid-cols-12">
            <form method="POST" action="{{ route('admin.settings.store.update') }}"
                class="space-y-4 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5 lg:col-span-7">
                @csrf
                @method('PUT')
                <h2 class="text-sm font-semibold text-[#52311a]">Identitas Toko &amp; Alamat Dapur Pusat</h2>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="store_name" class="kelana-label">Nama Toko *</label>
                        <input id="store_name" name="store_name" type="text" value="{{ old('store_name', $storeSetting->store_name) }}" required class="kelana-input text-xs">
                    </div>
                    <div>
                        <label for="tagline" class="kelana-label">Tagline Brand</label>
                        <input id="tagline" name="tagline" type="text" value="{{ old('tagline', $storeSetting->tagline) }}" class="kelana-input text-xs">
                    </div>
                    <div>
                        <label for="whatsapp_number" class="kelana-label">Nomor WhatsApp Admin *</label>
                        <input id="whatsapp_number" name="whatsapp_number" type="text" value="{{ old('whatsapp_number', $storeSetting->whatsapp_number) }}" required class="kelana-input text-xs">
                    </div>
                    <div>
                        <label for="email" class="kelana-label">Email Resmi Toko *</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $storeSetting->email) }}" required class="kelana-input text-xs">
                    </div>
                </div>

                <div>
                    <label for="instagram_url" class="kelana-label">Tautan Instagram</label>
                    <input id="instagram_url" name="instagram_url" type="text" value="{{ old('instagram_url', $storeSetting->instagram_url) }}" class="kelana-input text-xs">
                </div>

                <div>
                    <label for="store_address" class="kelana-label">Alamat Lengkap Dapur Utama *</label>
                    <textarea id="store_address" name="store_address" rows="2" required class="kelana-input text-xs">{{ old('store_address', $storeSetting->store_address) }}</textarea>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="store_latitude" class="kelana-label">Latitude Dapur (Basis Jarak)</label>
                        <input id="store_latitude" name="store_latitude" type="text" value="{{ old('store_latitude', $storeSetting->store_latitude) }}" class="kelana-input text-xs">
                    </div>
                    <div>
                        <label for="store_longitude" class="kelana-label">Longitude Dapur (Basis Jarak)</label>
                        <input id="store_longitude" name="store_longitude" type="text" value="{{ old('store_longitude', $storeSetting->store_longitude) }}" class="kelana-input text-xs">
                    </div>
                </div>

                <div>
                    <label for="google_maps_url" class="kelana-label">Tautan Google Maps Dapur</label>
                    <input id="google_maps_url" name="google_maps_url" type="text" value="{{ old('google_maps_url', $storeSetting->google_maps_url) }}" class="kelana-input text-xs">
                </div>

                <div>
                    <label for="about_story" class="kelana-label">Cerita Singkat UMKM (Tentang Kami)</label>
                    <textarea id="about_story" name="about_story" rows="2" class="kelana-input text-xs">{{ old('about_story', $storeSetting->about_story) }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <button type="submit" class="btn-kelana-primary text-xs">Simpan Identitas Toko</button>
                    <button type="button" onclick="switchCardBreadcrumb('jadwal')" class="text-xs font-bold text-[#593822] hover:underline">
                        Lanjut ke Jadwal &amp; Libur &rarr;
                    </button>
                </div>
            </form>

            <div class="space-y-5 lg:col-span-5">
                {{-- Ubah Nama Akun Admin --}}
                <form method="POST" action="{{ route('admin.settings.account.profile.update') }}"
                    class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5">
                    @csrf
                    @method('PUT')
                    <h2 class="text-sm font-semibold text-[#52311a]">Profil Akun Admin</h2>
                    <div>
                        <label for="admin_name" class="kelana-label">Nama Admin *</label>
                        <input id="admin_name" name="name" type="text" value="{{ old('name', $adminUser->name) }}" required maxlength="120" class="kelana-input text-xs">
                        @error('name')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-kelana-outline w-full text-xs">Simpan Nama Admin</button>
                </form>

                {{-- Ubah Email Admin dengan Verifikasi Email --}}
                <div class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5">
                    <h2 class="text-sm font-semibold text-[#52311a]">Ubah Alamat Email Admin</h2>
                    <p class="text-xs text-[#796b62]">
                        Email aktif: <strong>{{ $adminUser->email }}</strong>
                    </p>

                    @if($pendingEmailChange)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                            <p class="font-semibold">Menunggu verifikasi email baru:</p>
                            <p class="mt-0.5 break-all">{{ $pendingEmailChange->new_email }}</p>
                            <p class="mt-1 text-[11px] text-amber-800">
                                Cek inbox email baru tersebut dan klik tautan verifikasi sebelum {{ $pendingEmailChange->expires_at->format('H:i') }} WIB.
                            </p>
                            <form method="POST" action="{{ route('admin.settings.account.email.cancel') }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] font-bold text-red-700 hover:underline">
                                    Batalkan Permintaan Ubah Email
                                </button>
                            </form>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.settings.account.email.request') }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="new_email" class="kelana-label">Alamat Email Baru *</label>
                            <input id="new_email" name="new_email" type="email" value="{{ old('new_email') }}" required
                                placeholder="adminbaru@gmail.com" class="kelana-input text-xs">
                            @error('new_email')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email_current_password" class="kelana-label">Konfirmasi Password Saat Ini *</label>
                            <input id="email_current_password" name="email_current_password" type="password" required class="kelana-input text-xs">
                            @error('email_current_password')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="btn-kelana-outline w-full text-xs">Kirim Verifikasi ke Email Baru</button>
                    </form>
                </div>

                {{-- Ganti Password Admin --}}
                <form method="POST" action="{{ route('admin.settings.security.update') }}"
                    class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5">
                    @csrf
                    @method('PUT')
                    <h2 class="text-sm font-semibold text-[#52311a]">Keamanan &amp; Ganti Password Admin</h2>
                    <p class="text-xs text-[#796b62]">Ubah password akun <strong>{{ $adminUser->email }}</strong> secara berkala.</p>

                    <div>
                        <label for="current_password" class="kelana-label">Password Lama *</label>
                        <input id="current_password" name="current_password" type="password" required class="kelana-input text-xs">
                        @error('current_password')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="password" class="kelana-label">Password Baru (min 8) *</label>
                            <input id="password" name="password" type="password" required class="kelana-input text-xs">
                            @error('password')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="kelana-label">Konfirmasi Password *</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required class="kelana-input text-xs">
                        </div>
                    </div>

                    <button type="submit" class="btn-kelana-outline w-full text-xs">Perbarui Password Admin</button>
                </form>
            </div>
            </div>

            {{-- Tambah Akun Admin Baru (2 Tahap Verifikasi) & Daftar Akun Admin --}}
            <div class="mt-5 grid gap-5 lg:grid-cols-12">
                <form method="POST" action="{{ route('admin.settings.account.invitations.store') }}"
                    class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5 lg:col-span-6">
                    @csrf
                    <h2 class="text-sm font-semibold text-[#52311a]">Tambah Akun Admin Baru (Verifikasi 2 Tahap)</h2>
                    <p class="text-xs leading-relaxed text-[#796b62]">
                        1) Verifikasi tahap pertama dikirim ke email Anda (<strong>{{ $adminUser->email }}</strong>) untuk persetujuan.
                        2) Setelah Anda menyetujui, verifikasi tahap kedua dikirim ke email admin baru untuk membuat password.
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="invite_name" class="kelana-label">Nama Admin Baru *</label>
                            <input id="invite_name" name="invite_name" type="text" value="{{ old('invite_name') }}" required maxlength="120"
                                placeholder="Contoh: Admin Dapur 2" class="kelana-input text-xs">
                            @error('invite_name')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="invite_email" class="kelana-label">Email Admin Baru *</label>
                            <input id="invite_email" name="invite_email" type="email" value="{{ old('invite_email') }}" required
                                placeholder="rekanadmin@gmail.com" class="kelana-input text-xs">
                            @error('invite_email')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="invite_current_password" class="kelana-label">Konfirmasi Password Anda Saat Ini *</label>
                        <input id="invite_current_password" name="invite_current_password" type="password" required class="kelana-input text-xs">
                        @error('invite_current_password')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn-kelana-primary text-xs">Kirim Verifikasi Tahap 1 ke Email Saya</button>
                </form>

                <div class="space-y-4 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5 lg:col-span-6">
                    <div>
                        <h2 class="text-sm font-semibold text-[#52311a]">Daftar Akun Admin Terdaftar</h2>
                        <div class="mt-2.5 divide-y divide-[#efe7dc]">
                            @foreach($adminUsers as $listedAdmin)
                                <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-xs">
                                    <div>
                                        <p class="font-semibold text-[#28211c]">
                                            {{ $listedAdmin->name }}
                                            @if($listedAdmin->id === $adminUser->id)
                                                <span class="ml-1 rounded-full bg-[#f3e8d7] px-2 py-0.5 text-[10px] font-bold text-[#52311a]">Anda</span>
                                            @endif
                                        </p>
                                        <p class="text-[11px] text-[#796b62]">{{ $listedAdmin->email }}</p>
                                    </div>
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $listedAdmin->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $listedAdmin->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($adminInvitations->isNotEmpty())
                        <div class="border-t border-[#efe7dc] pt-3">
                            <h3 class="text-xs font-bold text-[#52311a]">Undangan Admin Menunggu Verifikasi</h3>
                            <div class="mt-2 space-y-2">
                                @foreach($adminInvitations as $invitation)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#efe7dc] bg-[#fdfbf6] px-3 py-2 text-xs">
                                        <div>
                                            <p class="font-semibold text-[#28211c]">{{ $invitation->name }}</p>
                                            <p class="text-[11px] text-[#796b62]">{{ $invitation->email }}</p>
                                            <p class="mt-0.5 text-[11px] font-medium text-amber-800">{{ $invitation->statusLabel() }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('admin.settings.account.invitations.cancel', $invitation) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-50">
                                                Batalkan
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- PANEL 2: Jadwal Operasional, Kuota H-1 & Hari Libur --}}
        <div data-card-panel="jadwal" class="hidden">
            <div class="grid gap-5 lg:grid-cols-12">
            <form method="POST" action="{{ route('admin.settings.schedule.update') }}"
                class="space-y-4 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5 lg:col-span-7">
                @csrf
                @method('PUT')
                <h2 class="text-sm font-semibold text-[#52311a]">Jam Operasional, Aturan Pre-Order H-1 &amp; Kuota Harian</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="preorder_min_days" class="kelana-label">Minimal Hari Pre-Order (H-*) *</label>
                        <input id="preorder_min_days" name="preorder_min_days" type="number" min="0" max="14"
                            value="{{ old('preorder_min_days', $storeSetting->preorder_min_days) }}" required class="kelana-input text-xs">
                    </div>
                    <div>
                        <label for="daily_quota" class="kelana-label">Kuota Pesanan Maksimal per Hari *</label>
                        <input id="daily_quota" name="daily_quota" type="number" min="1" max="500"
                            value="{{ old('daily_quota', $storeSetting->daily_quota) }}" required class="kelana-input text-xs">
                    </div>
                </div>

                <div>
                    <label for="delivery_slots_text" class="kelana-label">Daftar Slot Jam Kirim / Pickup (satu per baris) *</label>
                    <textarea id="delivery_slots_text" name="delivery_slots_text" rows="2" required class="kelana-input text-xs">{{ old('delivery_slots_text', $slotsText) }}</textarea>
                </div>

                <div class="space-y-2 border-t border-[#efe7dc] pt-3">
                    <p class="text-xs font-bold text-[#52311a]">Jam Operasional Mingguan</p>
                    @foreach($dayDefinitions as $dayKey => $dayLabel)
                        @php
                            $cfg = $hours[$dayKey] ?? ['is_open' => true, 'open' => '09:00', 'close' => '16:00'];
                        @endphp
                        <div class="grid items-center gap-2 rounded-xl bg-[#fdfbf6] px-3 py-2 text-xs sm:grid-cols-12">
                            <label class="flex items-center gap-2 font-bold sm:col-span-4">
                                <input type="checkbox" name="days[{{ $dayKey }}][is_open]" value="1" @checked($cfg['is_open'] ?? false)
                                    class="rounded border-[#b18950] text-[#52311a]">
                                <span>{{ $dayLabel }}</span>
                            </label>
                            <div class="flex items-center gap-2 sm:col-span-8">
                                <input type="text" name="days[{{ $dayKey }}][open]" value="{{ $cfg['open'] ?? '09:00' }}"
                                    placeholder="09:00" class="kelana-input py-1 text-xs">
                                <span>s/d</span>
                                <input type="text" name="days[{{ $dayKey }}][close]" value="{{ $cfg['close'] ?? '16:00' }}"
                                    placeholder="16:00" class="kelana-input py-1 text-xs">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <button type="submit" class="btn-kelana-primary text-xs">Simpan Jadwal &amp; Kuota</button>
                    <button type="button" onclick="switchCardBreadcrumb('pembayaran')" class="text-xs font-bold text-[#593822] hover:underline">
                        Lanjut ke Pembayaran QRIS &rarr;
                    </button>
                </div>
            </form>

            {{-- Hari Libur Khusus --}}
            <div class="space-y-4 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5 lg:col-span-5">
                <h2 class="text-sm font-semibold text-[#52311a]">Kalender Hari Libur Khusus</h2>
                <p class="text-xs text-[#796b62]">Tanggal libur akan otomatis dikunci dari kalender checkout pelanggan.</p>

                <form method="POST" action="{{ route('admin.settings.holidays.store') }}" class="space-y-3 rounded-xl bg-[#fdfbf6] p-3.5">
                    @csrf
                    <div>
                        <label for="holiday_date" class="kelana-label">Tanggal Libur *</label>
                        <input id="holiday_date" name="holiday_date" type="date" required class="kelana-input py-1.5 text-xs">
                    </div>
                    <div>
                        <label for="holiday_name" class="kelana-label">Keterangan Hari Libur *</label>
                        <input id="holiday_name" name="name" type="text" required placeholder="Contoh: Libur Lebaran / Dapur Renovasi" class="kelana-input py-1.5 text-xs">
                    </div>
                    <button type="submit" class="btn-kelana-primary w-full text-xs">+ Tambah Hari Libur</button>
                </form>

                <div class="space-y-2">
                    @forelse($holidays as $holiday)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[#efe7dc] px-3 py-2 text-xs">
                            <div>
                                <p class="font-bold text-[#28211c]">{{ $holiday->holiday_date->locale('id')->isoFormat('D MMM YYYY') }}</p>
                                <p class="text-[11px] text-[#796b62]">{{ $holiday->name }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.settings.holidays.destroy', $holiday) }}"
                                data-swal-confirm="Hapus jadwal libur {{ $holiday->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] font-bold text-red-700 hover:underline">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-[#796b62]">Belum ada tanggal libur khusus terdaftar.</p>
                    @endforelse
                </div>
            </div>
            </div>
        </div>

        {{-- PANEL 3: Pengaturan Pembayaran QRIS --}}
        <div data-card-panel="pembayaran" class="hidden">
            <div class="grid gap-5 lg:grid-cols-12">
            <form method="POST" action="{{ route('admin.settings.payment.update') }}"
                class="space-y-4 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:p-5 lg:col-span-7">
                @csrf
                @method('PUT')
                <h2 class="text-sm font-semibold text-[#52311a]">Batas Waktu Pembayaran QRIS</h2>
                <p class="text-xs leading-relaxed text-[#796b62]">
                    Pembayaran menggunakan QRIS resmi Brownies Kelana (NMID: ID1025429266147) dengan lampiran bukti bayar dan verifikasi manual oleh Admin.
                </p>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="payment_timeout_minutes" class="kelana-label">Batas Bayar (Menit) *</label>
                        <input id="payment_timeout_minutes" name="payment_timeout_minutes" type="number" min="5" max="1440"
                            value="{{ old('payment_timeout_minutes', $storeSetting->payment_timeout_minutes) }}" required class="kelana-input text-xs">
                    </div>
                    <div>
                        <label for="auto_cancel_status" class="kelana-label">Status Otomatis Setelah Timeout *</label>
                        <select id="auto_cancel_status" name="auto_cancel_status" required class="kelana-input text-xs">
                            <option value="kedaluwarsa" @selected($storeSetting->auto_cancel_status === 'kedaluwarsa')>Kedaluwarsa</option>
                            <option value="dibatalkan" @selected($storeSetting->auto_cancel_status === 'dibatalkan')>Dibatalkan</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <button type="submit" class="btn-kelana-primary text-xs">Simpan Pengaturan Pembayaran</button>
                    <button type="button" onclick="switchCardBreadcrumb('ongkir')" class="text-xs font-bold text-[#593822] hover:underline">
                        Lanjut ke Ongkir &amp; Pickup &rarr;
                    </button>
                </div>
            </form>

            <div class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-[#fdfbf6] p-4 text-xs text-[#5e4d3e] sm:p-5 lg:col-span-5">
                <h3 class="text-sm font-semibold text-[#52311a]">Alur Verifikasi Pembayaran</h3>
                <ul class="space-y-2 leading-relaxed">
                    <li>&bull; Pesanan baru otomatis menunggu konfirmasi selama <strong>{{ $storeSetting->payment_timeout_minutes }} menit</strong>.</li>
                    <li>&bull; Pesanan yang sudah mengunggah bukti bayar berstatus <em>Menunggu Verifikasi</em> dan tidak akan kedaluwarsa otomatis sebelum Admin menindaklanjuti.</li>
                    <li>&bull; Verifikasi maupun penolakan bukti bayar menggunakan konfirmasi pop-up SweetAlert di Detail Pesanan Admin.</li>
                </ul>
            </div>
            </div>
        </div>

        {{-- PANEL 4: Metode Ongkir, Zona Wilayah, Kalibrasi GoSend & Lokasi Pickup --}}
        <div data-card-panel="ongkir" class="hidden space-y-4 sm:space-y-5">
            <div class="grid gap-4 lg:grid-cols-12 lg:gap-5">
                <form method="POST" action="{{ route('admin.settings.shipping.update') }}"
                    class="space-y-3.5 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:space-y-4 sm:p-5 lg:col-span-7">
                    @csrf
                    @method('PUT')
                    <h2 class="text-sm font-semibold text-[#52311a]">Pengaturan Metode Ongkos Kirim</h2>

                    <div class="grid grid-cols-1 gap-2 text-xs font-bold sm:grid-cols-3 sm:gap-2.5">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-[#d6c5b3] bg-[#fdfbf6] px-3 py-2.5 sm:p-3">
                            <input type="radio" name="shipping_method" value="flat" @checked($storeSetting->shipping_method === 'flat') class="shipping-mode-radio text-[#52311a]">
                            <span>Tarif Flat</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-[#d6c5b3] bg-[#fdfbf6] px-3 py-2.5 sm:p-3">
                            <input type="radio" name="shipping_method" value="zone" @checked($storeSetting->shipping_method === 'zone') class="shipping-mode-radio text-[#52311a]">
                            <span>Per Zona Wilayah</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-[#d6c5b3] bg-[#fdfbf6] px-3 py-2.5 sm:p-3">
                            <input type="radio" name="shipping_method" value="distance" @checked($storeSetting->shipping_method === 'distance') class="shipping-mode-radio text-[#52311a]">
                            <span>Hitung Jarak (Km)</span>
                        </label>
                    </div>

                    <div class="rounded-xl border border-[#efe7dc] bg-[#fdfbf6] p-3.5 sm:p-4">
                        <label for="flat_shipping_fee" class="kelana-label">Tarif Flat Nasional/Lokal (Rp) *</label>
                        <input id="flat_shipping_fee" name="flat_shipping_fee" type="number" min="0"
                            value="{{ old('flat_shipping_fee', $storeSetting->flat_shipping_fee) }}" required class="kelana-input text-xs">
                    </div>

                    <div class="space-y-3 rounded-xl border border-[#efe7dc] bg-[#fdfbf6] p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#52311a]">Rumus Tarif Jarak (ORS + Estimator)</p>
                            <button type="button" data-collapse-toggle="settings-distance-formula-body"
                                aria-expanded="{{ $storeSetting->shipping_method === 'distance' ? 'true' : 'false' }}"
                                class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[#d6c5b3] bg-white px-2.5 py-1 text-[11px] font-bold text-[#52311a] lg:hidden">
                                <span>Atur Rumus</span>
                                <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200 {{ $storeSetting->shipping_method === 'distance' ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>
                        <div id="settings-distance-formula-body"
                            class="{{ $storeSetting->shipping_method === 'distance' ? 'grid' : 'hidden' }} grid-cols-2 gap-2.5 lg:grid sm:gap-3">
                            <div>
                                <label for="distance_base_km" class="kelana-label">Jarak Dasar (Km) *</label>
                                <input id="distance_base_km" name="distance_base_km" type="number" step="0.5" min="0.5"
                                    value="{{ old('distance_base_km', $storeSetting->distance_base_km) }}" required class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="distance_base_fee" class="kelana-label">Ongkir Dasar (Rp) *</label>
                                <input id="distance_base_fee" name="distance_base_fee" type="number" min="0"
                                    value="{{ old('distance_base_fee', $storeSetting->distance_base_fee) }}" required class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="distance_per_km_fee" class="kelana-label">Tambahan / Km (Rp) *</label>
                                <input id="distance_per_km_fee" name="distance_per_km_fee" type="number" min="0"
                                    value="{{ old('distance_per_km_fee', $storeSetting->distance_per_km_fee) }}" required class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="distance_max_km" class="kelana-label">Jangkauan Maks (Km) *</label>
                                <input id="distance_max_km" name="distance_max_km" type="number" step="0.5" min="1"
                                    value="{{ old('distance_max_km', $storeSetting->distance_max_km) }}" required class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="safety_margin_percentage" class="kelana-label">Safety Margin (%) *</label>
                                <input id="safety_margin_percentage" name="safety_margin_percentage" type="number" min="0" max="100"
                                    value="{{ old('safety_margin_percentage', $storeSetting->safety_margin_percentage ?? 10) }}" required class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="safety_margin_flat" class="kelana-label">Margin Nominal (Rp) *</label>
                                <input id="safety_margin_flat" name="safety_margin_flat" type="number" min="0"
                                    value="{{ old('safety_margin_flat', $storeSetting->safety_margin_flat ?? 0) }}" required class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="shipping_rounding" class="kelana-label">Pembulatan (Rp) *</label>
                                <select id="shipping_rounding" name="shipping_rounding" class="kelana-input text-xs">
                                    <option value="1" @selected(($storeSetting->shipping_rounding ?? 500) == 1)>Tanpa pembulatan (1)</option>
                                    <option value="100" @selected(($storeSetting->shipping_rounding ?? 500) == 100)>100</option>
                                    <option value="500" @selected(($storeSetting->shipping_rounding ?? 500) == 500)>500 (Rekomendasi)</option>
                                    <option value="1000" @selected(($storeSetting->shipping_rounding ?? 500) == 1000)>1.000</option>
                                </select>
                            </div>
                            <div>
                                <label for="shipping_service_name" class="kelana-label">Nama Layanan *</label>
                                <input id="shipping_service_name" name="shipping_service_name" type="text"
                                    value="{{ old('shipping_service_name', $storeSetting->shipping_service_name ?? 'Kurir Kelana / GoSend') }}" required class="kelana-input text-xs">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-kelana-primary w-full text-xs sm:w-auto">Simpan Metode &amp; Tarif Ongkir</button>
                </form>

                {{-- Daftar Zona Wilayah Pengiriman --}}
                <div class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:space-y-4 sm:p-5 lg:col-span-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-[#52311a]">Daftar Zona Pengiriman ({{ count($shippingZones) }})</h2>
                        <button type="button" data-collapse-toggle="settings-zone-add-form" aria-expanded="false"
                            class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-2.5 py-1 text-[11px] font-bold text-[#52311a] lg:hidden">
                            <span>+ Zona</span>
                            <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                    </div>

                    <form id="settings-zone-add-form" method="POST" action="{{ route('admin.settings.zones.store') }}" class="hidden space-y-2.5 rounded-xl bg-[#fdfbf6] p-3.5 lg:block">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Zona (misal: Sidoarjo Barat)" class="kelana-input py-1.5 text-xs">
                        <input type="text" name="area_description" placeholder="Kecamatan cakupan..." class="kelana-input py-1.5 text-xs">
                        <input type="number" min="0" name="fee" required placeholder="Ongkir (Rp)" class="kelana-input py-1.5 text-xs">
                        <button type="submit" class="btn-kelana-primary w-full text-xs">+ Tambah Zona Ongkir</button>
                    </form>

                    <div class="space-y-2">
                        @foreach($shippingZones as $zone)
                            <div class="flex items-start justify-between gap-2 rounded-xl border border-[#efe7dc] px-3 py-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#28211c]">{{ $zone->name }} — Rp {{ number_format($zone->fee, 0, ',', '.') }}</p>
                                    @if($zone->area_description)
                                        <p class="text-[11px] text-[#796b62]">{{ $zone->area_description }}</p>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('admin.settings.zones.destroy', $zone) }}"
                                    data-swal-confirm="Hapus zona pengiriman {{ $zone->name }}?" class="shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-bold text-red-700 hover:underline">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Panel Kalibrasi Referensi Tarif GoSend Riil --}}
            <div class="space-y-3 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:space-y-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-[#52311a]">Kalibrasi Tarif GoSend Riil</h2>
                        <p class="mt-0.5 text-[11px] text-[#796b62] sm:text-xs">Benchmark tarif riil GoSend vs estimasi internal ({{ count($gosendCalibrations) }} catatan).</p>
                    </div>
                    <button type="button" data-collapse-toggle="settings-gosend-add-form" aria-expanded="false"
                        class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-2.5 py-1 text-[11px] font-bold text-[#52311a] md:hidden">
                        <span>+ Uji Tarif</span>
                        <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>

                <form id="settings-gosend-add-form" method="POST" action="{{ route('admin.settings.gosend-calibration.store') }}" class="hidden grid-cols-2 gap-2.5 rounded-xl bg-[#fdfbf6] p-3.5 text-xs md:grid md:grid-cols-12 md:gap-3 md:p-4">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="kelana-label">Tanggal *</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="kelana-input py-1.5 text-xs">
                    </div>
                    <div class="md:col-span-2">
                        <label class="kelana-label">Layanan *</label>
                        <select name="service_type" class="kelana-input py-1.5 text-xs">
                            <option value="Instant">GoSend Instant</option>
                            <option value="SameDay">GoSend SameDay</option>
                        </select>
                    </div>
                    <div class="col-span-2 md:col-span-4">
                        <label class="kelana-label">Alamat Asal *</label>
                        <input type="text" name="origin_address" value="{{ $storeSetting->store_address }}" required class="kelana-input py-1.5 text-xs">
                        <input type="hidden" name="origin_latitude" value="{{ $storeSetting->store_latitude }}">
                        <input type="hidden" name="origin_longitude" value="{{ $storeSetting->store_longitude }}">
                    </div>
                    <div class="col-span-2 md:col-span-4">
                        <label class="kelana-label">Alamat Tujuan Pengujian *</label>
                        <input type="text" name="destination_address" placeholder="Contoh: Jl. Basuki Rahmat No. 10 Surabaya" required class="kelana-input py-1.5 text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <label class="kelana-label">Lat Tujuan *</label>
                        <input type="number" step="any" name="destination_latitude" placeholder="-7.265..." required class="kelana-input py-1.5 text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <label class="kelana-label">Lng Tujuan *</label>
                        <input type="number" step="any" name="destination_longitude" placeholder="112.745..." required class="kelana-input py-1.5 text-xs">
                    </div>
                    <div class="col-span-2 md:col-span-3">
                        <label class="kelana-label">Tarif Riil GoSend (Rp) *</label>
                        <input type="number" min="0" name="actual_gosend_price" placeholder="Contoh: 18000" required class="kelana-input py-1.5 text-xs">
                    </div>
                    <div class="col-span-2 flex items-end md:col-span-3">
                        <button type="submit" class="btn-kelana-primary w-full text-xs font-bold">+ Simpan &amp; Uji Estimasi</button>
                    </div>
                </form>

                @if(count($gosendCalibrations) > 0)
                    {{-- Kartu Mobile & Tablet (< lg) untuk daftar kalibrasi tanpa scroll horizontal --}}
                    <div class="grid gap-2 sm:grid-cols-2 lg:hidden">
                        @foreach($gosendCalibrations as $cal)
                            @php $diff = $cal->price_difference; @endphp
                            <div class="space-y-1.5 rounded-xl border border-[#efe7dc] bg-[#fdfbf6] p-3 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-[#28211c]">{{ \Carbon\Carbon::parse($cal->date)->isoFormat('D MMM Y') }} &middot; {{ $cal->service_type }}</p>
                                        <p class="mt-0.5 truncate text-[11px] text-[#796b62]">{{ $cal->destination_address }}</p>
                                    </div>
                                    <span class="shrink-0 whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] font-bold {{ $diff >= 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
                                        {{ $diff >= 0 ? '+' : '' }}Rp {{ number_format($diff, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#efe7dc] pt-1.5 text-[11px]">
                                    <span>{{ number_format($cal->distance_km, 1, ',', '.') }} km &middot; Riil: <strong>Rp {{ number_format($cal->actual_gosend_price, 0, ',', '.') }}</strong> &middot; Est: <strong class="text-emerald-800">Rp {{ number_format($cal->estimated_internal_price, 0, ',', '.') }}</strong></span>
                                    <form method="POST" action="{{ route('admin.settings.gosend-calibration.destroy', $cal) }}"
                                        data-swal-confirm="Hapus catatan kalibrasi ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-bold text-red-700 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden overflow-x-auto rounded-xl border border-[#efe7dc] lg:block">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#fdfbf6] text-[#52311a]">
                                <tr>
                                    <th class="p-2.5">Tanggal &middot; Layanan</th>
                                    <th class="p-2.5">Tujuan</th>
                                    <th class="p-2.5">Jarak ORS</th>
                                    <th class="p-2.5">Harga GoSend Riil</th>
                                    <th class="p-2.5">Estimasi Internal</th>
                                    <th class="p-2.5">Selisih</th>
                                    <th class="p-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#efe7dc]">
                                @foreach($gosendCalibrations as $cal)
                                    <tr>
                                        <td class="p-2.5 whitespace-nowrap">
                                            <p class="font-bold text-[#28211c]">{{ \Carbon\Carbon::parse($cal->date)->isoFormat('D MMM Y') }}</p>
                                            <p class="text-[10px] text-[#796b62]">{{ $cal->service_type }}</p>
                                        </td>
                                        <td class="p-2.5 max-w-xs truncate" title="{{ $cal->destination_address }}">
                                            {{ $cal->destination_address }}
                                        </td>
                                        <td class="p-2.5 whitespace-nowrap font-semibold">
                                            {{ number_format($cal->distance_km, 1, ',', '.') }} km
                                        </td>
                                        <td class="p-2.5 whitespace-nowrap font-bold text-[#52311a]">
                                            Rp {{ number_format($cal->actual_gosend_price, 0, ',', '.') }}
                                        </td>
                                        <td class="p-2.5 whitespace-nowrap font-bold text-emerald-800">
                                            Rp {{ number_format($cal->estimated_internal_price, 0, ',', '.') }}
                                        </td>
                                        <td class="p-2.5 whitespace-nowrap">
                                            @php
                                                $diff = $cal->price_difference;
                                            @endphp
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $diff >= 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900' }}">
                                                {{ $diff >= 0 ? '+' : '' }}Rp {{ number_format($diff, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td class="p-2.5 text-right whitespace-nowrap">
                                            <form method="POST" action="{{ route('admin.settings.gosend-calibration.destroy', $cal) }}"
                                                data-swal-confirm="Hapus catatan kalibrasi ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-700 hover:underline">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Lokasi Pengambilan (Pickup) --}}
            <div class="space-y-3.5 rounded-2xl border border-[#e8dfd3] bg-white p-4 shadow-xs sm:space-y-5 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-[#52311a]">Lokasi Pengambilan Mandiri (Pickup · Gratis Ongkir)</h2>
                        <p class="mt-0.5 text-[11px] text-[#796b62] sm:text-xs">Kelola titik pickup untuk opsi ambil di tempat saat checkout ({{ count($pickupLocations) }} titik).</p>
                    </div>
                    <button type="button" data-collapse-toggle="settings-pickup-add-form" aria-expanded="false"
                        class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-2.5 py-1 text-[11px] font-bold text-[#52311a] md:hidden">
                        <span>+ Tambah Pickup</span>
                        <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>

                <form id="settings-pickup-add-form" method="POST" action="{{ route('admin.settings.pickups.store') }}" class="hidden gap-2.5 rounded-xl bg-[#fdfbf6] p-3.5 md:grid md:grid-cols-12 md:gap-3 md:p-4">
                    @csrf
                    <div class="md:col-span-3">
                        <input type="text" name="name" required placeholder="Nama Titik Pickup *" class="kelana-input py-2 text-xs">
                    </div>
                    <div class="md:col-span-4">
                        <input type="text" name="address" required placeholder="Alamat Lengkap *" class="kelana-input py-2 text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <input type="text" name="operating_info" placeholder="Info Jam / Catatan" class="kelana-input py-2 text-xs">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="btn-kelana-primary w-full text-xs">+ Tambah Pickup</button>
                    </div>
                </form>

                <div class="grid gap-3 md:grid-cols-3 md:gap-4">
                    @foreach($pickupLocations as $pickup)
                        <div class="space-y-2.5 rounded-xl border border-[#efe7dc] p-3.5 text-xs sm:p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $pickup->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $pickup->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <div class="flex items-center gap-2.5">
                                    <button type="button" data-collapse-toggle="settings-pickup-edit-{{ $pickup->id }}" aria-expanded="false"
                                        class="text-[11px] font-bold text-[#936b49] hover:text-[#52311a] md:hidden">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.settings.pickups.update', $pickup) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="toggle_only" value="1">
                                        <button type="submit" class="text-[11px] font-bold text-[#52311a] hover:underline">
                                            {{ $pickup->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.settings.pickups.destroy', $pickup) }}"
                                        data-swal-confirm="Hapus lokasi pickup {{ $pickup->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[11px] font-bold text-red-700 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </div>

                            <div class="md:hidden">
                                <p class="font-bold text-[#28211c]">{{ $pickup->name }}</p>
                                <p class="mt-0.5 line-clamp-2 text-[11px] text-[#796b62]">{{ $pickup->address }}</p>
                                @if($pickup->operating_info)
                                    <p class="mt-0.5 text-[10px] text-[#8f6743]">{{ $pickup->operating_info }}</p>
                                @endif
                            </div>

                            <form id="settings-pickup-edit-{{ $pickup->id }}" method="POST" action="{{ route('admin.settings.pickups.update', $pickup) }}" class="hidden space-y-2 border-t border-[#efe7dc] pt-2.5 md:block md:border-t-0 md:pt-0">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $pickup->name }}" required class="kelana-input py-1.5 text-xs font-bold">
                                <textarea name="address" rows="2" required class="kelana-input py-1.5 text-xs">{{ $pickup->address }}</textarea>
                                <input type="text" name="operating_info" value="{{ $pickup->operating_info }}" class="kelana-input py-1.5 text-xs">
                                <input type="text" name="maps_url" value="{{ $pickup->maps_url }}" placeholder="URL Google Maps" class="kelana-input py-1.5 text-xs">
                                <button type="submit" class="btn-kelana-outline w-full text-[11px]">Simpan Perubahan</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
