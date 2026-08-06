<?php

use App\Models\Order;
use Livewire\Component;

new class extends Component {
    public function getSummaryProperty(): array
    {
        return [
            'waiting' => $this->queueSummary('waiting'),
            'processing' => $this->queueSummary('processing'),
            'doneOnline' => $this->doneSummary('online'),
            'doneOffline' => $this->doneSummary('onsite'),
        ];
    }

    protected function queueSummary(string $status): array
    {
        return $this->summarize(
            Order::where('type', 'online')->where('order_status', $status)
        );
    }

    protected function doneSummary(string $type): array
    {
        return $this->summarize(
            Order::where('type', $type)
                ->where('order_status', 'success')
                ->whereDate('created_at', today())
        );
    }

    protected function summarize($query): array
    {
        return [
            'count' => (clone $query)->count(),
            'total' => (clone $query)->sum('final_price'),
        ];
    }
}; ?>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4" wire:poll.30s>
    <a href="{{ route('admin.orders', ['status' => 'waiting']) }}"
        class="block rounded-[8px] bg-yellow-400/20 p-6 transition hover:bg-yellow-400/30 active:scale-[0.98]">
        <div class="flex items-center gap-2">
            <span class="text-[14px] font-[330] leading-[1.45] tracking-[-0.14px] text-yellow-600">{{ __('Pesanan Online Baru') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <div class="text-[28px] font-[700] leading-[1.45] text-yellow-400">{{ $this->summary['waiting']['count'] }}</div>
            <div class="text-2xl text-yellow-700">(Rp {{ number_format($this->summary['waiting']['total']) }})</div>
        </div>
    </a>

    <a href="{{ route('admin.orders', ['status' => 'processing']) }}"
        class="block rounded-[8px] bg-blue-500/20 p-6 transition hover:bg-blue-500/30 active:scale-[0.98]">
        <div class="flex items-center gap-2">
            <span class="text-[14px] font-[330] leading-[1.45] tracking-[-0.14px] text-blue-700">{{ __('Pesanan Online Diproses') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <div class="text-[28px] font-[700] leading-[1.45] text-blue-500">{{ $this->summary['processing']['count'] }}</div>
            <div class="text-2xl text-blue-800">(Rp {{ number_format($this->summary['processing']['total']) }})</div>
        </div>
    </a>

    <a href="{{ route('admin.history', ['type' => 'online']) }}"
        class="block rounded-[8px] bg-green-500/20 p-6 transition hover:bg-green-500/30 active:scale-[0.98]">
        <div class="flex items-center gap-2">
            <span class="text-[14px] font-[330] leading-[1.45] tracking-[-0.14px] text-green-700">{{ __('Selesai Online (Hari Ini)') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <div class="text-[28px] font-[700] leading-[1.45] text-green-500">{{ $this->summary['doneOnline']['count'] }}</div>
            <div class="text-2xl text-green-800">(Rp {{ number_format($this->summary['doneOnline']['total']) }})</div>
        </div>
    </a>

    <a href="{{ route('admin.history', ['type' => 'onsite']) }}"
        class="block rounded-[8px] bg-green-500/20 p-6 transition hover:bg-green-500/30 active:scale-[0.98]">
        <div class="flex items-center gap-2">
            <span class="text-[14px] font-[330] leading-[1.45] tracking-[-0.14px] text-green-700">{{ __('Selesai Offline (Hari Ini)') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <div class="text-[28px] font-[700] leading-[1.45] text-green-500">{{ $this->summary['doneOffline']['count'] }}</div>
            <div class="text-2xl text-green-800">(Rp {{ number_format($this->summary['doneOffline']['total']) }})</div>
        </div>
    </a>
</div>
