<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\GeneralSetting;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Kstmostofa\LaravelWhatsApp\Facades\WhatsApp;
use Livewire\Component;

new class extends Component {
    public string $search = '';
    public ?string $selectedCategory = null;
    public ?Product $selectedProduct = null;
    public int $detailQty = 1;
    public array $cart = [];
    public string $customerName = '';
    public string $customerPhone = '';
    public string $step = 'browse';
    public ?string $orderInvoice = null;
    public bool $showCart = false;
    public bool $showUserMenu = false;

    public function mount(): void
    {
        $customer = json_decode((string) request()->cookie('sajian_customer', ''), true);

        if (is_array($customer) && ($customer['phone'] ?? null) !== null) {
            $this->customerName = (string) ($customer['name'] ?? '');
            $this->customerPhone = (string) $customer['phone'];
            $this->step = 'browse';
        } else {
            $this->step = 'welcome';
        }

        $this->hydrateCartFromCookie();
    }

    public function startShopping(): void
    {
        $this->validate([
            'customerName' => 'required|string|min:1|max:255',
            'customerPhone' => 'required|string|min:10|max:20',
        ]);

        Cookie::queue('sajian_customer', json_encode([
            'name' => $this->customerName,
            'phone' => $this->customerPhone,
        ]), 60 * 24 * 7);

        $this->step = 'browse';
        Flux::toast(variant: 'success', text: 'Selamat datang, '.$this->customerName.'!');
    }

    protected function hydrateCartFromCookie(): void
    {
        $raw = json_decode((string) request()->cookie('sajian_cart', ''), true);

        if (! is_array($raw)) {
            return;
        }

        foreach ($raw as $productId => $qty) {
            $product = Product::query()
                ->where('id', (int) $productId)
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->first();

            if (! $product) {
                continue;
            }

            $this->cart[$product->id] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'cogs' => $product->cogs,
                'qty' => min(max((int) $qty, 1), $product->stock),
            ];
        }
    }

    protected function saveCartCookie(): void
    {
        $items = collect($this->cart)->map(fn (array $item) => $item['qty']);

        Cookie::queue('sajian_cart', $items->toJson(), 60 * 24 * 7);
    }

    protected function forgetCartCookie(): void
    {
        Cookie::queue(Cookie::forget('sajian_cart'));
    }

    public function getCategoriesProperty()
    {
        return Category::withCount(['products' => fn($q) => $q->where('is_active', true)->where('stock', '>', 0)])
            ->whereHas('products', fn($q) => $q->where('is_active', true)->where('stock', '>', 0))
            ->orderBy('name')
            ->get();
    }

    public function getFilteredProductsProperty()
    {
        $search = str_replace(['%', '_'], ['\%', '\_'], $this->search);

        return Product::query()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->with('category')
            ->when($this->selectedCategory, fn($q) => $q->where('category_id', $this->selectedCategory))
            ->when($this->search, fn($q) => $q->whereRaw('LOWER(name) LIKE ?', [strtolower("%{$search}%")]))
            ->orderBy('name')
            ->get();
    }

    public function getTotalProperty(): int
    {
        return collect($this->cart)->sum(fn($i) => $i['price'] * $i['qty']);
    }

    public function getCartCountProperty(): int
    {
        return collect($this->cart)->sum(fn($i) => $i['qty']);
    }

    public function getStoreLogoProperty(): ?string
    {
        $logo = GeneralSetting::get('store_logo');

        return $logo && $logo !== '' ? $logo : null;
    }

    public function getStoreNameProperty(): string
    {
        return GeneralSetting::get('store_name', config('app.name', 'Sajian'));
    }

    public function setCategory(?int $id): void
    {
        $value = $id ? (string) $id : null;
        $this->selectedCategory = $this->selectedCategory === $value ? null : $value;
    }

    public function openDetail(Product $product): void
    {
        $this->selectedProduct = $product->load('category');
        $existingQty = $this->cart[$product->id]['qty'] ?? 0;
        $this->detailQty = $existingQty > 0 ? $existingQty : 1;
    }

    public function closeDetail(): void
    {
        $this->selectedProduct = null;
    }

    public function toggleCart(): void
    {
        $this->showCart = ! $this->showCart;
    }

    public function closeCart(): void
    {
        $this->showCart = false;
    }

    public function incrementDetailQty(): void
    {
        if ($this->selectedProduct && $this->detailQty < $this->selectedProduct->stock) {
            $this->detailQty++;
        }
    }

    public function decrementDetailQty(): void
    {
        if ($this->detailQty > 1) {
            $this->detailQty--;
        }
    }

    public function addToCart(): void
    {
        if (! $this->selectedProduct) {
            return;
        }

        $productId = $this->selectedProduct->id;

        if ($this->detailQty > $this->selectedProduct->stock) {
            Flux::toast(variant: 'warning', text: 'Stok tidak mencukupi. Tersisa: '.$this->selectedProduct->stock);

            return;
        }

        $this->cart[$productId] = [
            'id' => $this->selectedProduct->id,
            'name' => $this->selectedProduct->name,
            'price' => $this->selectedProduct->price,
            'cogs' => $this->selectedProduct->cogs,
            'qty' => $this->detailQty,
        ];

        $this->saveCartCookie();
        $this->closeDetail();
        Flux::toast(variant: 'success', text: 'Ditambahkan ke keranjang!');
    }

    public function incrementCartItem(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        $product = Product::find($productId);

        if (! $product || $this->cart[$productId]['qty'] >= $product->stock) {
            Flux::toast(variant: 'warning', text: 'Stok tidak mencukupi.');

            return;
        }

        $this->cart[$productId]['qty']++;
        $this->saveCartCookie();
    }

    public function decrementCartItem(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        if ($this->cart[$productId]['qty'] > 1) {
            $this->cart[$productId]['qty']--;
            $this->saveCartCookie();
        } else {
            $this->removeFromCart($productId);
        }
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
        $this->saveCartCookie();

        if (empty($this->cart)) {
            $this->showCart = false;
        }
    }

    public function checkout(): void
    {
        if (empty($this->cart)) {
            Flux::toast(variant: 'warning', text: 'Keranjang kosong.');

            return;
        }

        $this->validate([
            'customerName' => 'required|string|min:1|max:255',
            'customerPhone' => 'required|string|min:10|max:20',
        ]);

        $customer = Customer::firstOrCreate(
            ['phone' => $this->customerPhone],
            ['name' => $this->customerName],
        );

        $order = Order::create([
            'invoice' => Order::generateInvoice(),
            'customer_id' => $customer->id,
            'type' => 'online',
            'initial_price' => $this->total,
            'discount' => 0,
            'final_price' => $this->total,
            'payment_status' => 'pending',
            'order_status' => 'waiting',
            'payment_method' => 'transfer',
        ]);

        foreach ($this->cart as $item) {
            OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $item['id'],
                'qty' => $item['qty'],
                'cogs' => $item['cogs'],
                'price' => $item['price'],
                'subtotal' => $item['price'] * $item['qty'],
            ]);

            Product::find($item['id'])->decrement('stock', $item['qty']);
            Product::find($item['id'])->decrement('daily_stock', $item['qty']);
        }

        $phone = $customer->phone;
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        $trackingUrl = route('order.status', $order->invoice);

        $message = "Halo {$customer->name},\n\n"
            . "Pesanan Anda telah diterima!\n\n"
            . "ID Pesanan: {$order->invoice}\n"
            . "Status: Menunggu\n\n"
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

        $this->orderInvoice = $order->invoice;
        $this->forgetCartCookie();
        $this->showCart = false;
        $this->step = 'confirmed';
    }

    public function newOrder(): void
    {
        $this->reset(['cart', 'orderInvoice', 'search', 'selectedCategory', 'selectedProduct', 'detailQty', 'showCart']);
        $this->forgetCartCookie();
        $this->step = 'browse';
    }

    public function toggleUserMenu(): void
    {
        $this->showUserMenu = ! $this->showUserMenu;
    }

    public function closeUserMenu(): void
    {
        $this->showUserMenu = false;
    }

    public function saveUserProfile(): void
    {
        $this->validate([
            'customerName' => 'required|string|min:1|max:255',
            'customerPhone' => 'required|string|min:10|max:20',
        ]);

        Cookie::queue('sajian_customer', json_encode([
            'name' => $this->customerName,
            'phone' => $this->customerPhone,
        ]), 60 * 24 * 7);

        $this->showUserMenu = false;
        Flux::toast(variant: 'success', text: 'Data profil diperbarui!');
    }
}; ?>

