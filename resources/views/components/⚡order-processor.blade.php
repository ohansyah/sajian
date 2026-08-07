<?php

use App\Models\Order;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Facades\Log;
use Kstmostofa\LaravelWhatsApp\Facades\WhatsApp;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $filterStatus = 'waiting';

    public function mount(): void
    {
        $status = request()->query('status');

        if (in_array($status, ['all', 'waiting', 'processing', 'success', 'cancelled'], true)) {
            $this->filterStatus = $status;
        }
    }

    public function getOrdersProperty()
    {
        return Order::with(['customer', 'orderDetails.product'])
            ->where('type', 'online')
            ->when($this->filterStatus !== 'all', fn($q) => $q->where('order_status', $this->filterStatus))
            ->latest()
            ->paginate(15);
    }

    public function getCountsProperty(): array
    {
        return Order::where('type', 'online')
            ->whereIn('order_status', ['waiting', 'processing'])
            ->selectRaw('order_status, count(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status')
            ->toArray();
    }

    public function setFilter(string $status): void
    {
        $this->filterStatus = $status;
        $this->resetPage();
    }

    public function updateStatus(Order $order, string $status): void
    {
        $wasCancelled = $order->order_status === 'cancelled';
        $nowCancelled = $status === 'cancelled';
        $wasSuccess = $order->order_status === 'success';

        if ($wasCancelled || $wasSuccess) {
            Flux::toast(variant: 'warning', text: 'Status pesanan ini sudah final.');
            return;
        }

        if ($nowCancelled) {
            foreach ($order->orderDetails as $detail) {
                Product::find($detail->product_id)?->increment('stock', $detail->qty);
                Product::find($detail->product_id)?->increment('daily_stock', $detail->qty);
            }
        }

        $order->update(['order_status' => $status]);

        $labels = ['waiting' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Selesai', 'cancelled' => 'Dibatalkan'];

        if (!$order->customer) {
            return;
        }

        $phone = $order->customer->phone;
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        $trackingUrl = route('order.status', $order->invoice);
        $label = $labels[$status];
        $customerName = $order->customer?->name ?? 'Pelanggan';

        $message = "Halo {$customerName},\n\n"
            . "Pesanan Anda telah diperbarui!\n\n"
            . "ID Pesanan: {$order->invoice}\n"
            . "Status: {$label}\n\n"
            . "Lacak pesanan Anda di sini:\n{$trackingUrl}";

        try {
            $session = config('laravel-whatsapp.web.default_session', 'main');
            WhatsApp::web($session)->messages()->sendText($phone . '@c.us', $message);
        } catch (\Exception $e) {
            Log::error('WhatsApp notification failed on online order', [
                'invoice' => $order->invoice,
                'error' => $e->getMessage(),
            ]);
        }

        Flux::toast(variant: 'success', text: 'Status diubah menjadi: ' . $labels[$status]);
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

    public function getBadgeTint(string $status): string
    {
        return match($status) {
            'waiting' => 'bg-yellow-400/25 text-yellow-800',
            'processing' => 'bg-blue-400/20 text-blue-800',
            default => 'bg-ink/10 text-ink',
        };
    }
}; ?>

<div>
    <div class="mb-6">
        <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
            {{ __('Pesanan Online') }}
        </p>
        <flux:subheading>Kelola pesanan masuk dari pelanggan online</flux:subheading>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['all' => 'Semua', 'waiting' => 'Menunggu', 'processing' => 'Diproses', 'success' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $status => $label)
            <button wire:click="setFilter('{{ $status }}')"
                class="flex items-center gap-2 rounded-[50px] px-5 py-[10px] text-[16px] font-[480] leading-[1.40] tracking-[-0.10px] transition
                    {{ $filterStatus === $status ? 'bg-ink text-on-primary' : 'bg-canvas text-ink ring-1 ring-inset ring-hairline hover:bg-surface-soft' }}">
                {{ $label }}
                @if (in_array($status, ['waiting', 'processing'], true) && isset($this->counts[$status]))
                    <span class="flex h-[24px] min-w-[24px] items-center justify-center rounded-full px-1.5 text-[13px] font-[700] leading-none
                        {{ $filterStatus === $status ? 'bg-white/20 text-on-primary' : $this->getBadgeTint($status) }}">
                        {{ $this->counts[$status] > 9 ? '9+' : $this->counts[$status] }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-[24px] border border-hairline">
        <table class="w-full">
            <thead>
                <tr class="border-b border-hairline bg-canvas">
                    <th class="p-3 text-left text-sm font-[480]">Invoice</th>
                    <th class="p-3 text-left text-sm font-[480]">Pelanggan</th>
                    <th class="p-3 text-left text-sm font-[480]">Item</th>
                    <th class="p-3 text-left text-sm font-[480]">Total</th>
                    <th class="p-3 text-left text-sm font-[480]">Status Pembayaran</th>
                    <th class="p-3 text-left text-sm font-[480]">Status Pesanan</th>
                    <th class="p-3 text-right text-sm font-[480]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft">
                @forelse ($this->orders as $order)
                    <tr class="hover:bg-surface-soft">
                        <td class="p-3 font-mono text-sm text-ink">{{ $order->invoice }}</td>
                        <td class="p-3">
                            <div class="text-ink">{{ $order->customer?->name ?? null }}</div>
                            <div class="text-xs text-ink/60">{{ $order->customer?->phone ?? null }}</div>
                        </td>
                        <td class="p-3 text-sm text-ink">
                            @foreach ($order->orderDetails as $detail)
                                <div>{{ $detail->product->name }} &times;{{ $detail->qty }}</div>
                            @endforeach
                        </td>
                        <td class="p-3 text-ink">Rp {{ number_format($order->final_price) }}</td>
                        <td class="p-3">
                            <flux:badge>{{ $order->payment_status }}</flux:badge>
                        </td>
                        <td class="p-3">
                            <flux:badge color="{{ $this->getStatusColor($order->order_status) }}">
                                {{ $this->getStatusLabel($order->order_status) }}
                            </flux:badge>
                        </td>
                        <td class="p-3 text-right">
                            @if (!in_array($order->order_status, ['success', 'cancelled']))
                                <div class="flex justify-end gap-1">
                                    @if ($order->order_status === 'waiting')
                                        <flux:button size="sm" variant="primary" class="rounded-[50px]!"
                                            wire:click="updateStatus({{ $order->id }}, 'processing')"
                                            wire:confirm="Proses pesanan ini?">Proses</flux:button>
                                    @endif
                                    @if ($order->order_status === 'processing')
                                        <flux:button size="sm" variant="primary" class="rounded-[50px]!"
                                            wire:click="updateStatus({{ $order->id }}, 'success')"
                                            wire:confirm="Tandai selesai?">Selesai</flux:button>
                                    @endif
                                    <flux:button size="sm" variant="danger" class="rounded-[50px]!"
                                        wire:click="updateStatus({{ $order->id }}, 'cancelled')"
                                        wire:confirm="Batalkan pesanan? Stok akan dikembalikan.">Batal</flux:button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-ink/60">Tidak ada pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->orders->links() }}
    </div>
</div>
