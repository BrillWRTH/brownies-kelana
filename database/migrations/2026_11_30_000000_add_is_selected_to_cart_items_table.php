<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom status seleksi item untuk checkout selektif di keranjang belanja.
     */
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->boolean('is_selected')->default(true)->after('custom_note');
        });
    }

    /**
     * Menghapus kolom status seleksi item dari tabel cart_items.
     */
    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropColumn('is_selected');
        });
    }
};
