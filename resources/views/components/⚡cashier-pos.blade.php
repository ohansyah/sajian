<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public string $search = '';
    public array $cart = [];
    public string $customerName = '';
    public string $customerPhone = '';
    public $discount = 0;
    public $cashAmount = 0;
    public bool $checkoutComplete = false;
    public ?Order $completedOrder = null;
    public int $changeAmount = 0;

    public function addToCart(int $productId): void
    {
        $product = Product::findOrFail($productId);

        if ($product->stock <= 0) {
            Flux::toast(variant: 'warning', text: 'Stok produk ini habis.');
            return;
        }

        if (isset($this->cart[$productId])) {
            $currentQty = $this->cart[$productId]['qty'];
            if ($currentQty >= $product->stock) {
                Flux::toast(variant: 'warning', text: 'Stok tidak mencukupi.');
                return;
            }
            $this->cart[$productId]['qty']++;
        } else {
            $this->cart[$productId] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'cogs' => $product->cogs,
                'qty' => 1,
            ];
        }
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    public function updateQty(int $productId, int $qty): void
    {
        if ($qty <= 0) {
            $this->removeFromCart($productId);
            return;
        }

        $product = Product::findOrFail($productId);

        if ($qty > $product->stock) {
            Flux::toast(variant: 'warning', text: 'Stok tidak mencukupi. Max: ' . $product->stock);
            return;
        }

        $this->cart[$productId]['qty'] = $qty;
    }

    public function getTotalProperty(): int
    {
        return collect($this->cart)->sum(fn($i) => $i['price'] * $i['qty']);
    }

    public function getFinalTotalProperty(): int
    {
        return max(0, $this->total - $this->discount);
    }

    public function getChangeProperty(): int
    {
        return max(0, $this->cashAmount - $this->finalTotal);
    }

    public function getProductsProperty()
    {
        $search = str_replace(['%', '_'], ['\%', '\_'], $this->search);

        return Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->when($this->search, fn($q) => $q->where('name', 'ilike', "%{$search}%"))
            ->orderBy('name')
            ->get();
    }

    public function setCashAmount(int $amount): void
    {
        $this->cashAmount = $amount;
    }

    public function updatedCashAmount($value): void
    {
        $this->cashAmount = (int) preg_replace('/[^0-9]/', '', $value);
        $this->changeAmount = max(0, $this->cashAmount - $this->finalTotal);
    }

    public function updatedDiscount($value): void
    {
        $this->discount = min((int) preg_replace('/[^0-9]/', '', $value), $this->total);
    }

    public function checkout(): void
    {
        if (empty($this->cart)) {
            Flux::toast(variant: 'warning', text: 'Keranjang masih kosong.');
            return;
        }

        $this->validate([
            'customerName' => 'nullable|string|max:255',
            'customerPhone' => 'nullable|string|min:10|max:20',
            'discount' => 'integer|min:0|max:' . $this->total,
            'cashAmount' => 'required|integer|min:' . $this->finalTotal,
        ]);

        $customerId = null;
        if ($this->customerPhone) {
            $customer = Customer::firstOrCreate(
                ['phone' => $this->customerPhone],
                ['name' => $this->customerName],
            );
            $customerId = $customer->id;
        }

        $order = Order::create([
            'invoice' => Order::generateInvoice(),
            'user_id' => auth()->id(),
            'customer_id' => $customerId,
            'type' => 'onsite',
            'initial_price' => $this->total,
            'discount' => $this->discount,
            'final_price' => $this->finalTotal,
            'payment_status' => 'paid',
            'order_status' => 'success',
            'payment_method' => 'cash',
        ]);

        foreach ($this->cart as $item) {
            $product = Product::findOrFail($item['id']);

            OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $item['id'],
                'qty' => $item['qty'],
                'cogs' => $item['cogs'],
                'price' => $item['price'],
                'subtotal' => $item['price'] * $item['qty'],
            ]);

            $product->decrement('stock', $item['qty']);
            $product->decrement('daily_stock', $item['qty']);
        }

        $this->completedOrder = $order;
        $this->changeAmount = $this->change;
        $this->checkoutComplete = true;
    }

    public function newOrder(): void
    {
        $this->reset(['cart', 'customerName', 'customerPhone', 'discount', 'cashAmount', 'checkoutComplete', 'completedOrder', 'changeAmount', 'search']);
    }
}; ?>

