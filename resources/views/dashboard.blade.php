<?php

use App\Models\Order;
use App\Models\Product;

$todayOrders = Order::whereDate('created_at', today())->where('order_status', 'success')->count();
$todayRevenue = Order::whereDate('created_at', today())->where('order_status', 'success')->sum('final_price');
$pendingOnlineOrders = Order::where('type', 'online')->where('order_status', 'waiting')->count();
$lowStockProducts = Product::where('is_active', true)->where('stock', '<', 5)->count();
$totalProducts = Product::where('is_active', true)->count();
$totalRevenueThisMonth = Order::whereMonth('created_at', now()->month)->where('order_status', 'success')->sum('final_price');
?>

<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div>
            <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
                {{ __('Dashboard') }}
            </p>
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div class="rounded-[8px] bg-surface-soft p-6">
                <div class="text-[24px] font-[700] leading-[1.45] text-ink">{{ $todayOrders }}</div>
                <div class="mt-1 text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                    {{ __('Pesanan Hari Ini') }}
                </div>
            </div>
            <div class="rounded-[8px] bg-surface-soft p-6">
                <div class="text-[24px] font-[700] leading-[1.45] text-ink">
                    Rp {{ number_format($todayRevenue) }}
                </div>
                <div class="mt-1 text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                    {{ __('Pendapatan Hari Ini') }}
                </div>
            </div>
            <div class="rounded-[8px] bg-surface-soft p-6">
                <div class="text-[24px] font-[700] leading-[1.45] text-ink">{{ $pendingOnlineOrders }}</div>
                <div class="mt-1 text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                    {{ __('Pesanan Online Menunggu') }}
                </div>
            </div>
            <div class="rounded-[8px] bg-surface-soft p-6">
                <div class="text-[24px] font-[700] leading-[1.45] text-ink">{{ $lowStockProducts }}</div>
                <div class="mt-1 text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                    {{ __('Produk Stok Rendah') }}
                </div>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-[24px] border border-hairline bg-canvas p-6">
                <h2 class="text-[24px] font-[700] leading-[1.45] text-ink">
                    {{ __('Ringkasan Bulan Ini') }}
                </h2>
                <div class="mt-4 space-y-3">
                    <div class="flex justify-between">
                        <span class="text-[18px] font-[320] leading-[1.45] tracking-[-0.26px] text-ink">
                            {{ __('Pendapatan') }}
                        </span>
                        <span class="text-[18px] font-[480] leading-[1.40] tracking-[-0.10px] text-ink">
                            Rp {{ number_format($totalRevenueThisMonth) }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[18px] font-[320] leading-[1.45] tracking-[-0.26px] text-ink">
                            {{ __('Total Produk Aktif') }}
                        </span>
                        <span class="text-[18px] font-[480] leading-[1.40] tracking-[-0.10px] text-ink">
                            {{ $totalProducts }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[18px] font-[320] leading-[1.45] tracking-[-0.26px] text-ink">
                            {{ __('Stok Rendah') }}
                        </span>
                        <span class="text-[18px] font-[480] leading-[1.40] tracking-[-0.10px] text-ink">
                            {{ $lowStockProducts }} produk
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-layouts::app>
