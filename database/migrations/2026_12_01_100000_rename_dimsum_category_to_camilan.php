<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mengubah nama kategori "Dimsum" menjadi "Camilan" agar lebih sesuai dengan variasi menu.
     */
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $camilanExists = DB::table('categories')->where('slug', 'camilan')->exists();
        if (! $camilanExists) {
            DB::table('categories')
                ->where('slug', 'dimsum')
                ->orWhere('name', 'Dimsum')
                ->update([
                    'name' => 'Camilan',
                    'slug' => 'camilan',
                    'description' => 'Aneka camilan gurih & manis pilihan serta jajanan K3Mart.',
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Mengembalikan nama kategori "Camilan" ke "Dimsum".
     */
    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $dimsumExists = DB::table('categories')->where('slug', 'dimsum')->exists();
        if (! $dimsumExists) {
            DB::table('categories')
                ->where('slug', 'camilan')
                ->update([
                    'name' => 'Dimsum',
                    'slug' => 'dimsum',
                    'description' => 'Sajian gurih pilihan dan jajanan K3Mart.',
                    'updated_at' => now(),
                ]);
        }
    }
};
