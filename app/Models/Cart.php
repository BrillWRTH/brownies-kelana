<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $session_id
 * @property string|null $order_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $items_count
 * @property-read User|null $user
 * @property-read Collection<int, CartItem> $items
 *
 * @mixin Builder<Cart>
 */
class Cart extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'session_id',
        'order_note',
    ];

    /**
     * Relasi ke pengguna pemilik keranjang.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke item-item produk di keranjang.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    /**
     * Menghitung total kuantitas seluruh item di keranjang.
     */
    public function totalQuantity(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /**
     * Mengambil koleksi item keranjang yang dicentang / dipilih untuk checkout.
     *
     * @return Collection<int, CartItem>
     */
    public function selectedItems(): Collection
    {
        return $this->items
            ->filter(fn (CartItem $item): bool => (bool) $item->is_selected)
            ->values();
    }

    /**
     * Menghitung total kuantitas item keranjang yang dipilih untuk checkout.
     */
    public function selectedQuantity(): int
    {
        return (int) $this->selectedItems()->sum('quantity');
    }

    /**
     * Menghitung subtotal harga seluruh item di keranjang.
     */
    public function subtotalAmount(): int
    {
        return (int) $this->items->sum(fn (CartItem $item): int => $item->lineSubtotal());
    }

    /**
     * Menghitung subtotal harga hanya untuk item keranjang yang dipilih.
     */
    public function selectedSubtotalAmount(): int
    {
        return (int) $this->selectedItems()->sum(fn (CartItem $item): int => $item->lineSubtotal());
    }
}
