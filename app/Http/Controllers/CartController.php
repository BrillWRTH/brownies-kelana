<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Menampilkan halaman penuh keranjang belanja beserta ringkasan dan catatan pesanan.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'Akun admin tidak memiliki akses untuk berbelanja.');
        }

        // 1. Ambil atau buat keranjang sesuai pengguna login atau session tamu
        $cart = $this->resolveCurrentCart($request);
        $cart->load(['items.product.images', 'items.variant']);

        // 2. Ambil produk rekomendasi pelengkap katalog
        $recommendedProducts = Product::query()
            ->with(['variants', 'images'])
            ->where('is_active', true)
            ->where('is_available', true)
            ->where('is_k3mart', false)
            ->take(4)
            ->get();

        return view('cart.index', compact('cart', 'recommendedProducts'));
    }

    /**
     * Menambahkan produk dan varian yang dipilih ke keranjang belanja.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Akun admin tidak memiliki akses untuk berbelanja.'], 403);
            }

            return redirect()->route('admin.dashboard')->with('error', 'Akun admin tidak memiliki akses untuk berbelanja.');
        }

        // 1. Validasi data input produk, varian, kuantitas, dan catatan khusus
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'custom_note' => ['nullable', 'string', 'max:100'],
            'buy_now' => ['nullable', 'boolean'],
        ], [
            'quantity.min' => 'Jumlah minimal adalah 1 kotak.',
            'quantity.max' => 'Jumlah maksimal per item adalah 50 kotak.',
        ]);

        // 2. Pastikan produk aktif dan tersedia untuk dipesan
        $product = Product::query()->with('variants')->findOrFail($validated['product_id']);
        if (! $product->is_active || ! $product->is_available) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Maaf, produk ini sedang habis atau tidak tersedia.'], 422);
            }

            return back()->with('error', 'Maaf, produk ini sedang habis atau tidak tersedia.');
        }

        // 3. Validasi varian produk harus milik produk terkait dan berstatus tersedia
        $variant = null;
        if (! empty($validated['product_variant_id'])) {
            $variant = $product->variants->firstWhere('id', (int) $validated['product_variant_id']);
            if (! $variant || ! $variant->is_available) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Varian produk yang dipilih sedang habis atau tidak tersedia.'], 422);
                }

                return back()->with('error', 'Varian produk yang dipilih sedang habis atau tidak tersedia.');
            }
        } elseif ($product->variants->isNotEmpty()) {
            $variant = $product->variants->firstWhere('is_available', true);
            if (! $variant) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Semua varian untuk produk ini sedang habis.'], 422);
                }

                return back()->with('error', 'Semua varian untuk produk ini sedang habis.');
            }
        }
        $variantId = $variant?->id;

        // 4. Batasi panjang tulisan khusus sesuai pengaturan produk
        $customNote = trim((string) ($validated['custom_note'] ?? ''));
        if ($product->allows_custom_note && $customNote !== '') {
            $customNote = mb_substr($customNote, 0, $product->custom_note_max_chars ?: 30);
        } else {
            $customNote = null;
        }

        // 5. Ambil keranjang aktif dan tambahkan atau perbarui jumlah item
        $cart = $this->resolveCurrentCart($request);
        $quantity = (int) ($validated['quantity'] ?? 1);
        $isBuyNow = $request->boolean('buy_now');

        if ($isBuyNow) {
            CartItem::query()
                ->where('cart_id', $cart->id)
                ->update(['is_selected' => false]);
        }

        $existingItem = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variantId)
            ->where('custom_note', $customNote)
            ->first();

        if ($existingItem) {
            $existingItem->update([
                'quantity' => min(50, $existingItem->quantity + $quantity),
                'is_selected' => true,
            ]);
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variantId,
                'quantity' => $quantity,
                'custom_note' => $customNote,
                'is_selected' => true,
            ]);
        }

        // 6. Jika pengguna klik Beli Sekarang, langsung arahkan ke checkout atau login
        if ($isBuyNow) {
            if (! Auth::check()) {
                return redirect()->route('login')
                    ->with('error', 'Silakan masuk terlebih dahulu untuk melanjutkan ke halaman checkout.');
            }

            return redirect()->route('checkout.index');
        }

        $successMsg = $product->name.' berhasil ditambahkan ke keranjang.';
        if ($request->expectsJson()) {
            return $this->cartAjaxResponse($cart, $successMsg, $request, ['open_drawer' => false]);
        }

        return back()
            ->with('success', $successMsg);
    }

    /**
     * Memperbarui jumlah item di dalam keranjang belanja.
     */
    public function update(Request $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        // 1. Validasi kepemilikan item keranjang pengguna saat ini
        $cart = $this->resolveCurrentCart($request);
        if ($cartItem->cart_id !== $cart->id) {
            abort(403);
        }

        // 2. Validasi perubahan kuantitas atau aksi tambah/kurang
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ], [
            'quantity.max' => 'Jumlah maksimal per item adalah 50 kotak.',
        ]);

        // 3. Hapus item apabila kuantitas bernilai 0, atau simpan jumlah baru jika masih tersedia
        if ((int) $validated['quantity'] === 0) {
            $cartItem->delete();

            if ($request->expectsJson()) {
                return $this->cartAjaxResponse($cart, 'Item dihapus dari keranjang.', $request);
            }

            $redirect = back()->with('success', 'Item dihapus dari keranjang.');
            if ($request->boolean('from_drawer')) {
                $redirect->with('open_cart_drawer', true);
            }

            return $redirect;
        }

        if (! $cartItem->isAvailable()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk atau varian pada item ini sedang habis/nonaktif. Silakan hapus item dari keranjang.',
                ], 422);
            }

            $redirect = back()->with('error', 'Produk atau varian pada item ini sedang habis/nonaktif. Silakan hapus item dari keranjang.');
            if ($request->boolean('from_drawer')) {
                $redirect->with('open_cart_drawer', true);
            }

            return $redirect;
        }

        $cartItem->update([
            'quantity' => (int) $validated['quantity'],
        ]);

        if ($request->expectsJson()) {
            return $this->cartAjaxResponse($cart, 'Jumlah item keranjang diperbarui.', $request);
        }

        $redirect = back()->with('success', 'Jumlah item keranjang diperbarui.');
        if ($request->boolean('from_drawer')) {
            $redirect->with('open_cart_drawer', true);
        }

        return $redirect;
    }

    /**
     * Mengubah status pilih (centang) satu item di dalam keranjang untuk checkout selektif.
     */
    public function toggleSelect(Request $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        $cart = $this->resolveCurrentCart($request);
        if ($cartItem->cart_id !== $cart->id) {
            abort(403);
        }

        $validated = $request->validate([
            'is_selected' => ['required', 'boolean'],
        ]);

        $wantSelected = $request->boolean('is_selected');

        if ($wantSelected && ! $cartItem->isAvailable()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk atau varian ini sedang habis sehingga tidak dapat dipilih untuk checkout.',
                ], 422);
            }

            return back()->with('error', 'Produk atau varian ini sedang habis sehingga tidak dapat dipilih.');
        }

        $cartItem->update([
            'is_selected' => $wantSelected,
        ]);

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                ['success' => true],
                $this->buildCartSelectionSummary($cart)
            ));
        }

        $redirect = back();
        if ($request->boolean('from_drawer')) {
            $redirect->with('open_cart_drawer', true);
        }

        return $redirect;
    }

    /**
     * Memilih atau membatalkan pilihan seluruh item yang tersedia di keranjang.
     */
    public function selectAll(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'is_selected' => ['required', 'boolean'],
        ]);

        $cart = $this->resolveCurrentCart($request);
        $cart->load(['items.product', 'items.variant']);
        $wantSelected = $request->boolean('is_selected');
        $skippedUnavailable = 0;

        foreach ($cart->items as $item) {
            if ($wantSelected) {
                if ($item->isAvailable()) {
                    $item->update(['is_selected' => true]);
                } else {
                    if ($item->is_selected) {
                        $item->update(['is_selected' => false]);
                    }
                    $skippedUnavailable++;
                }
            } else {
                $item->update(['is_selected' => false]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                [
                    'success' => true,
                    'skipped_unavailable' => $skippedUnavailable,
                ],
                $this->buildCartSelectionSummary($cart)
            ));
        }

        $redirect = back();
        if ($request->boolean('from_drawer')) {
            $redirect->with('open_cart_drawer', true);
        }

        return $redirect;
    }

    /**
     * Menghapus seluruh item yang sedang dicentang dari keranjang belanja.
     */
    public function destroySelected(Request $request): JsonResponse|RedirectResponse
    {
        $cart = $this->resolveCurrentCart($request);
        $deletedCount = $cart->items()->where('is_selected', true)->delete();
        $message = $deletedCount > 0
            ? $deletedCount.' produk terpilih berhasil dihapus dari keranjang.'
            : 'Tidak ada produk terpilih yang dihapus.';

        if ($request->expectsJson()) {
            return $this->cartAjaxResponse($cart, $message, $request, [
                'deleted_count' => $deletedCount,
            ]);
        }

        $redirect = back()->with($deletedCount > 0 ? 'success' : 'error', $message);
        if ($request->boolean('from_drawer')) {
            $redirect->with('open_cart_drawer', true);
        }

        return $redirect;
    }

    /**
     * Menyimpan catatan pesanan keseluruhan di halaman keranjang.
     */
    public function updateNote(Request $request): JsonResponse|RedirectResponse
    {
        // 1. Validasi isi catatan pesanan pelanggan
        $validated = $request->validate([
            'order_note' => ['nullable', 'string', 'max:500'],
        ]);

        // 2. Simpan catatan ke data keranjang aktif
        $cart = $this->resolveCurrentCart($request);
        $cart->update([
            'order_note' => trim((string) ($validated['order_note'] ?? '')) ?: null,
        ]);

        if ($request->expectsJson()) {
            return $this->cartAjaxResponse($cart, 'Catatan pesanan disimpan.', $request);
        }

        return back()->with('success', 'Catatan pesanan disimpan.');
    }

    /**
     * Menghapus satu item dari keranjang belanja.
     */
    public function destroy(Request $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        // 1. Pastikan item milik keranjang pengguna saat ini
        $cart = $this->resolveCurrentCart($request);
        if ($cartItem->cart_id !== $cart->id) {
            abort(403);
        }

        // 2. Hapus item dari database dan kembali dengan notifikasi
        $cartItem->delete();

        if ($request->expectsJson()) {
            return $this->cartAjaxResponse($cart, 'Produk berhasil dihapus dari keranjang.', $request);
        }

        $redirect = back()->with('success', 'Produk berhasil dihapus dari keranjang.');
        if ($request->boolean('from_drawer')) {
            $redirect->with('open_cart_drawer', true);
        }

        return $redirect;
    }

    /**
     * Menghasilkan respons JSON beserta potongan HTML drawer dan halaman keranjang untuk update tanpa reload.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function cartAjaxResponse(Cart $cart, string $message, Request $request, array $extra = []): JsonResponse
    {
        $summary = $this->buildCartSelectionSummary($cart);

        $payload = array_merge([
            'success' => true,
            'message' => $message,
            'drawer_html' => view('partials.cart-drawer-body', ['cart' => $cart])->render(),
        ], $summary, $extra);

        if ($request->boolean('include_cart_page')) {
            $payload['cart_page_html'] = view('cart.partials.cart-content', ['cart' => $cart])->render();
        }

        return response()->json($payload);
    }

    /**
     * Menyusun ringkasan kondisi seleksi keranjang terbaru untuk sinkronisasi AJAX UI.
     *
     * @return array<string, mixed>
     */
    protected function buildCartSelectionSummary(Cart $cart): array
    {
        $cart->load(['items.product.images', 'items.variant']);
        $selectedItems = $cart->selectedItems();
        $availableItems = $cart->items->filter(fn (CartItem $item): bool => $item->isAvailable());

        return [
            'total_items_count' => $cart->items->count(),
            'total_quantity' => $cart->totalQuantity(),
            'selected_items_count' => $selectedItems->count(),
            'unselected_items_count' => $cart->items->where('is_selected', false)->count(),
            'selected_quantity' => $cart->selectedQuantity(),
            'selected_subtotal' => $cart->selectedSubtotalAmount(),
            'all_available_selected' => $availableItems->isNotEmpty()
                && $availableItems->every(fn (CartItem $item): bool => (bool) $item->is_selected),
            'items' => $cart->items->map(fn (CartItem $item): array => [
                'id' => $item->id,
                'name' => $item->product?->name ?? 'Produk',
                'variant_name' => $item->variant?->name ?? 'Reguler',
                'custom_note' => $item->custom_note,
                'quantity' => (int) $item->quantity,
                'unit_price' => $item->unitPrice(),
                'line_subtotal' => $item->lineSubtotal(),
                'is_selected' => (bool) $item->is_selected,
                'is_available' => $item->isAvailable(),
            ])->values()->all(),
        ];
    }

    /**
     * Mengambil atau membuat record keranjang untuk user login maupun session tamu.
     */
    protected function resolveCurrentCart(Request $request): Cart
    {
        if (Auth::check()) {
            return Cart::query()->firstOrCreate([
                'user_id' => Auth::id(),
            ]);
        }

        return Cart::query()->firstOrCreate([
            'session_id' => $request->session()->getId(),
        ]);
    }
}
