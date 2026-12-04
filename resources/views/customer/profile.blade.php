@extends('layouts.app')

@section('title', 'Profil Saya — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-8 lg:px-8">
        @include('partials.breadcrumb', ['items' => ['Dashboard' => route('dashboard'), 'Profil Saya' => null]])

        <div class="flex flex-col gap-5 lg:flex-row lg:gap-6">
            @include('partials.customer-sidebar')

            <div class="min-w-0 flex-1 space-y-5 sm:space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#e3d5c3] bg-white p-4 shadow-xs sm:p-5">
                    <div>
                        <h1 class="font-serif text-xl font-bold text-[#593822] sm:text-2xl">Profil Saya</h1>
                        <p class="text-xs text-[#6f5a4a]">Informasi akun pelanggan yang digunakan untuk checkout dan pengantaran.</p>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="btn-kelana-primary rounded-lg text-xs">Edit Profil</a>
                </div>

                <div class="kelana-card">
                    <div class="kelana-card-header">Data Akun Pelanggan</div>
                    <div class="p-4 sm:p-6">
                        <dl class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Kode Pelanggan</dt>
                                <dd class="mt-1 text-sm font-bold text-[#593822]">{{ $user->customer_code ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Status Verifikasi Email</dt>
                                <dd class="mt-1">
                                    @if($user->hasVerifiedEmail())
                                        <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold text-emerald-800">Terverifikasi</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-3 py-0.5 text-xs font-bold text-amber-800">Belum Terverifikasi</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Nama Lengkap</dt>
                                <dd class="mt-1 text-sm font-bold text-[#2f2118]">{{ $user->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Email</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#2f2118]">{{ $user->email }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Nomor Telepon / WhatsApp</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#2f2118]">{{ $user->phone ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Nomor Telepon Kedua (Opsional)</dt>
                                <dd class="mt-1 text-sm font-semibold text-[#2f2118]">{{ $user->secondary_phone ?: 'Belum diisi' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold text-[#6f5a4a]">Alamat Pengiriman Tersimpan</dt>
                                <dd class="mt-1 text-sm text-[#2f2118]">{{ $user->saved_address ?: 'Belum diisi' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Ringkasan Akun & Buku Alamat Pelanggan agar Tampilan Tablet / Desktop Proposional --}}
                <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                    <div class="flex flex-col justify-between rounded-2xl border border-[#d9c8b4] bg-white p-5 shadow-xs">
                        <div>
                            <h3 class="font-serif text-base font-bold text-[#593822]">Ringkasan Aktivitas Akun</h3>
                            <div class="mt-3 grid grid-cols-2 gap-3 rounded-xl bg-[#fcf3e3] p-3 text-xs">
                                <div>
                                    <p class="text-[11px] text-[#6f5a4a]">Total Pesanan</p>
                                    <p class="mt-0.5 font-serif text-lg font-bold text-[#593822]">{{ $totalOrdersCount ?? 0 }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-[#6f5a4a]">Sedang Berjalan</p>
                                    <p class="mt-0.5 font-serif text-lg font-bold text-[#593822]">{{ $activeOrdersCount ?? 0 }}</p>
                                </div>
                            </div>
                            <p class="mt-2.5 text-[11px] text-[#796b62]">
                                Anggota sejak {{ $user->created_at?->locale('id')->isoFormat('D MMMM YYYY') ?? '-' }}.
                            </p>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2 border-t border-[#efe2ce] pt-3">
                            <a href="{{ route('dashboard') }}" class="btn-kelana-outline rounded-full px-3.5 py-1.5 text-[11px]">Riwayat Pesanan</a>
                            <a href="{{ route('notifications.index') }}" class="btn-kelana-outline rounded-full px-3.5 py-1.5 text-[11px]">Notifikasi</a>
                            <a href="{{ route('profile.edit') }}" class="btn-kelana-primary rounded-full px-3.5 py-1.5 text-[11px]">Ubah Kata Sandi</a>
                        </div>
                    </div>

                    <div class="flex flex-col justify-between rounded-2xl border border-[#d9c8b4] bg-white p-5 shadow-xs">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-serif text-base font-bold text-[#593822]">Buku Alamat Checkout</h3>
                                <a href="{{ route('profile.edit') }}" class="text-[11px] font-bold text-[#8f6743] hover:text-[#593822] hover:underline">Kelola</a>
                            </div>

                            @if(($savedAddresses ?? collect())->isNotEmpty())
                                <div class="mt-3 space-y-2.5">
                                    @foreach($savedAddresses as $address)
                                        <div class="rounded-xl border border-[#efe2ce] bg-[#fcf3e3]/60 p-3 text-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-[#593822]">{{ $address->label ?: 'Alamat Tersimpan' }}</span>
                                                @if($address->is_default)
                                                    <span class="rounded-full bg-[#593822] px-2 py-0.5 text-[9px] font-bold text-white uppercase">Utama</span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-[11px] font-semibold text-[#2f2118]">{{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}</p>
                                            <p class="mt-0.5 line-clamp-2 text-[11px] text-[#6f5a4a]">{{ $address->full_address }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-3 rounded-xl border border-[#efe2ce] bg-[#fcf3e3]/60 p-3.5 text-xs text-[#6f5a4a]">
                                    <p class="font-semibold text-[#2f2118]">Alamat Utama Profil</p>
                                    <p class="mt-1 leading-relaxed">{{ $user->saved_address ?: 'Belum ada alamat pengiriman tersimpan. Tambahkan saat Edit Profil atau ketika Checkout.' }}</p>
                                </div>
                            @endif
                        </div>

                        <div class="mt-4 border-t border-[#efe2ce] pt-3">
                            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#593822] hover:underline">
                                <span>Belanja Produk Kelana</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                @include('partials.customer-help-banner')
            </div>
        </div>
    </section>
@endsection

