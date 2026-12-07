@extends('layouts.app')

@section('title', 'Pembayaran QRIS '.$order->order_number.' — Brownies Kelana')

@section('content')
    @php
        $isWaitingReview = $order->payment_status === 'menunggu_verifikasi';
        $hasSnapToken = ! empty($payment?->snap_token);
        $snapBaseUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v4/redirection/'
            : 'https://app.sandbox.midtrans.com/snap/v4/redirection/';
        $snapEmbedUrl = ! empty($payment?->snap_redirect_url)
            ? $payment->snap_redirect_url
            : ($hasSnapToken ? $snapBaseUrl.$payment->snap_token : null);
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        {{-- Breadcrumb Navigasi Halaman Pembayaran --}}
        @include('partials.breadcrumb', ['items' => ['Dashboard' => route('dashboard'), 'Pembayaran QRIS' => null, $order->order_number => null]])

        {{-- Header Ringkas Agar Widget QRIS Langsung Tampil Tanpa Scroll --}}
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('orders.show', $order->order_number) }}" aria-label="Kembali ke Detail Pesanan"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white text-[#593822] transition hover:bg-[#f7ebd5]">
                    &larr;
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-serif text-xl font-bold text-[#593822] sm:text-2xl">Bayar QRIS Midtrans</h1>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                            Verifikasi Otomatis
                        </span>
                    </div>
                    <p class="text-xs text-[#6f5a4a]">
                        Langsung scan QRIS di bawah lewat m-banking / e-wallet mana pun &mdash; tanpa perlu unggah bukti manual.
                    </p>
                </div>
            </div>

            @if($isWaitingReview)
                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-2 text-right">
                    <p class="text-[10px] font-bold text-blue-800 uppercase">Status Pembayaran</p>
                    <p class="text-sm font-bold text-blue-900">Sedang Ditinjau Midtrans</p>
                </div>
            @else
                <div class="rounded-2xl border border-[#8f6743]/60 bg-[#f7ebd5] px-4 py-2 text-right">
                    <p class="text-[10px] font-bold text-[#593822] uppercase">Sisa Waktu Pembayaran</p>
                    <p id="payment-countdown" data-deadline="{{ $order->payment_deadline_at?->timestamp ?? 0 }}"
                        class="text-base font-bold tabular-nums text-[#593822] sm:text-lg">
                        Memuat waktu...
                    </p>
                </div>
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kolom Kiri: QRIS Midtrans Langsung Tertanam Di Halaman --}}
            <div class="space-y-4 lg:col-span-7">
                @if(! empty($snapError))
                    <div class="rounded-2xl border border-red-300 bg-red-50 p-4 text-xs text-red-900">
                        <p class="font-bold">Gagal memuat sesi QRIS Midtrans</p>
                        <p class="mt-1">{{ $snapError }}</p>
                        <form method="POST" action="{{ route('payments.generate-snap-token', $order) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn-kelana-outline border-red-300 text-xs text-red-800 hover:bg-red-100">
                                Muat Ulang QRIS Midtrans
                            </button>
                        </form>
                    </div>
                @endif

                @if($isWaitingReview)
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-xs text-blue-900">
                        <p class="font-bold">&#9432; Transaksi Sedang Ditinjau oleh Midtrans</p>
                        <p class="mt-1 leading-relaxed text-blue-800">
                            Pembayaranmu sedang diproses oleh sistem keamanan Midtrans. Klik <strong>Cek Status Pembayaran</strong> di bawah untuk memperbarui status terbaru.
                        </p>
                    </div>
                @endif

                <div class="kelana-card p-4 sm:p-5">
                    {{-- Bar Nominal Ringkas --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#efe2ce] bg-[#fcf3e3] px-4 py-3">
                        <div>
                            <p class="text-[11px] font-semibold text-[#6f5a4a]">
                                Tagihan {{ $order->order_number }} &middot; QRIS Midtrans
                            </p>
                            <p class="text-xl font-bold tabular-nums text-[#593822] sm:text-2xl">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $isWaitingReview ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                            <button type="button" id="copy-amount-btn" data-amount="{{ (int) $order->total_amount }}"
                                class="rounded-xl border border-[#8f6743] bg-white px-3 py-1.5 text-[11px] font-bold text-[#593822] transition hover:bg-[#f7ebd5]">
                                Salin Nominal
                            </button>
                        </div>
                    </div>

                    {{-- Widget QRIS Midtrans Langsung via Iframe Halaman Pembayaran Resmi --}}
                    <div class="mt-4 rounded-2xl border border-[#d9c8b4] bg-[#fdfbf6] p-3 sm:p-4">
                        @if($snapEmbedUrl)
                            <div id="midtrans-snap-wrapper" class="relative flex flex-col items-center">
                                <div id="midtrans-snap-loading" class="flex flex-col items-center justify-center py-6 text-center text-xs text-[#6f5a4a]">
                                    <div class="h-6 w-6 animate-spin rounded-full border-2 border-[#d9c8b4] border-t-[#593822]"></div>
                                    <p class="mt-2 font-semibold text-[#593822]">Memuat kode QRIS dari Midtrans...</p>
                                </div>

                                <div id="midtrans-snap-embed" class="w-full max-w-md overflow-hidden rounded-2xl border border-[#e8decb] bg-white shadow-xs">
                                    <iframe
                                        id="midtrans-snap-iframe"
                                        src="{{ $snapEmbedUrl }}"
                                        title="Pembayaran QRIS Midtrans {{ $order->order_number }}"
                                        class="block h-[680px] w-full border-0 bg-white"
                                        allow="clipboard-write; payment"
                                        onload="document.getElementById('midtrans-snap-loading')?.classList.add('hidden')"></iframe>
                                </div>
                            </div>
                        @else
                            <div class="py-6 text-center text-xs text-[#6f5a4a]">
                                <p class="font-bold text-[#593822]">Kode QRIS Midtrans belum siap</p>
                                <p class="mt-1">Klik tombol <strong>Buat Ulang QRIS Baru</strong> di bawah untuk memuat kode QRIS terbaru.</p>
                            </div>
                        @endif

                        {{-- Tombol Sinkronisasi & Muat Ulang --}}
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5 border-t border-[#efe2ce] pt-4 text-center">
                            <form method="POST" action="{{ route('payments.check-status', $order) }}">
                                @csrf
                                <button type="submit" class="btn-kelana-primary rounded-xl px-5 py-2 text-xs font-bold">
                                    Cek Status Pembayaran
                                </button>
                            </form>

                            <form method="POST" action="{{ route('payments.generate-snap-token', $order) }}">
                                @csrf
                                <button type="submit" class="btn-kelana-outline rounded-xl px-4 py-2 text-xs font-bold">
                                    Buat Ulang QRIS Baru
                                </button>
                            </form>

                            @if($snapEmbedUrl)
                                <a href="{{ $snapEmbedUrl }}" target="_blank" rel="noopener"
                                    class="text-[11px] font-semibold text-[#6f5a4a] hover:text-[#593822] hover:underline">
                                    Buka di Tab Baru &nearr;
                                </a>
                            @endif
                        </div>

                        @if($order->payment_deadline_at && ! $isWaitingReview)
                            <p class="mt-3 text-center text-[11px] text-[#796b62]">
                                Batas akhir pembayaran: <strong>{{ $order->payment_deadline_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</strong>.
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Panduan Singkat Bayar QRIS Midtrans --}}
                <div class="kelana-card">
                    <div class="kelana-card-header">Cara Bayar QRIS Midtrans</div>
                    <div class="space-y-2.5 p-5 text-xs leading-relaxed text-[#5e4d3e]">
                        <ol class="list-decimal space-y-1.5 pl-4">
                            <li>Buka aplikasi mobile banking atau e-wallet berlogo QRIS (BCA Mobile, Livin' by Mandiri, BRImo, BNI, GoPay, OVO, DANA, ShopeePay, LinkAja).</li>
                            <li>Scan kode <strong>QRIS Midtrans</strong> yang langsung tampil di atas (atau pilih <strong>Download QRIS</strong> untuk diunggah dari galeri HP).</li>
                            <li>Pastikan nominal <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> dan selesaikan transaksi.</li>
                            <li>Status pesanan otomatis berubah menjadi <strong>Lunas &amp; Diproses</strong> — atau tekan <strong>Cek Status Pembayaran</strong> untuk sinkronisasi instan.</li>
                        </ol>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Pemesanan, Detail Pesanan & Bantuan --}}
            <div class="space-y-5 lg:col-span-5">
                <div class="kelana-card">
                    <div class="kelana-card-header">Ringkasan Pemesanan</div>
                    <div class="p-6">
                        <div class="space-y-2.5 border-b border-[#efe2ce] pb-4 text-xs">
                            @foreach($order->items as $item)
                                <div class="flex justify-between gap-2">
                                    <div>
                                        <p class="font-bold text-[#2f2118]">{{ $item->quantity }}&times; {{ $item->product_name }}</p>
                                        <p class="text-[11px] text-[#796b62]">{{ $item->variant_name ?? 'Reguler' }}</p>
                                    </div>
                                    <span class="font-bold text-[#593822]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4 space-y-2 text-xs text-[#5e4d3e]">
                            <div class="flex justify-between">
                                <span>Subtotal &middot; {{ $order->items->sum('quantity') }} item</span>
                                <span class="font-semibold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>{{ $order->delivery_type === 'pickup' ? 'Ambil Sendiri' : 'Ongkos Kirim' }}</span>
                                <span class="font-semibold">Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between border-t border-[#efe2ce] pt-3 text-base font-bold text-[#593822]">
                                <span>Total Bayar</span>
                                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bantuan Penjual --}}
                <div class="kelana-card border-emerald-200 bg-emerald-50/40 p-5 text-xs">
                    <h3 class="font-serif text-base font-bold text-emerald-900">Butuh Bantuan Pembayaran?</h3>
                    <p class="mt-1 leading-relaxed text-emerald-800">
                        Jika kode QRIS tidak muncul atau sudah membayar tetapi status belum berubah untuk pesanan <strong>{{ $order->order_number }}</strong>, chat langsung ke WhatsApp resmi Brownies Kelana.
                    </p>
                    <p class="mt-2 text-[11px] font-semibold text-emerald-900">
                        WhatsApp Penjual: {{ $storeSetting->whatsapp_number }}
                    </p>
                    <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-800">
                        <span>Chat Penjual via WhatsApp</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                        </svg>
                    </a>
                </div>

                <div class="kelana-card p-6 text-xs">
                    <h3 class="font-serif text-base font-semibold text-[#2f2118]">Detail Pesanan</h3>
                    <dl class="mt-4 space-y-2.5">
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Nomor pesanan</dt>
                            <dd class="font-bold text-[#593822]">{{ $order->order_number }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Akun</dt>
                            <dd class="font-semibold text-[#593822]">{{ $order->customer_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Penerima</dt>
                            <dd class="font-semibold text-[#593822]">{{ $order->recipient_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Metode bayar</dt>
                            <dd class="text-right font-bold text-[#593822]">QRIS Midtrans</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Dibuat</dt>
                            <dd class="text-right font-semibold text-[#593822]">{{ $order->created_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</dd>
                        </div>
                        @if($order->payment_deadline_at)
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#796b62]">Batas bayar</dt>
                                <dd class="text-right font-semibold text-[#593822]">{{ $order->payment_deadline_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</dd>
                            </div>
                        @endif
                    </dl>
                    <p class="mt-4 border-t border-[#efe2ce] pt-3 text-[11px] text-[#796b62]">
                        Jadwal {{ $order->delivery_type === 'pickup' ? 'ambil' : 'kirim' }}:
                        {{ $order->scheduled_date?->locale('id')->isoFormat('D MMMM YYYY') }} &middot; {{ $order->scheduled_time_slot }}
                    </p>
                </div>

                <div class="rounded-2xl bg-[#f7ebd5] px-4 py-3 text-xs text-[#593822]">
                    &#9432; Pre-order H-{{ $storeSetting->preorder_min_days }} &middot; {{ $order->delivery_type === 'pickup' ? 'Pickup · '.$order->pickupLocation?->name : 'Pengiriman oleh kurir resmi Kelana.' }}
                </div>

                <a href="{{ route('orders.show', $order->order_number) }}"
                    class="btn-kelana-outline w-full rounded-xl text-xs">
                    Lihat Detail Pesanan
                </a>
            </div>
        </div>

        <div class="mt-10">
            @include('partials.customer-help-banner')
        </div>
    </section>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const checkStatusUrl = @json(route('payments.check-status', $order));
                const loadingEl = document.getElementById('midtrans-snap-loading');
                const iframeEl = document.getElementById('midtrans-snap-iframe');
                let pollTimer = null;

                const stopStatusPolling = () => {
                    if (pollTimer) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                };

                const startStatusPolling = () => {
                    if (pollTimer || !iframeEl) return;
                    pollTimer = setInterval(async () => {
                        if (document.hidden) return;
                        try {
                            const res = await fetch(checkStatusUrl, {
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            });
                            if (!res.ok) return;
                            const data = await res.json();
                            if (data?.redirect_url && data.payment_status === 'lunas') {
                                stopStatusPolling();
                                window.location.href = data.redirect_url;
                            }
                        } catch {
                            // silent retry on next tick
                        }
                    }, 4000);
                };

                if (iframeEl) {
                    setTimeout(() => loadingEl?.classList.add('hidden'), 2500);
                    startStatusPolling();
                }

                // Salin nominal pembayaran
                const copyAmountBtn = document.getElementById('copy-amount-btn');
                if (copyAmountBtn) {
                    const markCopied = () => {
                        const original = copyAmountBtn.textContent;
                        copyAmountBtn.textContent = 'Nominal Tersalin \u2713';
                        window.Toast?.fire({ icon: 'success', title: 'Nominal pembayaran berhasil disalin!' });
                        setTimeout(() => copyAmountBtn.textContent = original, 1800);
                    };

                    copyAmountBtn.addEventListener('click', async () => {
                        const amount = copyAmountBtn.dataset.amount || '';
                        if (!amount) return;
                        try {
                            if (navigator.clipboard?.writeText) {
                                await navigator.clipboard.writeText(amount);
                                markCopied();
                                return;
                            }
                        } catch {
                            // fallback
                        }
                        const tmp = document.createElement('textarea');
                        tmp.value = amount;
                        tmp.setAttribute('readonly', '');
                        tmp.style.position = 'fixed';
                        tmp.style.opacity = '0';
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        tmp.remove();
                        markCopied();
                    });
                }

                // Hitung mundur batas pembayaran
                const countdownEl = document.getElementById('payment-countdown');
                if (countdownEl) {
                    const deadlineUnix = parseInt(countdownEl.dataset.deadline || '0', 10);
                    if (deadlineUnix > 0) {
                        let countdownTimer = null;
                        const tick = () => {
                            const diff = deadlineUnix - Math.floor(Date.now() / 1000);
                            if (diff <= 0) {
                                countdownEl.textContent = '00:00';
                                if (countdownTimer) clearInterval(countdownTimer);
                                stopStatusPolling();
                                window.location.href = @json(route('payments.result', ['order' => $order, 'state' => 'kedaluwarsa']));
                                return;
                            }
                            const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                            const secs = String(diff % 60).padStart(2, '0');
                            countdownEl.textContent = `${mins}:${secs}`;
                        };
                        tick();
                        countdownTimer = setInterval(tick, 1000);
                    } else {
                        countdownEl.textContent = 'Menunggu Pembayaran';
                    }
                }
            });
        </script>
    @endpush
@endsection
