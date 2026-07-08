<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Appearance settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('The application uses a clean, light theme.')">
        <p class="text-[16px] font-[330] leading-[1.45] tracking-[-0.14px] text-ink/60">
            {{ __('The Sajian POS application is designed with a consistent light theme for optimal readability in food service environments.') }}
        </p>
    </x-pages::settings.layout>
</section>
