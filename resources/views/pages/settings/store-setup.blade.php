<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pengaturan Toko')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Pengaturan Toko') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Toko')" :subheading="__('Atur informasi toko Anda')">
        <livewire:onboarding-setup redirect-after-save="store-setup.edit" />
    </x-pages::settings.layout>
</section>
