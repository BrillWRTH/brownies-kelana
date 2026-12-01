import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

// Toast SweetAlert2 Pop Up Pojok Kanan Atas dengan Tombol Close
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: true,
    timer: 4500,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    }
});

window.Swal = Swal;
window.Toast = Toast;

window.showToast = (icon, title, html = null, timer = 4500) => {
    return Toast.fire({
        icon,
        title,
        html,
        showCloseButton: true,
        timer,
    });
};

// Pop-up SweetAlert untuk Melihat Bukti Pembayaran Tanpa Pindah Halaman
window.viewPaymentProof = (imageUrl, orderNumber, amount, date) => {
    Swal.fire({
        title: `Bukti Pembayaran ${orderNumber}`,
        html: `
            <div class="text-xs text-[#593822] mb-3">
                <span>Nominal: <strong>${amount}</strong></span>
                ${date ? '<span class="mx-1.5">&middot;</span><span>Waktu: ' + date + '</span>' : ''}
            </div>
            <div class="overflow-hidden rounded-xl border border-[#d9c8b4] bg-[#fcf3e3] p-1 shadow-inner">
                <img src="${imageUrl}" alt="Bukti Pembayaran ${orderNumber}" class="max-h-[60vh] w-auto mx-auto rounded-lg object-contain">
            </div>
            <div class="mt-3 flex justify-center">
                <a href="${imageUrl}" target="_blank" rel="noopener" class="text-[11px] font-bold text-[#8f6743] hover:text-[#593822] hover:underline">
                    Buka Gambar Penuh di Tab Baru &rarr;
                </a>
            </div>
        `,
        showCloseButton: true,
        showConfirmButton: true,
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#593822',
        customClass: {
            popup: 'rounded-2xl border border-[#d9c8b4] max-w-lg p-5',
            title: 'font-serif text-lg font-bold text-[#593822]',
            confirmButton: 'rounded-xl px-6 py-2 text-xs font-bold'
        }
    });
};

// Override native alert() agar selalu menggunakan SweetAlert toast di pojok kanan atas
window.alert = (message) => {
    Toast.fire({
        icon: 'info',
        title: message,
    });
};

