@php
    $storeName = \App\Models\GeneralSetting::get('store_name', 'Sajian');
    $storeLogo = \App\Models\GeneralSetting::get('store_logo');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <header class="sticky top-0 z-40 border-b border-hairline bg-canvas">
            <div class="flex h-16 items-center gap-6 px-4 lg:px-6">
                <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2.5" wire:navigate>
                    @if ($storeLogo)
                        <img src="{{ asset('storage/' . $storeLogo) }}" class="size-8 rounded-md object-cover" alt="{{ $storeName }}" />
                    @else
                        <span class="flex size-8 items-center justify-center rounded-md bg-accent text-accent-foreground">
                            <x-app-logo-icon class="size-5 fill-current text-white" />
                        </span>
                    @endif
                    <span class="text-[18px] font-[540] tracking-[-0.18px] text-appetite-orange">{{ $storeName }}</span>
                </a>

                <flux:navbar class="hidden lg:flex">
                    <flux:navbar.item icon="home" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')" wire:navigate>
                        Dashboard
                    </flux:navbar.item>
                    <flux:navbar.item icon="shopping-cart" href="{{ route('admin.cashier') }}" :current="request()->routeIs('admin.cashier')" wire:navigate>
                        Kasir
                    </flux:navbar.item>
                    <flux:navbar.item icon="clipboard-document-list" href="{{ route('admin.orders') }}" :current="request()->routeIs('admin.orders')" wire:navigate>
                        Pesanan Online
                    </flux:navbar.item>
                    <flux:navbar.item icon="queue-list" href="{{ route('admin.menu') }}" :current="request()->routeIs('admin.menu')" wire:navigate>
                        Menu
                    </flux:navbar.item>
                    <flux:navbar.item icon="tag" href="{{ route('admin.categories') }}" :current="request()->routeIs('admin.categories')" wire:navigate>
                        Kategori
                    </flux:navbar.item>
                    <flux:navbar.item icon="clock" href="{{ route('admin.history') }}" :current="request()->routeIs('admin.history')" wire:navigate>
                        Riwayat
                    </flux:navbar.item>
                    <flux:navbar.item icon="chart-bar" href="{{ route('admin.reports') }}" :current="request()->routeIs('admin.reports')" wire:navigate>
                        Laporan
                    </flux:navbar.item>
                </flux:navbar>

                <flux:spacer />

                <a href="/" target="_blank" class="hidden shrink-0 items-center gap-2 text-[14px] font-[480] text-ink/60 transition hover:text-ink lg:flex">
                    <flux:icon icon="link" class="size-4" />
                    Lihat Toko
                </a>

                <flux:dropdown position="bottom" align="end">
                    <flux:profile
                        :name="auth()->user()->name"
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                    />

                    <flux:menu>
                        <flux:menu.radio.group>
                            <div class="p-0 text-sm font-normal">
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <flux:avatar
                                        :name="auth()->user()->name"
                                        :initials="auth()->user()->initials()"
                                    />
                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                        <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                    </div>
                                </div>
                            </div>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <flux:menu.radio.group>
                            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                {{ __('Settings') }}
                            </flux:menu.item>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item
                                as="button"
                                type="submit"
                                icon="arrow-right-start-on-rectangle"
                                class="w-full cursor-pointer"
                                data-test="logout-button"
                            >
                                {{ __('Log out') }}
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </div>

            {{-- Mobile nav --}}
            <div class="border-t border-hairline-soft lg:hidden">
                <flux:navbar scrollable class="px-4 py-2">
                    <flux:navbar.item icon="home" href="{{ route('dashboard') }}" :current="request()->routeIs('dashboard')" wire:navigate>
                        Dashboard
                    </flux:navbar.item>
                    <flux:navbar.item icon="shopping-cart" href="{{ route('admin.cashier') }}" :current="request()->routeIs('admin.cashier')" wire:navigate>
                        Kasir
                    </flux:navbar.item>
                    <flux:navbar.item icon="clipboard-document-list" href="{{ route('admin.orders') }}" :current="request()->routeIs('admin.orders')" wire:navigate>
                        Pesanan Online
                    </flux:navbar.item>
                    <flux:navbar.item icon="queue-list" href="{{ route('admin.menu') }}" :current="request()->routeIs('admin.menu')" wire:navigate>
                        Menu
                    </flux:navbar.item>
                    <flux:navbar.item icon="tag" href="{{ route('admin.categories') }}" :current="request()->routeIs('admin.categories')" wire:navigate>
                        Kategori
                    </flux:navbar.item>
                    <flux:navbar.item icon="clock" href="{{ route('admin.history') }}" :current="request()->routeIs('admin.history')" wire:navigate>
                        Riwayat
                    </flux:navbar.item>
                    <flux:navbar.item icon="chart-bar" href="{{ route('admin.reports') }}" :current="request()->routeIs('admin.reports')" wire:navigate>
                        Laporan
                    </flux:navbar.item>
                </flux:navbar>
            </div>
        </header>

        <main class="px-4 py-6 lg:px-12">
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
