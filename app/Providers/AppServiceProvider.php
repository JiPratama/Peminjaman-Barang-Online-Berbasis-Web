<?php

namespace App\Providers;

use App\Models\Peminjaman;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('Layout.navbar-admin', function ($view): void {
            if (!Schema::hasTable('peminjaman')) {
                $view->with([
                    'adminPendingCount' => 0,
                    'adminOverdueCount' => 0,
                ]);

                return;
            }

            $today = now()->toDateString();

            $adminPendingCount = Peminjaman::where('status', 'Menunggu')->count();
            $adminOverdueCount = Peminjaman::query()
                ->where(function ($query) use ($today): void {
                    $query->where('status', 'Terlambat')
                        ->orWhere(function ($subQuery) use ($today): void {
                            $subQuery->whereIn('status', ['Disetujui', 'Dipinjam'])
                                ->whereDate('tanggal_kembali_rencana', '<', $today);
                        });
                })
                ->count();

            $view->with(compact('adminPendingCount', 'adminOverdueCount'));
        });
    }
}