// Interaktivitas global Brownies Kelana (Drawer Keranjang, Dropdown, Modal, Hero Carousel, AJAX In-Place Actions)
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const cartDrawer = document.getElementById('kelana-cart-drawer');
    const cartBackdrop = document.getElementById('kelana-cart-backdrop');

    const toggleCartDrawer = (show) => {
        if (!cartDrawer || !cartBackdrop) {
            return;
        }
        if (show) {
            cartBackdrop.classList.remove('hidden');
            cartDrawer.classList.remove('translate-x-full');
            document.body.classList.add('overflow-hidden');
        } else {
            cartBackdrop.classList.add('hidden');
            cartDrawer.classList.add('translate-x-full');
            document.body.classList.remove('overflow-hidden');
        }
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-open-cart-drawer]')) {
            event.preventDefault();
            toggleCartDrawer(true);
            return;
        }
        if (event.target.closest('[data-close-cart-drawer]')) {
            event.preventDefault();
            toggleCartDrawer(false);
        }
    });

    if (cartBackdrop) {
        cartBackdrop.addEventListener('click', () => toggleCartDrawer(false));
    }

    if (cartDrawer && cartDrawer.dataset.autoOpen === 'true') {
        toggleCartDrawer(true);
    }

    const updateCartBadges = (totalQuantity) => {
        const qty = parseInt(totalQuantity || 0, 10);
        document.querySelectorAll('[data-cart-badge-count]').forEach((badge) => {
            badge.textContent = String(qty);
            badge.classList.toggle('hidden', qty <= 0);
        });
    };

    const syncCartViewsFromPayload = (data) => {
        if (!data) return;

        if (typeof data.total_quantity !== 'undefined') {
            updateCartBadges(data.total_quantity);
        }

        const drawerBody = document.getElementById('kelana-cart-drawer-body');
        if (drawerBody && typeof data.drawer_html === 'string') {
            drawerBody.innerHTML = data.drawer_html;
        }

        const cartPageEl = document.getElementById('cart-page-content');
        if (cartPageEl && typeof data.cart_page_html === 'string') {
            cartPageEl.innerHTML = data.cart_page_html;
        }
    };

    // Seleksi item keranjang selektif & Aksi Keranjang Tanpa Reload (Event Delegation)
    const initCartSelection = () => {
        let selectionRequestSeq = 0;

        const formatRp = (num) => 'Rp ' + parseInt(num || 0, 10).toLocaleString('id-ID');

        const applyCartSelectionSummary = (summary) => {
            if (!summary) return;

            const itemMap = new Map((summary.items || []).map((item) => [String(item.id), item]));

            document.querySelectorAll('[data-cart-item-checkbox]').forEach((checkbox) => {
                const itemId = String(checkbox.dataset.cartItemId || '');
                const itemData = itemMap.get(itemId);
                if (!itemData) return;

                checkbox.checked = !!itemData.is_selected;
                checkbox.disabled = !itemData.is_available && !itemData.is_selected;
            });

            document.querySelectorAll('[data-cart-item-card]').forEach((card) => {
                const itemId = String(card.dataset.cartItemCard || '');
                const itemData = itemMap.get(itemId);
                if (!itemData) return;

                const isInDrawer = !!card.closest('#kelana-cart-drawer');
                if (itemData.is_selected) {
                    card.classList.remove('border-[#e8decb]', 'border-[#d9c8b4]/80', 'bg-[#faf7f2]', 'opacity-75');
                    card.classList.add('border-[#8f6743]/70', isInDrawer ? 'bg-[#fcf3e3]/70' : 'bg-white');
                } else {
                    card.classList.remove('border-[#8f6743]/70', 'bg-[#fcf3e3]/70', 'bg-white');
                    card.classList.add(isInDrawer ? 'border-[#e8decb]' : 'border-[#d9c8b4]/80', 'bg-[#faf7f2]', 'opacity-75');
                }
            });

            document.querySelectorAll('[data-cart-select-all]').forEach((selectAllEl) => {
                selectAllEl.checked = !!summary.all_available_selected;
            });

            document.querySelectorAll('[data-cart-selected-products]').forEach((el) => {
                el.textContent = String(summary.selected_items_count ?? 0);
            });
            document.querySelectorAll('[data-cart-selected-qty]').forEach((el) => {
                el.textContent = String(summary.selected_quantity ?? 0);
            });
            document.querySelectorAll('[data-cart-selected-subtotal]').forEach((el) => {
                el.textContent = formatRp(summary.selected_subtotal ?? 0);
            });

            document.querySelectorAll('[data-cart-delete-selected-wrapper]').forEach((wrapper) => {
                wrapper.classList.toggle('hidden', (summary.selected_items_count ?? 0) === 0);
            });

            document.querySelectorAll('[data-cart-selection-note]').forEach((noteEl) => {
                const selCount = summary.selected_items_count ?? 0;
                const unselCount = summary.unselected_items_count ?? 0;
                const isInDrawer = !!noteEl.closest('#kelana-cart-drawer');

                noteEl.classList.remove('hidden', 'bg-amber-50', 'font-medium', 'text-amber-800', 'bg-[#fcf3e3]', 'text-[#6f5d50]');
                if (selCount === 0) {
                    noteEl.classList.add('bg-amber-50', 'font-medium', 'text-amber-800');
                    noteEl.textContent = isInDrawer
                        ? 'Pilih minimal 1 produk di keranjang untuk melanjutkan checkout.'
                        : 'Pilih minimal 1 produk di samping untuk melanjutkan checkout.';
                } else if (unselCount > 0) {
                    noteEl.classList.add('bg-[#fcf3e3]', 'text-[#6f5d50]');
                    noteEl.textContent = isInDrawer
                        ? `${unselCount} produk lainnya tidak dicentang & akan tetap tersimpan di keranjang.`
                        : `${unselCount} produk tidak dicentang & akan tetap tersimpan di keranjang.`;
                } else {
                    noteEl.classList.add('hidden');
                    noteEl.textContent = '';
                }
            });

            document.querySelectorAll('[data-cart-checkout-btn]').forEach((btn) => {
                const selCount = summary.selected_items_count ?? 0;
                const selQty = summary.selected_quantity ?? 0;
                btn.dataset.selectedCount = String(selCount);
                btn.classList.toggle('opacity-50', selCount === 0);
                btn.classList.toggle('cursor-not-allowed', selCount === 0);

                const countBadge = btn.querySelector('[data-cart-checkout-count]');
                if (countBadge) {
                    countBadge.textContent = `(${selQty})`;
                    countBadge.classList.toggle('hidden', selCount === 0);
                }
            });

            const summaryListEl = document.getElementById('cart-page-summary-items');
            if (summaryListEl) {
                summaryListEl.innerHTML = '';
                const selectedItems = (summary.items || []).filter((item) => item.is_selected);

                if (selectedItems.length === 0) {
                    const emptyP = document.createElement('p');
                    emptyP.className = 'text-xs italic text-[#8f7968]';
                    emptyP.textContent = 'Belum ada produk yang dipilih.';
                    summaryListEl.appendChild(emptyP);
                } else {
                    selectedItems.forEach((item) => {
                        const row = document.createElement('div');
                        row.className = 'flex justify-between gap-2 text-[#5e4d3e]';

                        const labelSpan = document.createElement('span');
                        labelSpan.textContent = `${item.quantity}\u00d7 ${item.name} \u00b7 ${item.variant_name}`;

                        const priceSpan = document.createElement('span');
                        priceSpan.className = 'shrink-0 font-semibold text-[#2f2118]';
                        priceSpan.textContent = formatRp(item.line_subtotal);

                        row.appendChild(labelSpan);
                        row.appendChild(priceSpan);
                        summaryListEl.appendChild(row);
                    });
                }
            }
        };

        const sendSelectionUpdate = async (url, payload, rollbackCallback) => {
            const currentSeq = ++selectionRequestSeq;
            try {
                const response = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    if (rollbackCallback) rollbackCallback();
                    if (data.message && typeof window.showToast === 'function') {
                        window.showToast('error', data.message);
                    }
                    return;
                }

                if (currentSeq === selectionRequestSeq) {
                    applyCartSelectionSummary(data);
                    if (data.skipped_unavailable > 0 && typeof window.showToast === 'function') {
                        window.showToast('warning', `${data.skipped_unavailable} produk yang stoknya habis tidak ikut dicentang.`);
                    }
                }
            } catch (err) {
                if (rollbackCallback) rollbackCallback();
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Gagal memperbarui pilihan keranjang. Coba lagi.');
                }
            }
        };

        document.addEventListener('change', (event) => {
            const checkbox = event.target.closest('[data-cart-item-checkbox]');
            if (checkbox) {
                const targetUrl = checkbox.dataset.toggleUrl;
                if (!targetUrl) return;

                const nextState = checkbox.checked;
                const itemId = checkbox.dataset.cartItemId;

                document.querySelectorAll(`[data-cart-item-checkbox][data-cart-item-id="${itemId}"]`).forEach((cb) => {
                    cb.checked = nextState;
                });

                sendSelectionUpdate(targetUrl, { is_selected: nextState }, () => {
                    document.querySelectorAll(`[data-cart-item-checkbox][data-cart-item-id="${itemId}"]`).forEach((cb) => {
                        cb.checked = !nextState;
                    });
                });
                return;
            }

            const selectAllEl = event.target.closest('[data-cart-select-all]');
            if (selectAllEl) {
                const targetUrl = selectAllEl.dataset.selectAllUrl;
                if (!targetUrl) return;

                const nextState = selectAllEl.checked;
                document.querySelectorAll('[data-cart-select-all]').forEach((el) => {
                    el.checked = nextState;
                });

                sendSelectionUpdate(targetUrl, { is_selected: nextState }, () => {
                    document.querySelectorAll('[data-cart-select-all]').forEach((el) => {
                        el.checked = !nextState;
                    });
                });
            }
        });

        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-cart-checkout-btn]');
            if (btn && btn.dataset.selectedCount === '0') {
                event.preventDefault();
                if (typeof window.showToast === 'function') {
                    window.showToast('warning', 'Pilih minimal 1 produk di keranjang untuk melanjutkan checkout.');
                }
            }
        });
    };

    initCartSelection();

    // Popover & Dropdown toggle sederhana
    document.querySelectorAll('[data-dropdown-toggle]').forEach((trigger) => {
        const targetId = trigger.getAttribute('data-dropdown-toggle');
        const targetEl = document.getElementById(targetId);
        if (!targetEl) {
            return;
        }

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
                if (menu.id !== targetId) {
                    menu.classList.add('hidden');
                }
            });
            targetEl.classList.toggle('hidden');
        });
    });

    document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
        menu.addEventListener('click', (event) => {
            if (!event.target.closest('a')) {
                event.stopPropagation();
            }
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            menu.classList.add('hidden');
        });
    });

    // Modal konfirmasi keluar / batal (Customer & Admin)
    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        const modalId = trigger.getAttribute('data-open-modal');
        const modalEl = document.getElementById(modalId);
        if (!modalEl) {
            return;
        }
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            modalEl.classList.remove('hidden');
            modalEl.classList.add('flex');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((trigger) => {
        const modalId = trigger.getAttribute('data-close-modal');
        const modalEl = document.getElementById(modalId);
        if (!modalEl) {
            return;
        }
        trigger.addEventListener('click', () => {
            modalEl.classList.add('hidden');
            modalEl.classList.remove('flex');
        });
    });

    // Toggle lihat / sembunyikan kata sandi pada input password
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const inputId = btn.getAttribute('data-toggle-password');
        const inputEl = document.getElementById(inputId);
        if (!inputEl) {
            return;
        }
        btn.addEventListener('click', () => {
            const isHidden = inputEl.type === 'password';
            inputEl.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });
    });

    // Hero Slider Carousel Landing Page (Auto-slide 5 detik, slide mulus, sentuhan & jeda saat hover)
    const heroCarousel = document.getElementById('hero-carousel-container');
    const heroTrack = document.getElementById('hero-slider-track');
    const heroDots = Array.from(document.querySelectorAll('[data-hero-dot-index]'));
    const heroPrevBtn = document.getElementById('hero-prev-btn');
    const heroNextBtn = document.getElementById('hero-next-btn');

    if (heroTrack && heroDots.length > 0) {
        let currentSlide = 0;
        const totalSlides = heroDots.length;
        let autoSlideTimer = null;

        const updateDots = (activeIdx) => {
            heroDots.forEach((dot, i) => {
                if (i === activeIdx) {
                    dot.className = 'h-2.5 w-8 rounded-full bg-white transition-all duration-300';
                } else {
                    dot.className = 'h-2.5 w-2.5 rounded-full bg-white/50 hover:bg-white/80 transition-all duration-300';
                }
            });
        };

        const goToSlide = (idx) => {
            currentSlide = (idx + totalSlides) % totalSlides;
            heroTrack.style.transform = `translateX(-${currentSlide * 100}%)`;
            updateDots(currentSlide);
        };

        const startAutoSlide = () => {
            stopAutoSlide();
            autoSlideTimer = setInterval(() => {
                goToSlide(currentSlide + 1);
            }, 5000);
        };

        const stopAutoSlide = () => {
            if (autoSlideTimer) {
                clearInterval(autoSlideTimer);
                autoSlideTimer = null;
            }
        };

        const userTriggerSlide = (idx) => {
            goToSlide(idx);
            startAutoSlide(); // Reset timer setelah interaksi pengguna
        };

        heroPrevBtn?.addEventListener('click', () => userTriggerSlide(currentSlide - 1));
        heroNextBtn?.addEventListener('click', () => userTriggerSlide(currentSlide + 1));

        heroDots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const targetIdx = parseInt(dot.getAttribute('data-hero-dot-index') || '0', 10);
                userTriggerSlide(targetIdx);
            });
        });

        // Jeda auto slide saat mouse berada di atas banner
        heroCarousel?.addEventListener('mouseenter', stopAutoSlide);
        heroCarousel?.addEventListener('mouseleave', startAutoSlide);

        // Dukungan usapan layar sentuh di ponsel (Touch swipe)
        let touchStartX = 0;
        let touchEndX = 0;

        heroCarousel?.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
            stopAutoSlide();
        }, { passive: true });

        heroCarousel?.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            const diffX = touchStartX - touchEndX;
            if (Math.abs(diffX) > 40) {
                if (diffX > 0) {
                    goToSlide(currentSlide + 1); // Swipe kiri -> next
                } else {
                    goToSlide(currentSlide - 1); // Swipe kanan -> prev
                }
            }
            startAutoSlide();
        }, { passive: true });

        // Mulai auto slide 5 detik pertama
        startAutoSlide();
    }

    // Slider Kategori Produk Landing Page (Slide ke kanan & kiri)
    const catTrack = document.getElementById('category-slider-track');
    const catPrevBtn = document.getElementById('cat-prev-btn');
    const catNextBtn = document.getElementById('cat-next-btn');

    if (catTrack) {
        catPrevBtn?.addEventListener('click', () => {
            catTrack.scrollBy({ left: -340, behavior: 'smooth' });
        });
        catNextBtn?.addEventListener('click', () => {
            catTrack.scrollBy({ left: 340, behavior: 'smooth' });
        });
    }

    // Slider Ulasan / Testimoni Landing Page (Auto-slide + Tombol Manual + Swipe)
    const reviewTrack = document.getElementById('reviews-slider-track');
    const reviewPrevBtn = document.getElementById('review-prev-btn');
    const reviewNextBtn = document.getElementById('review-next-btn');
    const reviewDots = Array.from(document.querySelectorAll('[data-review-dot-index]'));
    const reviewContainer = document.getElementById('reviews-carousel-container');

    if (reviewTrack) {
        let reviewAutoTimer = null;
        const cardWidth = 350;

        const scrollReview = (direction) => {
            const maxScroll = reviewTrack.scrollWidth - reviewTrack.clientWidth;
            if (direction === 'next') {
                if (reviewTrack.scrollLeft >= maxScroll - 15) {
                    reviewTrack.scrollTo({ left: 0, behavior: 'smooth' });
                } else {
                    reviewTrack.scrollBy({ left: cardWidth, behavior: 'smooth' });
                }
            } else {
                if (reviewTrack.scrollLeft <= 15) {
                    reviewTrack.scrollTo({ left: maxScroll, behavior: 'smooth' });
                } else {
                    reviewTrack.scrollBy({ left: -cardWidth, behavior: 'smooth' });
                }
            }
        };

        const startReviewAuto = () => {
            stopReviewAuto();
            reviewAutoTimer = setInterval(() => scrollReview('next'), 4000);
        };

        const stopReviewAuto = () => {
            if (reviewAutoTimer) {
                clearInterval(reviewAutoTimer);
                reviewAutoTimer = null;
            }
        };

        reviewNextBtn?.addEventListener('click', () => {
            scrollReview('next');
            startReviewAuto();
        });
        reviewPrevBtn?.addEventListener('click', () => {
            scrollReview('prev');
            startReviewAuto();
        });

        reviewDots.forEach((dot, idx) => {
            dot.addEventListener('click', () => {
                reviewTrack.scrollTo({ left: idx * cardWidth, behavior: 'smooth' });
                startReviewAuto();
            });
        });

        reviewContainer?.addEventListener('mouseenter', stopReviewAuto);
        reviewContainer?.addEventListener('mouseleave', startReviewAuto);

        // Update dots saat scroll
        reviewTrack.addEventListener('scroll', () => {
            const activeIdx = Math.min(
                reviewDots.length - 1,
                Math.round(reviewTrack.scrollLeft / cardWidth)
            );
            reviewDots.forEach((dot, i) => {
                if (i === activeIdx) {
                    dot.className = 'h-2.5 w-7 rounded-full bg-[#593822] transition-all duration-300';
                } else {
                    dot.className = 'h-2.5 w-2.5 rounded-full border border-[#593822] bg-transparent transition-all duration-300 hover:bg-[#593822]/40';
                }
            });
        }, { passive: true });

        startReviewAuto();
    }

    // Navigasi Breadcrumb untuk beralih antar Card agar tidak panjang ke bawah
    function initCardBreadcrumbs() {
        document.querySelectorAll('[data-card-breadcrumbs]').forEach((nav) => {
            const container = nav.closest('.card-breadcrumb-scope') || nav.parentElement;
            if (!container) return;

            const tabButtons = nav.querySelectorAll('[data-card-tab]');
            const panels = container.querySelectorAll('[data-card-panel]');

            const activateTab = (tabName) => {
                tabButtons.forEach((btn) => {
                    const isActive = btn.getAttribute('data-card-tab') === tabName;
                    btn.classList.toggle('bg-[#593822]', isActive);
                    btn.classList.toggle('text-white', isActive);
                    btn.classList.toggle('shadow-xs', isActive);
                    btn.classList.toggle('text-[#593822]', !isActive);
                    btn.classList.toggle('hover:bg-[#f7ebd5]', !isActive);

                    const numBadge = btn.querySelector('.step-num');
                    if (numBadge) {
                        numBadge.className = `step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold ${isActive ? 'bg-white/20 text-white' : 'bg-[#e8decb] text-[#593822]'}`;
                    }
                });

                panels.forEach((panel) => {
                    const isMatch = panel.getAttribute('data-card-panel') === tabName;
                    if (isMatch) {
                        panel.classList.remove('hidden');
                    } else {
                        panel.classList.add('hidden');
                    }
                });
            };

            // Global helper untuk tombol navigasi di dalam card
            window.switchCardBreadcrumb = (targetName) => {
                activateTab(targetName);
            };

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const target = btn.getAttribute('data-card-tab');
                    activateTab(target);
                });
            });

            // Tentukan card awal berdasarkan attribute data-default-tab
            const initialTab = nav.getAttribute('data-default-tab') || tabButtons[0]?.getAttribute('data-card-tab');
            if (initialTab) {
                activateTab(initialTab);
            }
        });
    }

    initCardBreadcrumbs();

    // Aksi Tanpa Reload (AJAX): Keranjang, Notifikasi Pelanggan/Admin, Toggle Produk & Moderasi Ulasan
    const markCustomerNotifCardAsRead = (card) => {
        if (!card) return;
        const isPopover = !!card.closest('#customer-notif-popover');
        card.classList.remove('bg-[#f7ebd5]', 'hover:bg-[#efe2ce]', 'border-[#8f6743]');
        if (isPopover) {
            card.classList.add('bg-[#fcf3e3]/60', 'hover:bg-[#f7ebd5]');
        } else {
            card.classList.add('border-[#8f6743]/40', 'bg-white', 'hover:bg-[#fcf3e3]/60');
        }
        card.querySelectorAll('[data-notif-unread-dot]').forEach((dot) => dot.remove());
    };

    const syncCustomerUnreadBadges = (count) => {
        const unread = parseInt(count || 0, 10);
        document.querySelectorAll('[data-customer-notif-badge]').forEach((badge) => {
            badge.textContent = unread > 9 ? '9+' : String(unread);
            badge.classList.toggle('hidden', unread <= 0);
        });
        document.querySelectorAll('[data-notif-read-all-wrapper]').forEach((wrapper) => {
            wrapper.classList.toggle('hidden', unread <= 0);
        });
    };

    const syncAdminUnreadBadges = (count) => {
        const unread = parseInt(count || 0, 10);
        document.querySelectorAll('[data-admin-notif-badge]').forEach((badge) => {
            badge.textContent = String(unread);
            badge.classList.toggle('hidden', unread <= 0);
        });
        document.querySelectorAll('[data-admin-notif-read-all-wrapper]').forEach((wrapper) => {
            wrapper.classList.toggle('hidden', unread <= 0);
        });
        document.querySelectorAll('[data-admin-inbox-unread-count]').forEach((el) => {
            el.textContent = unread > 0 ? `(${unread})` : '';
        });
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        // Konfirmasi SweetAlert sebelum penghapusan
        if (form.dataset.swalConfirm && form.dataset.swalConfirmed !== '1') {
            event.preventDefault();
            const message = form.dataset.swalConfirm;
            const result = await Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Hapus',
                text: message,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#b91c1c',
                cancelButtonColor: '#593822',
                customClass: {
                    popup: 'rounded-2xl border border-[#d9c8b4] p-5',
                    title: 'font-serif text-lg font-bold text-[#593822]',
                    confirmButton: 'rounded-xl px-5 py-2 text-xs font-bold',
                    cancelButton: 'rounded-xl px-5 py-2 text-xs font-bold',
                },
            });
            if (result.isConfirmed) {
                form.dataset.swalConfirmed = '1';
                form.requestSubmit();
            }
            return;
        }

        // 1. Aksi Keranjang AJAX (+ Keranjang, -, +, Hapus, Hapus Terpilih, Catatan)
        if (form.matches('[data-ajax-cart-form]')) {
            if (event.submitter && event.submitter.name === 'buy_now' && event.submitter.value === '1') {
                return; // Biarkan "Beli Sekarang" navigasi normal ke /checkout
            }
            event.preventDefault();

            const submitBtn = event.submitter || form.querySelector('[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(form);
                if (document.getElementById('cart-page-content')) {
                    formData.append('include_cart_page', '1');
                }

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('error', data.message || 'Gagal memperbarui keranjang.');
                    }
                    return;
                }

                syncCartViewsFromPayload(data);

                if (data.open_drawer || form.dataset.openDrawerOnAdd === '1') {
                    toggleCartDrawer(true);
                }

                if (data.message && typeof window.showToast === 'function') {
                    window.showToast('success', data.message);
                }
            } catch (err) {
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Terjadi kendala saat memperbarui keranjang.');
                }
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
            return;
        }

        // 2. Tandai Semua Notifikasi Pelanggan Dibaca (Tanpa Reload / Tanpa Lompat Atas)
        if (form.matches('[data-ajax-notif-read-all]')) {
            event.preventDefault();
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(form),
                });
                const data = await response.json();
                if (!response.ok || !data.success) return;

                syncCustomerUnreadBadges(0);
                document.querySelectorAll('[data-notif-card]').forEach(markCustomerNotifCardAsRead);

                if (data.message && typeof window.showToast === 'function') {
                    window.showToast('success', data.message);
                }
            } catch (err) {
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Gagal menandai notifikasi dibaca.');
                }
            }
            return;
        }

        // 3. Tandai Satu Notifikasi Pelanggan Dibaca
        if (form.matches('[data-ajax-notif-read]')) {
            event.preventDefault();
            const notifId = form.dataset.notifId;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(form),
                });
                const data = await response.json();
                if (!response.ok || !data.success) return;

                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }

                syncCustomerUnreadBadges(data.unread_count);
                document.querySelectorAll(`[data-ajax-notif-read][data-notif-id="${notifId}"] [data-notif-card]`).forEach(markCustomerNotifCardAsRead);
            } catch (err) {
                form.submit();
            }
            return;
        }

        // 4. Tandai Semua Notifikasi Admin Dibaca Tanpa Reload
        if (form.matches('[data-ajax-admin-notif-read-all]')) {
            event.preventDefault();
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(form),
                });
                const data = await response.json();
                if (!response.ok || !data.success) return;

                syncAdminUnreadBadges(0);
                document.querySelectorAll('[data-admin-notif-card]').forEach((card) => {
                    card.classList.remove('border-[#b18950]', 'bg-[#fdfbf6]');
                    card.classList.add('border-[#e8dfd3]', 'bg-white');
                    card.querySelectorAll('[data-admin-notif-dot], [data-ajax-admin-read-one]').forEach((el) => el.remove());
                });

                if (data.message && typeof window.showToast === 'function') {
                    window.showToast('success', data.message);
                }
            } catch (err) {
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Gagal menandai inbox admin dibaca.');
                }
            }
            return;
        }

        // 5. Toggle Status / Visibilitas Produk Admin Tanpa Reload
        if (form.matches('[data-ajax-product-toggle]')) {
            event.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(form),
                });
                const data = await response.json();
                if (!response.ok || !data.success) return;

                if (btn) {
                    if (data.field === 'is_active') {
                        btn.textContent = data.is_active ? 'Tampil di Toko' : 'Disembunyikan';
                        btn.className = `rounded-full px-2.5 py-1 text-[10px] font-bold transition ${data.is_active ? 'bg-blue-50 text-blue-800 hover:bg-blue-100' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'}`;
                    } else {
                        btn.textContent = data.is_available ? 'Tersedia' : 'Stok Habis';
                        btn.className = `rounded-full px-2.5 py-1 text-[10px] font-bold transition ${data.is_available ? 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'bg-red-50 text-red-800 hover:bg-red-100'}`;
                    }
                }

                if (data.message && typeof window.showToast === 'function') {
                    window.showToast('success', data.message);
                }
            } catch (err) {
                if (typeof window.showToast === 'function') {
                    window.showToast('error', 'Gagal memperbarui status produk.');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
            return;
        }

        // 6. Seamless Container Swap untuk Aksi Moderasi / Halaman Tanpa Reload Penuh
        if (form.matches('[data-seamless-form]')) {
            event.preventDefault();
            const targetName = form.getAttribute('data-seamless-form');
            const submitBtn = event.submitter || form.querySelector('[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: new FormData(form),
                });
                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextContainer = doc.querySelector(`[data-seamless-container="${targetName}"]`);
                const currentContainer = document.querySelector(`[data-seamless-container="${targetName}"]`);

                if (nextContainer && currentContainer) {
                    currentContainer.innerHTML = nextContainer.innerHTML;
                }

                const ajaxToastEl = doc.getElementById('kelana-ajax-toast');
                if (ajaxToastEl?.dataset.toast && typeof window.Toast !== 'undefined') {
                    const payload = JSON.parse(ajaxToastEl.dataset.toast);
                    window.Toast.fire({
                        icon: payload.icon,
                        title: payload.title,
                        html: payload.html || undefined,
                        showCloseButton: true,
                        timer: payload.timer || 4500,
                    });
                }
            } catch (err) {
                form.submit();
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
            return;
        }

        // 7. Simpan posisi scroll untuk aksi form non-AJAX di halaman yang sama
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const skipScrollPaths = ['/masuk', '/daftar', '/keluar', '/checkout', '/admin/login', '/admin/logout'];
        const actionPath = (() => {
            try {
                return new URL(form.action, window.location.origin).pathname;
            } catch {
                return '';
            }
        })();

        if (method !== 'GET' && !skipScrollPaths.includes(actionPath)) {
            sessionStorage.setItem('kelana_preserve_scroll', JSON.stringify({
                path: window.location.pathname,
                y: window.scrollY,
                ts: Date.now(),
            }));
        }
    });

    // Klik "Tandai Dibaca" satu notifikasi admin tanpa reload
    document.addEventListener('click', async (event) => {
        const readLink = event.target.closest('[data-ajax-admin-read-one]');
        if (!readLink) return;

        event.preventDefault();
        try {
            const response = await fetch(readLink.href, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                },
            });
            const data = await response.json();
            if (!response.ok || !data.success) return;

            syncAdminUnreadBadges(data.unread_count);
            const card = readLink.closest('[data-admin-notif-card]');
            if (card) {
                card.classList.remove('border-[#b18950]', 'bg-[#fdfbf6]');
                card.classList.add('border-[#e8dfd3]', 'bg-white');
                card.querySelectorAll('[data-admin-notif-dot]').forEach((dot) => dot.remove());
            }
            readLink.remove();

            if (data.message && typeof window.showToast === 'function') {
                window.showToast('success', data.message);
            }
        } catch (err) {
            window.location.href = readLink.href;
        }
    });

    // Pulihkan posisi scroll jika kembali ke halaman yang sama pasca submit form, atau gulir ke anchor hash
    if (window.location.hash) {
        sessionStorage.removeItem('kelana_preserve_scroll');
        const targetEl = document.querySelector(window.location.hash);
        if (targetEl) {
            setTimeout(() => {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 80);
        }
    } else {
        try {
            const rawSaved = sessionStorage.getItem('kelana_preserve_scroll');
            sessionStorage.removeItem('kelana_preserve_scroll');
            if (rawSaved) {
                const saved = JSON.parse(rawSaved);
                const isFresh = Date.now() - (saved.ts || 0) < 8000;
                if (isFresh && saved.path === window.location.pathname && typeof saved.y === 'number' && saved.y > 0) {
                    window.scrollTo({ top: saved.y, behavior: 'instant' });
                }
            }
        } catch {
            // Abaikan apabila JSON/sessionStorage tidak valid
        }
    }
});