<div class="flex flex-row h-full gap-6">
    <div class="flex-1">
        <div class="mb-6">
            <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
                {{ __('Kasir') }}
            </p>
            <flux:subheading>Transaksi onsite</flux:subheading>
        </div>

        <flux:input wire:model.live.debounce.200ms="search" placeholder="Cari menu..." class="mb-4" />

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
            @foreach ($this->products as $product)
                <button wire:click="addToCart({{ $product->id }})"
                    class="group cursor-pointer overflow-hidden rounded-[24px] text-left transition active:scale-[0.98] border {{ isset($cart[$product->id]) ? 'border-2 border-appetite-orange' : 'border-hairline hover:border-ink/30' }} bg-canvas">
                    <div class="relative w-full">
                        @if ($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" class="aspect-square w-full object-cover" loading="lazy" />
                        @else
                            <div class="flex aspect-square w-full items-center justify-center bg-appetite-orange/5">
                                <svg class="h-16 w-16 text-appetite-orange/20" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-3.09-3.09a2 2 0 00-2.82 0L6 21"/></svg>
                            </div>
                        @endif
                    </div>
                    <div class="p-3">
                        <div class="text-[16px] font-[540] leading-[1.35] text-ink line-clamp-2">{{ $product->name }}</div>
                        <div class="mt-1 text-[14px] font-[330] text-ink">
                            Rp {{ number_format($product->price) }}
                        </div>
                        <div class="mt-1 text-[13px] font-[320] text-ink/60">Stok: {{ $product->stock }}</div>
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    <div class="w-full max-w-[360px] shrink-0">
        @if ($checkoutComplete)
            <div class="rounded-[24px] bg-block-mint p-6">
                <flux:heading size="lg" class="mb-2 text-ink">Pesanan Selesai</flux:heading>
                <div class="space-y-2 text-sm text-ink">
                    <div class="flex justify-between">
                        <span class="font-[320]">Invoice</span>
                        <span class="font-mono font-[700]">{{ $completedOrder->invoice }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-[320]">Total</span>
                        <span>Rp {{ number_format($completedOrder->final_price) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-[320]">Tunai</span>
                        <span>Rp {{ number_format($cashAmount) }}</span>
                    </div>
                    <div class="flex justify-between font-[700]">
                        <span class="font-[320]">Kembalian</span>
                        <span>Rp {{ number_format($changeAmount) }}</span>
                    </div>
                </div>
                <flux:button variant="primary" class="mt-4 w-full rounded-[50px]! text-[22px] py-4!" wire:click="newOrder">
                    Pesanan Baru
                </flux:button>
                <flux:button class="mt-2 w-full rounded-[50px]! text-[22px] py-4!" onclick="window.print()">
                    Cetak Struk
                </flux:button>
                <flux:button href="{{ route('order.status', $completedOrder->invoice) }}" variant="ghost" class="mt-2 w-full rounded-[50px]! text-[22px] text-appetite-orange! border border-appetite-orange! hover:bg-appetite-orange/10! py-4!">
                    Lacak Pesanan
                </flux:button>
            </div>
        @else
            <div class="rounded-[24px] border border-hairline bg-canvas p-4">
                <flux:heading size="lg" class="mb-4 text-ink">Keranjang</flux:heading>

                @if (empty($cart))
                    <p class="py-8 text-center text-sm text-ink/60">Keranjang kosong. Klik menu untuk menambahkan.</p>
                @else
                    <div class="mb-4 space-y-2">
                        @foreach ($cart as $productId => $item)
                            <div class="flex items-center gap-3 rounded-[12px] bg-surface-soft p-3">
                                <div class="min-w-0 flex-[2]">
                                    <div class="text-[16px] font-[480] text-ink truncate">{{ $item['name'] }}</div>
                                    <div class="text-[14px] text-ink/60">Rp {{ number_format($item['price']) }} &times; {{ $item['qty'] }}</div>
                                </div>
                                <div class="flex flex-[1] items-center justify-end gap-1.5">
                                    <flux:button size="sm" variant="ghost" wire:click="updateQty({{ $productId }}, {{ $item['qty'] - 1 }})">
                                        &minus;
                                    </flux:button>
                                    <span class="min-w-[24px] text-center text-[14px] font-[540] text-ink">{{ $item['qty'] }}</span>
                                    <flux:button size="sm" variant="ghost" wire:click="updateQty({{ $productId }}, {{ $item['qty'] + 1 }})">
                                        +
                                    </flux:button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-2 border-t border-hairline pt-3 text-[16px]">
                        <div class="flex justify-between text-ink">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($this->total) }}</span>
                        </div>
                        <div class="flex items-center text-ink">
                            <span class="flex-[1]">Diskon</span>
                            <flux:input type="text" inputmode="numeric" wire:model.live="discount"
                                class="flex-[1]" class:input="text-right" placeholder="0"
                                x-on:input="$el.value = $el.value.replace(/[^0-9]/g, '')" />
                        </div>
                        <div class="flex justify-between border-t border-hairline pt-2 font-[700] text-[18px] text-ink">
                            <span>Total</span>
                            <span>Rp {{ number_format($this->finalTotal) }}</span>
                        </div>
                    </div>
                @endif
            </div>

            @if (!empty($cart))
                <div class="mt-4 rounded-[24px] border border-hairline bg-canvas p-4">
                    <flux:heading size="base" class="mb-3 text-ink">Data Pelanggan</flux:heading>
                    <div class="space-y-3">
                        <flux:input wire:model="customerName" label="Nama" placeholder="Nama pelanggan" />
                        <flux:input wire:model="customerPhone" label="No. HP" placeholder="0812..." />
                    </div>
                </div>

                <div class="mt-4 rounded-[24px] border border-hairline bg-canvas p-4">
                    <flux:heading size="base" class="mb-3 text-ink">Kalkulator Tunai</flux:heading>
                    <flux:input type="text" inputmode="numeric" wire:model.live="cashAmount"
                        label="Uang Tunai Diterima"
                        class:input="text-right font-bold text-lg"
                        x-on:input="$el.value = $el.value.replace(/[^0-9]/g, '')" />
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @php $denominations = [10000, 20000, 50000, 100000, 200000]; @endphp
                        @foreach ($denominations as $nominal)
                            <button wire:click="setCashAmount({{ $nominal }})"
                                class="rounded-[12px] border border-hairline bg-surface-soft px-3 py-2.5 text-center text-[14px] font-[540] text-ink transition hover:border-ink/20 active:scale-[0.97]">
                                {{ Str::of(number_format($nominal))->replace(',', '.') }}
                            </button>
                        @endforeach
                        <button wire:click="setCashAmount({{ $this->finalTotal }})"
                            class="rounded-[12px] border border-appetite-orange/30 bg-appetite-orange/10 px-3 py-2.5 text-center text-[14px] font-[540] text-appetite-orange transition hover:bg-appetite-orange/20 active:scale-[0.97]">
                            Uang Pas
                        </button>
                    </div>
                    @if ($cashAmount > 0)
                        <div class="mt-3 flex justify-between rounded-[12px] bg-surface-soft p-3 text-[16px] font-[700] text-ink">
                            <span>Kembalian</span>
                            <span>Rp {{ number_format($this->change) }}</span>
                        </div>
                    @endif
                </div>

                <flux:button variant="primary" class="mt-4 w-full rounded-[50px]!" wire:click="checkout">
                    Rp {{ number_format($this->finalTotal) }}
                </flux:button>
            @endif
        @endif
    </div>
</div>
