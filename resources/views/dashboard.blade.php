<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div>
            <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
                {{ __('Dashboard') }}
            </p>
        </div>

        <livewire:dashboard-summary />
    </div>
</x-layouts::app>
