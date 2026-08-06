<?php

use App\Models\Order;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $filterType = 'all';
    public ?Order $showOrder = null;

    public function mount(): void
    {
        $type = request()->query('type');

        if (in_array($type, ['all', 'online', 'onsite'], true)) {
            $this->filterType = $type;
        }
    }

    public function getOrdersProperty()
    {
        $search = str_replace(['%', '_'], ['\%', '\_'], $this->search);

        return Order::with(['customer', 'orderDetails.product', 'user'])
            ->when($this->filterType !== 'all', fn($q) => $q->where('type', $this->filterType))
            ->when($this->search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice', 'ilike',"%{$search}%")
                        ->orWhereHas('customer', fn($q) => $q->where('name', 'ilike',"%{$search}%"))
                        ->orWhereHas('customer', fn($q) => $q->where('phone', 'ilike',"%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20);
    }

    public function showDetail(Order $order): void
    {
        $this->showOrder = $order->load('customer', 'orderDetails.product', 'user');
    }

    public function closeDetail(): void
    {
        $this->showOrder = null;
    }

    public function getStatusLabel(string $status): string
    {
        return match($status) {
            'waiting' => 'Menunggu',
            'processing' => 'Diproses',
            'success' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $status,
        };
    }

    public function getStatusColor(string $status): string
    {
        return match($status) {
            'waiting' => 'yellow',
            'processing' => 'blue',
            'success' => 'green',
            'cancelled' => 'red',
            default => 'zinc',
        };
    }
}; ?>

<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
                {{ __('Riwayat Transaksi') }}
            </p>
            <flux:subheading>Semua riwayat pesanan onsite dan online</flux:subheading>
        </div>
    </div>

    <div class="mb-4 flex flex-col sm:flex-row gap-4">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari invoice atau pelanggan..." class="max-w-2xl" />
        <div class="flex gap-2">
            @foreach (['all' => 'Semua', 'onsite' => 'Onsite', 'online' => 'Online'] as $type => $label)
                <button wire:click="$set('filterType', '{{ $type }}')"
                    class="rounded-[50px] px-5 py-[10px] text-[16px] font-[480] leading-[1.40] tracking-[-0.10px] transition
                        {{ $filterType === $type ? 'bg-ink text-on-primary' : 'bg-canvas text-ink ring-1 ring-inset ring-hairline hover:bg-surface-soft' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="overflow-x-auto rounded-[24px] border border-hairline">
        <table class="w-full">
            <thead>
                <tr class="border-b border-hairline bg-canvas">
                    <th class="p-3 text-left text-sm font-[480]">Invoice</th>
                    <th class="p-3 text-left text-sm font-[480]">Tanggal</th>
                    <th class="p-3 text-left text-sm font-[480]">Pelanggan</th>
                    <th class="p-3 text-left text-sm font-[480]">Tipe</th>
                    <th class="p-3 text-left text-sm font-[480]">Total</th>
                    <th class="p-3 text-left text-sm font-[480]">Status</th>
                    <th class="p-3 text-right text-sm font-[480]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft">
                @forelse ($this->orders as $order)
                    <tr class="cursor-pointer hover:bg-surface-soft"
                        wire:click="showDetail({{ $order->id }})">
                        <td class="p-3 font-mono text-sm text-ink">{{ $order->invoice }}</td>
                        <td class="p-3 text-sm text-ink">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td class="p-3">
                            <div class="text-ink">{{ $order->customer?->name ?? null }}</div>
                            <div class="text-xs text-ink/60">{{ $order->customer?->phone ?? null }}</div>
                        </td>
                        <td class="p-3">
                            <flux:badge color="{{ $order->type === 'online' ? 'blue' : 'green' }}">
                                {{ $order->type === 'online' ? 'Online' : 'Onsite' }}
                            </flux:badge>
                        </td>
                        <td class="p-3 font-[480] text-ink">Rp {{ number_format($order->final_price) }}</td>
                        <td class="p-3">
                            <flux:badge color="{{ $this->getStatusColor($order->order_status) }}">
                                {{ $this->getStatusLabel($order->order_status) }}
                            </flux:badge>
                        </td>
                        <td class="p-3 text-right">
                            <flux:button size="sm" class="rounded-[50px]!" wire:click.stop="showDetail({{ $order->id }})">Detail</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-ink/60">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->orders->links() }}
    </div>

    @if ($showOrder)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-overlay-scrim"
            wire:click.self="closeDetail">
            <div class="max-h-[80vh] w-full max-w-2xl overflow-y-auto rounded-[24px] bg-canvas p-6 border border-hairline"
                @click.stop="">
                <div class="mb-4 flex items-center justify-between">
                    <flux:heading size="lg">Detail Pesanan</flux:heading>
                    <flux:button variant="ghost" wire:click="closeDetail" icon="x-mark" />
                </div>

                <div class="space-y-3 text-sm text-ink">
                    <div class="flex justify-between">
                        <span class="font-[320]">Invoice</span>
                        <span class="font-mono font-[700]">{{ $showOrder->invoice }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-[320]">Tanggal</span>
                        <span>{{ $showOrder->created_at->format('d M Y, H:i') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-[320]">Pelanggan</span>
                        <span>{{ $showOrder->customer?->name ?? null }} ({{ $showOrder->customer?->phone ?? null }})</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-[320]">Tipe</span>
                        <span>{{ $showOrder->type === 'online' ? 'Online' : 'Onsite' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-[320]">Status</span>
                        <flux:badge color="{{ $this->getStatusColor($showOrder->order_status) }}">
                            {{ $this->getStatusLabel($showOrder->order_status) }}
                        </flux:badge>
                    </div>

                    <div class="border-t border-hairline pt-3">
                        <div class="mb-1 font-[480]">Item:</div>
                        @foreach ($showOrder->orderDetails as $detail)
                            <div class="flex justify-between py-1">
                                <span>{{ $detail->product->name }} &times;{{ $detail->qty }}</span>
                                <span>Rp {{ number_format($detail->subtotal) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-hairline pt-3">
                        <div class="flex justify-between">
                            <span class="font-[320]">Subtotal</span>
                            <span>Rp {{ number_format($showOrder->initial_price) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-[320]">Diskon</span>
                            <span>Rp {{ number_format($showOrder->discount) }}</span>
                        </div>
                        <div class="flex justify-between border-t border-hairline pt-2 font-[700] text-[20px]">
                            <span>Total</span>
                            <span>Rp {{ number_format($showOrder->final_price) }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <flux:button class="flex-1 rounded-[50px]!" onclick="window.print()">Cetak</flux:button>
                    <flux:button variant="ghost" class="flex-1 rounded-[50px]!" wire:click="closeDetail">Tutup</flux:button>
                </div>
            </div>
        </div>
    @endif
</div>
