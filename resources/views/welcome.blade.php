<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ __('Welcome') }} - {{ config('app.name', 'Sajian') }}</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink antialiased">

    {{-- Top Nav --}}
    <header class="sticky top-0 z-50 bg-canvas">
        <div class="mx-auto flex h-14 max-w-[1280px] items-center justify-between px-8">
            <a href="/" class="text-[20px] font-[480] tracking-[-0.10px]">
                {{ config('app.name', 'Sajian') }}
            </a>

            @if (Route::has('login'))
                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" wire:navigate
                           class="rounded-[50px] bg-ink px-5 py-[10px] text-[20px] font-[480] leading-[1.40] tracking-[-0.10px] text-on-primary">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" wire:navigate
                           class="rounded-[50px] bg-canvas px-5 py-[10px] text-[20px] font-[480] leading-[1.40] tracking-[-0.10px] text-ink">
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" wire:navigate
                               class="rounded-[50px] bg-ink px-5 py-[10px] text-[20px] font-[480] leading-[1.40] tracking-[-0.10px] text-on-primary">
                                Get started
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="mx-auto max-w-[1280px] px-8 pt-[96px] pb-[96px]">
        <div class="mx-auto max-w-[800px] text-center">
            <h1 class="text-[64px] font-[340] leading-[1.10] tracking-[-0.96px]">
                {{ __('The smart POS for modern kitchens') }}
            </h1>
            <p class="mx-auto mt-6 max-w-[560px] text-[20px] font-[330] leading-[1.40] tracking-[-0.14px]">
                {{ __('Manage orders, track inventory, and grow your restaurant business — all from one beautifully simple dashboard.') }}
            </p>
            <div class="mt-8 flex items-center justify-center gap-4">
                <a href="{{ Route::has('register') ? route('register') : route('login') }}" wire:navigate
                   class="rounded-[50px] bg-ink px-6 py-[10px] text-[20px] font-[480] leading-[1.40] tracking-[-0.10px] text-on-primary">
                    {{ __('Get started for free') }}
                </a>
                <a href="#features"
                   class="rounded-[50px] bg-canvas px-6 py-[10px] text-[20px] font-[480] leading-[1.40] tracking-[-0.10px] text-ink">
                    {{ __('Learn more') }}
                </a>
            </div>
        </div>
    </section>

    {{-- Features — Lime Block --}}
    <section id="features" class="mx-auto max-w-[1280px] px-8">
        <div class="rounded-[24px] bg-block-lime p-[48px]">
            <div class="mx-auto max-w-[720px] text-center">
                <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px]">
                    {{ __('Why Sajian?') }}
                </p>
                <h2 class="mt-4 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px]">
                    {{ __('Everything you need to run a restaurant') }}
                </h2>
                <p class="mt-4 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                    {{ __('From the cashier counter to the kitchen, Sajian keeps every order flowing smoothly so you can focus on what matters most — great food.') }}
                </p>
            </div>

            <div class="mt-12 grid gap-8 md:grid-cols-3">
                <div class="rounded-[8px] bg-canvas/60 p-6">
                    <h3 class="text-[24px] font-[700] leading-[1.45]">{{ __('POS Cashier') }}</h3>
                    <p class="mt-2 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                        {{ __('Fast, responsive point-of-sale interface. Add items, apply discounts, and process payments in seconds.') }}
                    </p>
                </div>
                <div class="rounded-[8px] bg-canvas/60 p-6">
                    <h3 class="text-[24px] font-[700] leading-[1.45]">{{ __('Online Orders') }}</h3>
                    <p class="mt-2 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                        {{ __('Your own branded online menu. Customers can browse, order, and pay — you get notified instantly.') }}
                    </p>
                </div>
                <div class="rounded-[8px] bg-canvas/60 p-6">
                    <h3 class="text-[24px] font-[700] leading-[1.45]">{{ __('Smart Reports') }}</h3>
                    <p class="mt-2 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                        {{ __('Revenue tracking, profit analysis, and top-selling items. Know your numbers without spreadsheets.') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="h-[96px]"></div>

    {{-- For Restaurants — Lilac Block --}}
    <section class="mx-auto max-w-[1280px] px-8">
        <div class="rounded-[24px] bg-block-lilac p-[48px]">
            <div class="mx-auto max-w-[720px] text-center">
                <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px]">
                    {{ __('Built for') }}
                </p>
                <h2 class="mt-4 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px]">
                    {{ __('Small restaurants, big ambitions') }}
                </h2>
                <p class="mt-4 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                    {{ __('Whether you run a cozy cafe, a busy food stall, or a growing chain — Sajian scales with you. One flat price, all features included.') }}
                </p>
            </div>
        </div>
    </section>

    <div class="h-[96px]"></div>

    {{-- Pricing — Mint Block --}}
    <section class="mx-auto max-w-[1280px] px-8">
        <div class="rounded-[24px] bg-block-mint p-[48px]">
            <div class="mx-auto max-w-[720px] text-center">
                <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px]">
                    {{ __('Pricing') }}
                </p>
                <h2 class="mt-4 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px]">
                    {{ __('Simple, transparent pricing') }}
                </h2>
                <p class="mt-4 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                    {{ __('No hidden fees. No per-transaction charges. Just one affordable price for everything.') }}
                </p>

                <div class="mt-8 flex items-center justify-center">
                    <a href="{{ Route::has('register') ? route('register') : route('login') }}" wire:navigate
                       class="rounded-[50px] bg-ink px-6 py-[10px] text-[20px] font-[480] leading-[1.40] tracking-[-0.10px] text-on-primary">
                        {{ __('Start free trial') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    <div class="h-[96px]"></div>

    {{-- Testimonials — Cream Block --}}
    <section class="mx-auto max-w-[1280px] px-8">
        <div class="rounded-[24px] bg-block-cream p-[48px]">
            <div class="mx-auto max-w-[720px] text-center">
                <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px]">
                    {{ __('Loved by chefs') }}
                </p>
                <h2 class="mt-4 text-[26px] font-[540] leading-[1.35] tracking-[-0.26px]">
                    {{ __('Join hundreds of restaurants already using Sajian') }}
                </h2>
                <p class="mt-4 text-[18px] font-[320] leading-[1.45] tracking-[-0.26px]">
                    {{ __('Faster service, fewer mistakes, happier customers. That is what Sajian delivers every day.') }}
                </p>
            </div>
        </div>
    </section>

    <div class="h-[96px]"></div>

    {{-- Footer --}}
    <footer class="bg-canvas py-[96px]">
        <div class="mx-auto max-w-[1280px] px-8">
            <div class="flex flex-col items-center gap-6 text-center">
                <a href="/" class="text-[24px] font-[700] leading-[1.45]">
                    {{ config('app.name', 'Sajian') }}
                </a>
                <nav class="flex gap-6">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ route('dashboard') }}" wire:navigate
                               class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" wire:navigate
                               class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                                Log in
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" wire:navigate
                                   class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink">
                                    Register
                                </a>
                            @endif
                        @endauth
                    @endif
                </nav>
                <p class="font-mono text-[12px] font-[400] uppercase leading-[1.00] tracking-[0.60px] text-ink">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Sajian') }}. {{ __('All rights reserved.') }}
                </p>
            </div>
        </div>
    </footer>

    @fluxScripts
</body>
</html>
