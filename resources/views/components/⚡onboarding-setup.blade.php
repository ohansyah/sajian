<?php

use App\Models\GeneralSetting;
use Flux\Flux;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $storeName = 'Sajian';
    public string $storeTagline = '';
    public string $storeAddress = '';
    public string $storePhone = '';
    public $newLogo = null;
    public ?string $existingLogo = null;
    public string $redirectAfterSave = 'dashboard';

    public function mount(string $redirectAfterSave = 'dashboard'): void
    {
        $this->redirectAfterSave = $redirectAfterSave;
        $this->storeName = GeneralSetting::get('store_name', 'Sajian');
        $this->storeTagline = GeneralSetting::get('store_tagline', '');
        $this->storeAddress = GeneralSetting::get('store_address', '');
        $this->storePhone = GeneralSetting::get('store_phone', '');
        $this->existingLogo = GeneralSetting::get('store_logo');
    }

    public function removeLogo(): void
    {
        $this->newLogo = null;
        $this->existingLogo = null;
    }

    public function save(): void
    {
        $this->validate([
            'storeName' => 'required|string|max:255',
            'storeTagline' => 'nullable|string|max:255',
            'storeAddress' => 'nullable|string|max:500',
            'storePhone' => 'nullable|string|max:20',
            'newLogo' => 'nullable|image|max:2048',
        ]);

        $logoPath = $this->existingLogo;

        if ($this->newLogo) {
            $logoPath = $this->newLogo->store('logos', 'public');
        } elseif ($this->existingLogo === null) {
            $logoPath = null;
        }

        GeneralSetting::set('store_name', $this->storeName);
        GeneralSetting::set('store_tagline', $this->storeTagline ?: null);
        GeneralSetting::set('store_address', $this->storeAddress ?: null);
        GeneralSetting::set('store_phone', $this->storePhone ?: null);
        GeneralSetting::set('store_logo', $logoPath);
        GeneralSetting::set('on_boarding', implode(',', [
            $this->storeName,
            $this->storeTagline,
            $this->storeAddress,
            $this->storePhone,
            $logoPath ?? '',
        ]));

        Flux::toast(variant: 'success', text: 'Pengaturan toko berhasil disimpan.');

        $this->redirectRoute($this->redirectAfterSave);
    }
}; ?>

<div>
    <div class="mb-6">
        <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
            {{ __('Pengaturan Toko') }}
        </p>
        <flux:subheading>{{ __('Atur informasi toko Anda') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="space-y-4">
            <flux:input
                wire:model="storeName"
                label="Nama Toko"
                required
                placeholder="Contoh: Sajian"
            />

            <flux:input
                wire:model="storeTagline"
                label="Tagline"
                placeholder="Contoh: Masakan Rumahan Nikmat"
            />

            <flux:textarea
                wire:model="storeAddress"
                label="Alamat"
                rows="3"
                placeholder="Alamat lengkap toko"
            />

            <flux:input
                wire:model="storePhone"
                label="No. WhatsApp"
                placeholder="08123456789"
            />

            <div>
                <div class="mb-1 text-sm font-medium">Logo Toko</div>
                <input type="file" wire:model="newLogo" accept="image/*"
                    class="block w-full rounded-[8px] border border-hairline bg-canvas text-sm file:mr-3 file:rounded-[6px] file:border-0 file:bg-surface-soft file:px-3 file:py-1.5 file:text-sm" />
                <div wire:loading wire:target="newLogo" class="mt-1 text-xs text-ink/60">Uploading...</div>

                @if ($newLogo)
                    <div class="mt-2 flex items-center gap-2">
                        <img src="{{ $newLogo->temporaryUrl() }}" class="h-20 w-20 rounded-[8px] object-cover" />
                        <button type="button" wire:click="removeLogo" class="text-xs text-red-500">&times; Hapus</button>
                    </div>
                @elseif ($existingLogo)
                    <div class="mt-2 flex items-center gap-2">
                        <img src="{{ str_starts_with($existingLogo, 'http') ? $existingLogo : asset('storage/' . $existingLogo) }}" class="h-20 w-20 rounded-[8px] object-cover" />
                        <button type="button" wire:click="removeLogo" class="text-xs text-red-500">&times; Hapus</button>
                    </div>
                @endif

                @error('newLogo')
                    <div class="mt-1 text-xs text-red-500">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="flex gap-2">
            <flux:button variant="primary" type="submit" class="rounded-[50px]!">
                {{ $redirectAfterSave === 'dashboard' ? __('Simpan & Mulai') : __('Simpan') }}
            </flux:button>
        </div>
    </form>
</div>