<div class="flex min-h-screen flex-col bg-canvas" x-on:keydown.escape.window="closeDetail(); closeCart(); closeUserMenu()">

    @if ($step === 'welcome')
        <div class="flex flex-1 items-center justify-center p-6">
            <div class="w-full max-w-2xl rounded-[24px] border border-hairline bg-block-mint p-8 text-center sm:p-12">
                <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-appetite-orange/20 text-appetite-orange">
                    @if ($this->storeLogo)
                        <img src="{{ asset('storage/' . $this->storeLogo) }}" alt="{{ $this->storeName }}" class="h-12 w-12 rounded-[8px] object-cover" />
                    @else
                        <span class="text-[28px] font-[540] text-appetite-orange">{{ strtoupper(mb_substr($this->storeName, 0, 1)) }}</span>
                    @endif
                </div>
                <h1 class="mb-2 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink">Selamat Datang!</h1>
                <p class="mb-6 text-[18px] font-[320] leading-[1.45] text-ink/60">
                    Isi data Anda untuk mulai memesan di {{ $this->storeName }}. Data akan tersimpan di perangkat Anda.
                </p>

                <div class="space-y-4 text-left">
                    <div>
                        <label class="mb-2 block text-[16px] font-[480] text-ink">Nama</label>
                        <flux:input wire:model="customerName" placeholder="Nama Anda" class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
                    </div>
                    <div>
                        <label class="mb-2 block text-[16px] font-[480] text-ink">No. HP / WA</label>
                        <flux:input wire:model="customerPhone" placeholder="0812..." class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
                    </div>
                </div>

                <flux:button variant="primary" class="mt-6 w-full text-[20px] font-[480] rounded-[50px]! h-[64px]" wire:click="startShopping">
                    MULAI PESAN
                </flux:button>
            </div>
        </div>
    @elseif ($step === 'confirmed')
        <div class="flex flex-1 items-center justify-center p-6">
            <div class="w-full max-w-2xl rounded-[24px] border border-hairline bg-block-mint p-8 text-center sm:p-12">
                <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-appetite-orange/20 text-appetite-orange">
                    <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <h1 class="mb-2 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink">Pesanan Diterima!</h1>
                <p class="mb-4 text-[18px] text-ink">Simpan nomor invoice Anda:</p>
                <div class="mb-4 rounded-[24px] bg-canvas px-4 py-4 font-mono text-[24px] font-[700] tracking-wider text-ink">
                    {{ $orderInvoice }}
                </div>
                <p class="mb-8 text-[20px] text-ink">Total: <strong class="text-[24px] font-[700]">Rp {{ number_format($this->total) }}</strong></p>
                <flux:button variant="primary" class="w-full text-[20px] font-[480] rounded-[50px]! h-[64px]" wire:click="newOrder">
                    Pesan Lagi
                </flux:button>
                <flux:button href="{{ route('order.status', $orderInvoice) }}" variant="ghost" class="mt-3 w-full rounded-[50px]! h-[64px] text-[22px] font-[480] text-appetite-orange! border border-appetite-orange! hover:bg-appetite-orange/10! py-4!">
                    Lacak Pesanan
                </flux:button>
            </div>
        </div>
    @else

        <header class="sticky top-0 z-40 border-b border-hairline bg-canvas">
            <div class="mx-auto flex h-[72px] max-w-[1600px] items-center justify-between gap-3 px-4 md:h-[80px] md:px-6 md:gap-6">
                <a href="/" class="flex shrink-0 items-center gap-3" wire:navigate>
                    @if ($this->storeLogo)
                        <img src="{{ asset('storage/' . $this->storeLogo) }}" alt="{{ $this->storeName }}" class="h-12 w-12 rounded-[8px] object-cover md:h-14 md:w-14" />
                    @else
                        <div class="flex h-12 w-12 items-center justify-center rounded-[8px] bg-appetite-orange text-[20px] font-[480] text-on-primary md:h-14 md:w-14">
                            {{ strtoupper(mb_substr($this->storeName, 0, 1)) }}
                        </div>
                    @endif
                    <span class="text-[20px] font-[540] leading-[1.40] tracking-[-0.10px] text-appetite-orange sm:text-[24px]">
                        {{ $this->storeName }}
                    </span>
                </a>

                <div class="relative hidden flex-1 md:block">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-5">
                        <svg class="h-5 w-5 text-appetite-orange/60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                    </div>
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Cari menu favorit..."
                        class="h-[56px] w-full rounded-[50px] border border-hairline bg-surface-soft pl-12 pr-5 text-[18px] font-[320] text-ink placeholder:text-ink/40 focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas" />
                </div>

                <div class="flex shrink-0 items-center gap-3 md:gap-4">
                    <button wire:click="toggleUserMenu" aria-label="Profil saya"
                        class="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-hairline bg-canvas transition hover:bg-surface-soft active:scale-95">
                        <svg class="h-6 w-6 text-appetite-orange" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </button>

                    <a href="{{ route('order.track') }}" aria-label="Lacak Pesanan"
                        class="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-hairline bg-canvas transition hover:bg-surface-soft active:scale-95">
                        <svg class="h-6 w-6 text-appetite-orange" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    </a>

                    <button wire:click="toggleCart" aria-label="Keranjang"
                        class="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-hairline bg-canvas transition hover:bg-surface-soft active:scale-95">
                        <svg class="h-6 w-6 text-appetite-orange" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
                        @if ($this->cartCount > 0)
                            <span class="absolute -right-1 -top-1 flex h-7 w-7 items-center justify-center rounded-full bg-appetite-orange text-[14px] font-[700] text-on-primary">
                                {{ $this->cartCount }}
                            </span>
                        @endif
                    </button>
                </div>
            </div>

            <div class="border-t border-hairline-soft px-4 pb-3 pt-2 md:hidden">
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                        <svg class="h-5 w-5 text-appetite-orange/60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                    </div>
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Cari menu..."
                        class="h-[48px] w-full rounded-[50px] border border-hairline bg-surface-soft pl-11 pr-4 text-[18px] font-[320] text-ink placeholder:text-ink/40 focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2 focus:ring-offset-canvas" />
                </div>
            </div>
        </header>

        @php
            $categoryColors = ['bg-block-lime', 'bg-block-cream', 'bg-block-mint', 'bg-block-pink', 'bg-block-coral'];
        @endphp

        <div class="border-b border-hairline overflow-x-auto md:hidden" style="-webkit-overflow-scrolling: touch; scrollbar-width: none;">
            <div class="flex gap-2 p-3">
                @foreach ($this->categories as $i => $cat)
                    @php $isActive = $selectedCategory === (string) $cat->id; @endphp
                    <button wire:click="setCategory({{ $cat->id }})"
                        class="flex shrink-0 flex-col items-center gap-1.5 rounded-[24px] p-3 transition active:scale-95 {{ $isActive ? $categoryColors[$i % count($categoryColors)] . ' text-ink' : 'bg-surface-soft text-ink/60' }}"
                        style="min-width: 100px;">
                        @if ($cat->image)
                            <img src="{{ str_starts_with($cat->image, 'http') ? $cat->image : asset('storage/' . $cat->image) }}"
                                class="h-10 w-10 rounded-[8px] object-cover" loading="lazy" />
                        @else
                            <div class="flex h-10 w-10 items-center justify-center rounded-[8px] bg-appetite-orange/10">
                                <svg class="h-5 w-5 text-appetite-orange/40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-3.09-3.09a2 2 0 00-2.82 0L6 21"/></svg>
                            </div>
                        @endif
                        <span class="whitespace-nowrap text-[14px] font-[480] {{ $isActive ? 'font-[540]' : '' }}">{{ $cat->name }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mx-auto flex w-full max-w-[1600px] flex-1 gap-6 px-4 py-4 md:px-6 md:py-6">

            <aside class="hidden md:block w-[240px] shrink-0">
                <div class="sticky top-[96px] space-y-6 max-h-[calc(100vh-96px)] overflow-y-auto py-2 pr-1">
                    @foreach ($this->categories as $i => $cat)
                        @php $isActive = $selectedCategory === (string) $cat->id; @endphp
                        <button wire:click="setCategory({{ $cat->id }})"
                            class="flex w-full flex-col items-center gap-2 rounded-[24px] p-3 text-center transition active:scale-[0.98] {{ $isActive ? 'bg-block-cream' . ' text-appetite-orange' : 'text-ink/60 hover:bg-surface-soft' }}">
                            @if ($cat->image)
                                <img src="{{ str_starts_with($cat->image, 'http') ? $cat->image : asset('storage/' . $cat->image) }}"
                                    class="h-16 w-16 rounded-[8px] object-cover" loading="lazy" />
                            @else
                                <div class="flex h-16 w-16 items-center justify-center rounded-[8px] bg-appetite-orange/10">
                                    <svg class="h-8 w-8 text-appetite-orange/30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-3.09-3.09a2 2 0 00-2.82 0L6 21"/></svg>
                                </div>
                            @endif
                            <span class="text-[16px] font-[480] tracking-[-0.10px] {{ $isActive ? 'font-[540]' : '' }}">{{ $cat->name }}</span>
                        </button>
                    @endforeach
                </div>
            </aside>

            <main class="flex-1">
                <div class="grid grid-cols-2 gap-4 sm:gap-5 md:grid-cols-3 lg:grid-cols-4">
                    @forelse ($this->filteredProducts as $product)
                        @php $isInCart = isset($cart[$product->id]); @endphp
                        <button wire:click="openDetail({{ $product->id }})"
                            class="group relative flex flex-col overflow-hidden rounded-[24px] border text-left transition active:scale-[0.98] {{ $isInCart ? 'border-[3px] border-appetite-orange shadow-[0_0_0_2px_rgba(239,212,212,0.3)]' : 'border-hairline hover:border-ink/30' }}">
                            <div class="relative w-full">
                                @if ($product->image)
                                    <img src="{{ str_starts_with($product->image, 'http') ? $product->image : asset('storage/' . $product->image) }}"
                                        class="aspect-square w-full object-cover" loading="lazy" />
                                @else
                                    <div class="flex aspect-square w-full items-center justify-center bg-appetite-orange/5">
                                        <svg class="h-16 w-16 text-appetite-orange/20" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-3.09-3.09a2 2 0 00-2.82 0L6 21"/></svg>
                                    </div>
                                @endif
                                @if ($isInCart)
                                    <span class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-appetite-orange text-[14px] font-[700] text-white shadow-sm">
                                        {{ $cart[$product->id]['qty'] }}
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col items-center p-4">
                                <span class="text-[18px] font-[540] leading-[1.40] text-ink sm:text-[20px] line-clamp-2 text-center">{{ $product->name }}</span>
                                <span class="mt-2 inline-block rounded-[50px] bg-surface-soft px-4 py-2 text-[16px] font-[700] text-ink sm:text-[18px]">
                                    Rp {{ number_format($product->price) }}
                                </span>
                            </div>
                        </button>
                    @empty
                        <div class="col-span-full flex flex-col items-center py-16">
                            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-appetite-orange/10 text-appetite-orange/40">
                                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                            </div>
                            <p class="text-[18px] text-ink/60">Tidak ada menu ditemukan</p>
                        </div>
                    @endforelse
                </div>
            </main>
        </div>

        @if ($selectedProduct)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-overlay-scrim backdrop-blur-sm sm:items-center sm:p-4"
                wire:click.self="closeDetail">
                <div class="w-full max-w-2xl overflow-hidden rounded-t-[24px] bg-canvas sm:max-h-[90vh] sm:rounded-[24px]"
                    @click.stop="" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">

                    <div class="p-3">
                        @if ($selectedProduct->image)
                            <img src="{{ str_starts_with($selectedProduct->image, 'http') ? $selectedProduct->image : asset('storage/' . $selectedProduct->image) }}"
                                class="h-64 w-full rounded-[8px] object-cover sm:h-80" />
                        @else
                            <div class="flex h-64 w-full items-center justify-center rounded-[8px] bg-appetite-orange/10 sm:h-80">
                                <svg class="h-16 w-16 text-appetite-orange/30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-3.09-3.09a2 2 0 00-2.82 0L6 21"/></svg>
                            </div>
                        @endif
                    </div>

                    <div class="px-4 sm:px-6">
                        <h2 class="text-[26px] font-[540] leading-[1.25] tracking-[-0.26px] text-ink">{{ $selectedProduct->name }}</h2>
                        @if ($selectedProduct->description)
                            <p class="mt-1 text-[18px] font-[320] leading-[1.45] text-ink/60">{{ $selectedProduct->description }}</p>
                        @endif
                        <div class="mt-2 text-[24px] font-[700] text-ink">
                            Rp {{ number_format($selectedProduct->price) }}
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-center gap-4 px-4 sm:px-6">
                        <button wire:click="decrementDetailQty" aria-label="Kurangi jumlah"
                            class="flex h-16 w-16 items-center justify-center rounded-full bg-surface-soft text-[24px] font-[700] text-ink transition hover:bg-hairline active:scale-95">
                            &minus;
                        </button>
                        <div class="flex h-16 w-24 items-center justify-center rounded-[24px] bg-surface-soft text-[24px] font-[700] text-ink">
                            {{ $detailQty }}
                        </div>
                        <button wire:click="incrementDetailQty" aria-label="Tambah jumlah"
                            class="flex h-16 w-16 items-center justify-center rounded-full bg-surface-soft text-[24px] font-[700] text-ink transition hover:bg-hairline active:scale-95">
                            +
                        </button>
                    </div>

                    <div class="p-4 sm:p-6">
                        <flux:button variant="primary" class="w-full text-[20px] font-[480] rounded-[50px]! h-[64px]" wire:click="addToCart">
                            TAMBAH &mdash; Rp {{ number_format($selectedProduct->price * $detailQty) }}
                        </flux:button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showCart)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-overlay-scrim backdrop-blur-sm sm:items-center sm:p-4"
                wire:click.self="closeCart">
                <div class="flex w-full max-w-2xl flex-col overflow-hidden rounded-t-[24px] bg-canvas sm:max-h-[90vh] sm:rounded-[24px]"
                    @click.stop="" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">

                    <div class="flex items-center justify-between border-b border-hairline p-4">
                        <h2 class="text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink">Keranjang</h2>
                        <button wire:click="closeCart" aria-label="Tutup keranjang"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-soft text-appetite-orange transition hover:bg-hairline active:scale-95">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4" style="max-height: 40vh;">
                        @foreach ($cart as $productId => $item)
                            <div class="flex items-center justify-between gap-3 border-b border-hairline-soft py-3">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[18px] font-[480] text-ink truncate">{{ $item['name'] }}</div>
                                    <div class="text-[16px] text-ink/60">Rp {{ number_format($item['price']) }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button wire:click="decrementCartItem({{ $productId }})" aria-label="Kurangi"
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-soft text-[18px] font-[700] text-ink transition hover:bg-hairline active:scale-95">
                                        &minus;
                                    </button>
                                    <span class="w-8 text-center text-[18px] font-[700] text-ink">{{ $item['qty'] }}</span>
                                    <button wire:click="incrementCartItem({{ $productId }})" aria-label="Tambah"
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-soft text-[18px] font-[700] text-ink transition hover:bg-hairline active:scale-95">
                                        +
                                    </button>
                                    <button wire:click="removeFromCart({{ $productId }})" aria-label="Hapus item"
                                        class="ml-1 flex h-10 w-10 items-center justify-center rounded-full bg-block-coral text-on-primary transition hover:bg-block-coral/80 active:scale-95">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                                <div class="w-24 text-right text-[18px] font-[700] text-ink">
                                    Rp {{ number_format($item['price'] * $item['qty']) }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mx-4 mt-2 rounded-[24px] bg-surface-soft p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-[20px] font-[540] text-ink">Total</span>
                            <span class="text-[24px] font-[700] text-ink">Rp {{ number_format($this->total) }}</span>
                        </div>
                    </div>

                    <div class="space-y-4 p-4">
                        <div>
                            <label class="mb-2 block text-[16px] font-[480] text-ink">Nama</label>
                            <flux:input wire:model="customerName" placeholder="Nama Anda" class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
                        </div>
                        <div>
                            <label class="mb-2 block text-[16px] font-[480] text-ink">No. HP / WA</label>
                            <flux:input wire:model="customerPhone" placeholder="0812..." class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
                        </div>
                    </div>

                    <div class="p-4 pt-0">
                        <flux:button variant="primary" class="w-full text-[20px] font-[480] rounded-[50px]! h-[64px]" wire:click="checkout">
                            PESAN &mdash; Rp {{ number_format($this->total) }}
                        </flux:button>
                    </div>
                </div>
            </div>
        @endif

        @if ($showUserMenu)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-overlay-scrim backdrop-blur-sm sm:items-center sm:p-4"
                wire:click.self="closeUserMenu">
                <div class="w-full max-w-2xl overflow-hidden rounded-t-[24px] bg-canvas sm:max-h-[90vh] sm:rounded-[24px]"
                    @click.stop="" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100">

                    <div class="flex items-center justify-between border-b border-hairline p-4">
                        <h2 class="text-[26px] font-[540] leading-[1.35] tracking-[-0.26px] text-ink">Profil Saya</h2>
                        <button wire:click="closeUserMenu" aria-label="Tutup profil"
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-surface-soft text-appetite-orange transition hover:bg-hairline active:scale-95">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="space-y-4 p-4">
                        <div>
                            <label class="mb-2 block text-[16px] font-[480] text-ink">Nama</label>
                            <flux:input wire:model="customerName" placeholder="Nama Anda" class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
                        </div>
                        <div>
                            <label class="mb-2 block text-[16px] font-[480] text-ink">No. HP / WA</label>
                            <flux:input wire:model="customerPhone" type="tel" placeholder="0812..." class="h-[56px] text-[18px]" class:input="h-[56px] text-[18px] text-ink!" />
                        </div>
                    </div>

                    <div class="p-4 pt-0">
                        <flux:button variant="primary" class="w-full text-[20px] font-[480] rounded-[50px]! h-[64px]" wire:click="saveUserProfile">
                            SIMPAN PERUBAHAN
                        </flux:button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
