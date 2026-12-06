<?php

use App\Models\Order;
use App\Models\UserNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:expire-unpaid', function (): void {
    // 1. Cari seluruh pesanan belum dibayar yang sudah melewati batas waktu
    $overdueOrders = Order::query()
        ->where('order_status', 'menunggu_pembayaran')
        ->where('payment_status', 'belum_dibayar')
        ->whereNotNull('payment_deadline_at')
        ->where('payment_deadline_at', '<', now())
        ->get();

    // 2. Tutup tiap pesanan yang melewati deadline secara atomik
    $closedCount = 0;
    foreach ($overdueOrders as $overdueOrder) {
        if ($overdueOrder->expireIfPastDeadline()) {
            $closedCount++;
        }
    }

    $this->info('Pesanan kedaluwarsa ditutup otomatis: '.$closedCount);
})->purpose('Menutup otomatis pesanan yang melewati batas waktu pembayaran');

Artisan::command('orders:send-reminders', function (): void {
    // Cari pesanan yang belum dibayar dengan deadline tersisa <= 15 menit
    $ordersNeedingReminder = Order::query()
        ->where('order_status', 'menunggu_pembayaran')
        ->where('payment_status', 'belum_dibayar')
        ->whereNotNull('payment_deadline_at')
        ->where('payment_deadline_at', '>', now())
        ->where('payment_deadline_at', '<=', now()->addMinutes(15))
        ->get();

    $sentCount = 0;
    foreach ($ordersNeedingReminder as $order) {
        $cacheKey = "payment_reminder_sent_{$order->id}";
        if (Cache::has($cacheKey)) {
            continue;
        }

        if ($order->user_id) {
            UserNotification::create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'audience' => 'customer',
                'category' => 'pesanan',
                'channel' => 'dashboard',
                'title' => 'Pengingat Batas Waktu Pembayaran',
                'message' => "Pesanan {$order->order_number} akan kedaluwarsa dalam kurun waktu kurang dari 15 menit. Segera selesaikan pembayaran Anda.",
                'delivery_status' => 'terkirim',
                'action_url' => route('payments.show', $order->id),
            ]);
        }

        Cache::put($cacheKey, true, now()->addHours(2));
        $sentCount++;
    }

    $this->info("Pengingat pembayaran terkirim: {$sentCount}");
})->purpose('Mengirim notifikasi pengingat pembayaran pesanan yang mendekati deadline');

Artisan::command('db:backup', function (): void {
    $backupDir = storage_path('app/backups');
    if (! file_exists($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    $filename = 'backup-'.now()->format('Y-m-d_H-i-s').'.sql';
    $filePath = $backupDir.'/'.$filename;

    $dbConfig = config('database.connections.mysql');
    $host = $dbConfig['host'] ?? '127.0.0.1';
    $port = $dbConfig['port'] ?? '3306';
    $user = $dbConfig['username'] ?? 'root';
    $pass = $dbConfig['password'] ?? '';
    $name = $dbConfig['database'] ?? 'brownies_kelana';

    $passArg = $pass ? "-p\"{$pass}\"" : '';
    $cmd = "mysqldump --host={$host} --port={$port} --user={$user} {$passArg} {$name} > \"{$filePath}\"";

    exec($cmd, $output, $returnVar);

    if ($returnVar === 0 && file_exists($filePath) && filesize($filePath) > 0) {
        $this->info("Backup database berhasil dibuat: {$filename}");
    } else {
        $this->error('Backup database via mysqldump gagal.');
    }
})->purpose('Membuat cadangan berkala basis data MySQL');

Schedule::command('orders:expire-unpaid')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('orders:send-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('db:backup')
    ->dailyAt('02:00')
    ->withoutOverlapping();
