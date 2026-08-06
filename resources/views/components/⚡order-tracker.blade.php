<?php

use App\Models\Order;
use Livewire\Component;

new class extends Component {
    public string $invoice = '';
    public string $phone = '';
    public ?Order $order = null;
    public bool $notFound = false;

    public function mount(?string $id = null): void
    {
        $this->invoice = $id ?? '';

        $customer = json_decode((string) request()->cookie('sajian_customer', ''), true);

        if (is_array($customer) && ($customer['phone'] ?? null) !== null) {
            $this->phone = (string) $customer['phone'];
        }
    }

    public function check(): void
    {
        $this->notFound = false;
        $this->order = null;

        $this->validate([
            'invoice' => 'required|string|max:50',
            'phone' => 'required|string|min:10|max:20',
        ]);

        $phones = $this->normalizePhones($this->phone);

        $order = Order::where('invoice', $this->invoice)
            ->whereHas('customer', fn ($q) => $q->whereIn('phone', $phones))
            ->where('created_at', '>=', now()->subDays(7))
            ->first();

        if ($order) {
            $this->order = $order->load('customer', 'orderDetails.product');
        } else {
            $this->notFound = true;
        }
    }

    public function selectOrder(string $invoice): void
    {
        $this->invoice = $invoice;
        $this->check();
    }

    public function getRecentOrdersProperty()
    {
        if ($this->phone === '') {
            return collect();
        }

        return Order::whereHas('customer', fn ($q) => $q->whereIn('phone', $this->normalizePhones($this->phone)))
            ->where('created_at', '>=', now()->subDays(7))
            ->with('customer')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    protected function normalizePhones(string $phone): array
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '0')) {
            $phones = [$digits, '62'.substr($digits, 1)];
        } elseif (str_starts_with($digits, '62')) {
            $phones = [$digits, '0'.substr($digits, 2)];
        } else {
            return [$digits];
        }

        return array_values(array_unique($phones));
    }

    public function maskName(string $name): string
    {
        $length = mb_strlen($name);
        if ($length <= 2) {
            return $name;
        }
        return mb_substr($name, 0, 1).'***'.mb_substr($name, -1);
    }

    public function maskPhone(string $phone): string
    {
        $length = mb_strlen($phone);
        if ($length <= 3) {
            return $phone;
        }
        return '***'.substr($phone, -3);
    }
}; ?>

<div>
    @if ($order)
        <div class="my-8 max-w-2xl mx-auto rounded-[24px] border border-hairline bg-block-mint p-8 sm:p-12 text-left overflow-hidden">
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
        <div class="my-8 rounded-[24px] border border-hairline bg-surface-soft p-4 text-ink">
            Pesanan tidak ditemukan. Pastikan nomor invoice dan nomor HP benar, dan pesanan dibuat dalam 7 hari terakhir.
        </div>
    @endif

    <form wire:submit="check" class="space-y-4">
        <flux:input wire:model="invoice" placeholder="Nomor invoice Anda" class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
        <div>
            <flux:input wire:model.live.debounce.500ms="phone" type="tel" :disabled="$this->phone !== ''" placeholder="Nomor HP / WA yang terdaftar" class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
            @if ($this->phone !== '')
                <p class="mt-2 text-[14px] text-ink/60">Nomor HP diambil dari profil Anda.</p>
            @endif
        </div>
        <flux:button variant="primary" type="submit" class="w-full text-[20px] font-[480] rounded-[50px]! h-[64px]">Cek Status</flux:button>
    </form>

    @if ($this->recentOrders->isNotEmpty())
        <div class="mt-16">
            <h2 class="mb-3 text-[20px] font-[540] tracking-[-0.10px] text-ink">Pesanan Terakhir Anda</h2>
            <div class="space-y-3">
                @foreach ($this->recentOrders as $recent)
                    <button wire:click="selectOrder('{{ $recent->invoice }}')"
                        class="flex w-full items-center justify-between gap-4 rounded-[24px] border border-hairline bg-canvas p-4 text-left transition hover:bg-surface-soft active:scale-[0.98]">
                        <div class="min-w-0">
                            <div class="font-mono text-[18px] font-[700] text-ink">{{ $recent->invoice }}</div>
                            <div class="text-[14px] text-ink/60">{{ $recent->created_at->format('d M Y, H:i') }}</div>
                        </div>
                        <div class="shrink-0 text-right">
                            <div class="text-[18px] font-[700] text-ink">Rp {{ number_format($recent->final_price) }}</div>
                            <div class="text-[14px] font-[480] text-appetite-orange">{{ $recent->order_status }}</div>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>
