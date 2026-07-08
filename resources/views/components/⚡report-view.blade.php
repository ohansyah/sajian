<?php

use App\Models\Order;
use Illuminate\Support\Carbon;
use Livewire\Component;

new class extends Component {
    public string $dateFrom = '';
    public string $dateTo = '';
    public array $summary = [];

    public function mount(): void
    {
        $this->dateFrom = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = Carbon::now()->endOfMonth()->format('Y-m-d');
        $this->loadReport();
    }

    public function updated($property): void
    {
        if (in_array($property, ['dateFrom', 'dateTo'])) {
            $this->validate([
                'dateFrom' => 'required|date_format:Y-m-d',
                'dateTo' => 'required|date_format:Y-m-d|after_or_equal:dateFrom',
            ]);
            $this->loadReport();
        }
    }

    public function loadReport(): void
    {
        $from = Carbon::parse($this->dateFrom)->startOfDay();
        $to = Carbon::parse($this->dateTo)->endOfDay();

        $orders = Order::whereBetween('created_at', [$from, $to])
            ->where('order_status', 'success')
            ->get();

        $this->summary = [
            'total_orders' => $orders->count(),
            'onsite_orders' => $orders->where('type', 'onsite')->count(),
            'online_orders' => $orders->where('type', 'online')->count(),
            'total_revenue' => $orders->sum('final_price'),
            'total_discount' => $orders->sum('discount'),
            'net_revenue' => $orders->sum('initial_price') - $orders->sum('discount'),
            'total_cogs' => $orders->sum(function ($order) {
                return $order->orderDetails->sum(fn($d) => $d->cogs * $d->qty);
            }),
            'total_profit' => $orders->sum(fn($o) => $o->final_price) - $orders->sum(function ($order) {
                return $order->orderDetails->sum(fn($d) => $d->cogs * $d->qty);
            }),
            'total_customers' => $orders->groupBy('customer_id')->count(),
        ];
    }

    public function getTopProductsProperty()
    {
        $from = Carbon::parse($this->dateFrom)->startOfDay();
        $to = Carbon::parse($this->dateTo)->endOfDay();

        return \App\Models\OrderDetail::query()
            ->whereHas('order', fn($q) => $q->whereBetween('created_at', [$from, $to])->where('order_status', 'success'))
            ->with('product')
            ->selectRaw('product_id, sum(qty) as total_qty, sum(subtotal) as total_sales')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();
    }
}; ?>

<div>
    <div class="mb-6">
        <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
            {{ __('Laporan') }}
        </p>
        <flux:subheading>Ringkasan penjualan dan laba</flux:subheading>
    </div>

    <div class="mb-6 flex flex-wrap items-end gap-4">
        <flux:input type="date" wire:model.live="dateFrom" label="Dari Tanggal" />
        <flux:input type="date" wire:model.live="dateTo" label="Sampai Tanggal" />
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="rounded-[8px] bg-surface-soft p-4">
            <div class="text-[24px] font-[700] leading-[1.45] text-ink">{{ $summary['total_orders'] ?? 0 }}</div>
            <div class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                {{ __('Total Pesanan') }}
            </div>
            <div class="mt-1 text-xs text-ink/60">
                {{ $summary['onsite_orders'] ?? 0 }} onsite / {{ $summary['online_orders'] ?? 0 }} online
            </div>
        </div>

        <div class="rounded-[8px] bg-surface-soft p-4">
            <div class="text-[24px] font-[700] leading-[1.45] text-ink">
                Rp {{ number_format($summary['total_revenue'] ?? 0) }}
            </div>
            <div class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                {{ __('Total Pendapatan') }}
            </div>
            <div class="mt-1 text-xs text-ink/60">
                Diskon: Rp {{ number_format($summary['total_discount'] ?? 0) }}
            </div>
        </div>

        <div class="rounded-[8px] bg-surface-soft p-4">
            <div class="text-[24px] font-[700] leading-[1.45] text-ink">
                Rp {{ number_format($summary['total_profit'] ?? 0) }}
            </div>
            <div class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                {{ __('Total Laba') }}
            </div>
            <div class="mt-1 text-xs text-ink/60">
                Modal: Rp {{ number_format($summary['total_cogs'] ?? 0) }}
            </div>
        </div>

        <div class="rounded-[8px] bg-surface-soft p-4">
            <div class="text-[24px] font-[700] leading-[1.45] text-ink">{{ $summary['total_customers'] ?? 0 }}</div>
            <div class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                {{ __('Pelanggan Unik') }}
            </div>
        </div>
    </div>

    <div class="rounded-[24px] border border-hairline">
        <div class="border-b border-hairline bg-canvas p-4">
            <flux:heading size="base">Produk Terlaris</flux:heading>
        </div>
        <table class="w-full">
            <thead>
                <tr class="border-b border-hairline">
                    <th class="p-3 text-left text-sm font-[480] text-ink">#</th>
                    <th class="p-3 text-left text-sm font-[480] text-ink">Produk</th>
                    <th class="p-3 text-right text-sm font-[480] text-ink">Terjual</th>
                    <th class="p-3 text-right text-sm font-[480] text-ink">Total Penjualan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft">
                @forelse ($this->topProducts as $i => $tp)
                    <tr>
                        <td class="p-3 text-sm text-ink">{{ $i + 1 }}</td>
                        <td class="p-3 text-sm font-[480] text-ink">{{ $tp->product->name ?? '?' }}</td>
                        <td class="p-3 text-right text-sm text-ink">{{ $tp->total_qty }}</td>
                        <td class="p-3 text-right text-sm text-ink">Rp {{ number_format($tp->total_sales) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-6 text-center text-ink/60">Belum ada data penjualan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
