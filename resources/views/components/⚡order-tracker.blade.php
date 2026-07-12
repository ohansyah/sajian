<?php

use App\Models\Order;
use Livewire\Component;

new class extends Component {
    public string $invoice = '';
    public ?Order $order = null;
    public bool $notFound = false;
    public bool $autoLoaded = false;

    public function mount(?string $id = null): void
    {
        if ($id) {
            $this->invoice = $id;
            $this->check();
            $this->autoLoaded = true;
        }
    }

    public function check(): void
    {
        $this->notFound = false;
        $this->order = null;

        $order = Order::where('invoice', $this->invoice)->first();

        if ($order) {
            $this->order = $order->load('customer', 'orderDetails.product');
        } else {
            $this->notFound = true;
        }
    }

    public function maskName(string $name): string
    {
        $length = mb_strlen($name);
        if ($length <= 2) {
            return $name;
        }
        return mb_substr($name, 0, 1) . '***' . mb_substr($name, -1);
    }

    public function maskPhone(string $phone): string
    {
        $length = mb_strlen($phone);
        if ($length <= 3) {
            return $phone;
        }
        return '***' . substr($phone, -3);
    }
}; ?>

<div>
    @unless ($autoLoaded)
        <form wire:submit="check" class="space-y-4">
            <flux:input wire:model="invoice" placeholder="Masukkan nomor invoice..." />
            <flux:button variant="primary" type="submit" class="w-full rounded-[50px]!">Cek Status</flux:button>
        </form>
    @endunless

    @if ($order)
        <div class="mt-8 max-w-2xl mx-auto rounded-[24px] border border-hairline bg-block-mint p-8 sm:p-12 text-left overflow-hidden">
            <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-appetite-orange/20 text-appetite-orange">
                <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>

            <h1 class="mb-2 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink text-center">Detail Pesanan</h1>

            <div class="mb-4 rounded-[24px] bg-canvas px-4 py-4 font-mono text-[24px] font-[700] tracking-wider text-ink text-center">
                {{ $order->invoice }} - {{ $order->order_status }}
            </div>

            <div class="text-center mb-6">
                <div class="text-[18px] text-ink/60 mb-1">{{ $order->created_at->format('d M Y, H:i') }}</div>
            </div>

            <div class="space-y-2 text-[18px] text-ink mb-6">
                @foreach ($order->orderDetails as $detail)
                    <div class="flex justify-between gap-4">
                        <span class="min-w-0 truncate">{{ $detail->product->name }} &times;{{ $detail->qty }}</span>
                        <span class="shrink-0">Rp {{ number_format($detail->subtotal) }}</span>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-hairline pt-4 mb-6">
                <div class="flex justify-between gap-4 text-[24px] font-[700] text-ink">
                    <span>Total</span>
                    <span class="shrink-0">Rp {{ number_format($order->final_price) }}</span>
                </div>
            </div>

            <div class="text-[16px] text-ink/60 break-all text-center">
                Pelanggan: {{ $this->maskName($order->customer?->name ?? null) }} ({{ $this->maskPhone($order->customer?->phone ?? null) }})
            </div>
        </div>
    @endif

    @if ($notFound)
        <div class="mt-8 rounded-[24px] border border-hairline bg-surface-soft p-4 text-ink">
            Pesanan tidak ditemukan.
        </div>
    @endif
</div>
