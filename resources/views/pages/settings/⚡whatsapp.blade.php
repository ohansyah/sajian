<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('WhatsApp settings')] class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('WhatsApp settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('WhatsApp')" :subheading="__('Manage your WhatsApp integration')">
        <div class="my-6 space-y-6">
            <flux:text>{{ __('Access the WhatsApp dashboard to manage sessions, send messages, and view chat history.') }}</flux:text>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" :href="route('whatsapp.ui.dashboard')" class="rounded-[50px]!">
                    {{ __('Open WhatsApp Dashboard') }}
                </flux:button>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
