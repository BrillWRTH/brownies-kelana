<?php

namespace App\Providers;

use App\Models\Cart;
use App\Models\StoreSetting;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('vendor.pagination.kelana');

        // Pastikan URL aset dan rute memakai HTTPS saat aplikasi berjalan di production
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Bagikan data pengaturan toko, keranjang aktif, dan notifikasi ke seluruh tampilan Blade (memoized per request)
        View::composer('*', function ($view): void {
            $request = request();
            $cacheKey = '_kelana_shared_view_data_'.(Auth::id() ?? 'guest').'_'.(session()->isStarted() ? session()->getId() : 'nosess');
            $sharedData = $request->attributes->get($cacheKey);

            if ($sharedData === null) {
                if (! Schema::hasTable('store_settings')) {
                    return;
                }

                $storeSetting = StoreSetting::current();
                $sharedCart = null;

                if (Schema::hasTable('carts') && Schema::hasTable('cart_items')) {
                    if (Auth::check()) {
                        $sharedCart = Cart::query()
                            ->with(['items.product.images', 'items.variant'])
                            ->where('user_id', Auth::id())
                            ->first();
                    } elseif (session()->isStarted()) {
                        $sharedCart = Cart::query()
                            ->with(['items.product.images', 'items.variant'])
                            ->where('session_id', session()->getId())
                            ->first();
                    }
                }

                $customerNotifications = collect();
                $customerUnreadCount = 0;
                $adminUnreadCount = 0;
                $latestAdminNotification = null;

                if (Schema::hasTable('user_notifications') && Auth::check()) {
                    $currentUser = Auth::user();
                    if ($currentUser->isAdmin()) {
                        $adminUnreadQuery = UserNotification::query()
                            ->where('audience', 'admin')
                            ->whereNull('read_at');

                        $adminUnreadCount = (clone $adminUnreadQuery)->count();
                        $latestAdminNotification = (clone $adminUnreadQuery)->latest()->first();
                    } else {
                        $customerNotifications = UserNotification::query()
                            ->where('audience', 'customer')
                            ->where('user_id', $currentUser->id)
                            ->latest()
                            ->take(4)
                            ->get();

                        $customerUnreadCount = UserNotification::query()
                            ->where('audience', 'customer')
                            ->where('user_id', $currentUser->id)
                            ->whereNull('read_at')
                            ->count();
                    }
                }

                $sharedData = [
                    'sharedStoreSetting' => $storeSetting,
                    'sharedCart' => $sharedCart,
                    'sharedCustomerNotifications' => $customerNotifications,
                    'sharedCustomerUnreadCount' => $customerUnreadCount,
                    'sharedAdminUnreadCount' => $adminUnreadCount,
                    'sharedLatestAdminNotification' => $latestAdminNotification,
                ];

                $request->attributes->set($cacheKey, $sharedData);
            }

            $view->with($sharedData);
        });
    }
}
