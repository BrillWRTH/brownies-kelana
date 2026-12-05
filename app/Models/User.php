<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $customer_code
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $secondary_phone
 * @property string|null $saved_address
 * @property string|null $saved_address_detail
 * @property string|null $saved_maps_url
 * @property float|null $saved_latitude
 * @property float|null $saved_longitude
 * @property string $role
 * @property bool $is_active
 * @property string|null $deactivated_reason
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cart|null $cart
 * @property-read Collection<int, Order> $orders
 * @property-read Collection<int, UserAddress> $addresses
 * @property-read Collection<int, Review> $reviews
 * @property-read Collection<int, UserNotification> $customerNotifications
 *
 * @mixin Builder<User>
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_code',
        'name',
        'email',
        'phone',
        'secondary_phone',
        'saved_address',
        'saved_address_detail',
        'saved_maps_url',
        'saved_latitude',
        'saved_longitude',
        'role',
        'is_active',
        'deactivated_reason',
        'deactivated_at',
        'email_verified_at',
        'password',
    ];

    /**
     * Kolom yang disembunyikan saat serialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'is_active' => 'boolean',
            'saved_latitude' => 'float',
            'saved_longitude' => 'float',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke keranjang aktif milik pelanggan.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Relasi ke seluruh pesanan milik pelanggan.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    /**
     * Relasi ke seluruh alamat tersimpan milik pelanggan.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class)->latest();
    }

    /**
     * Relasi ke seluruh ulasan yang dibuat pelanggan.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /**
     * Relasi ke notifikasi dashboard milik pelanggan.
     */
    public function customerNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class)
            ->where('audience', 'customer')
            ->latest();
    }

    /**
     * Mengirim notifikasi verifikasi email melalui antrean.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Mengirim notifikasi atur ulang kata sandi melalui antrean.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Memeriksa apakah pengguna memiliki role admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Menormalkan format nomor telepon untuk pencocokan WhatsApp dan akun.
     */
    public static function normalizePhoneNumber(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }
}
