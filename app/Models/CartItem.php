<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cart_id
 * @property int $product_id
 * @property int|null $product_variant_id
 * @property int $quantity
 * @property string|null $custom_note
 * @property bool $is_selected
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cart $cart
 * @property-read Product|null $product
 * @property-read ProductVariant|null $variant
 *
 * @mixin Builder<CartItem>
 */
class CartItem extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'quantity',
        'custom_note',
        'is_selected',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'is_selected' => 'boolean',
        ];
    }

    /**
     * Memeriksa apakah produk dan varian pada item keranjang ini masih aktif dan tersedia.
     */
    public function isAvailable(): bool
    {
        $this->loadMissing(['product', 'variant']);

        return (bool) (
            $this->product
            && $this->product->is_active
            && $this->product->is_available
            && (! $this->product_variant_id || ($this->variant && $this->variant->product_id === $this->product_id && $this->variant->is_available))
        );
    }

    /**
     * Relasi ke keranjang induk.
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * Relasi ke data produk.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi ke varian produk yang dipilih.
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Mengambil harga satuan berdasarkan varian atau harga dasar produk.
     */
    public function unitPrice(): int
    {
        if ($this->variant) {
            return (int) $this->variant->price;
        }

        return (int) ($this->product?->base_price ?? 0);
    }

    /**
     * Menghitung subtotal harga untuk baris item ini.
     */
    public function lineSubtotal(): int
    {
        return $this->unitPrice() * (int) $this->quantity;
    }
}
