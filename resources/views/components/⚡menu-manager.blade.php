<?php

use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination, WithFileUploads;

    public string $search = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public $newImage = null;
    public ?string $existingImage = null;
    public int $stock = 0;
    public int $dailyStock = 0;
    public int $cogs = 0;
    public int $price = 0;
    public bool $isActive = true;
    public ?int $categoryId = null;

    #[Computed]
    public function products()
    {
        $search = str_replace(['%', '_'], ['\%', '\_'], $this->search);

        return Product::query()
            ->with('category')
            ->when($this->search, fn($q) => $q->where('name', 'ilike',"%{$search}%"))
            ->orderBy('name')
            ->paginate(15);
    }

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(Product $product): void
    {
        $this->editingId = $product->id;
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->existingImage = $product->image;
        $this->stock = $product->stock;
        $this->dailyStock = $product->daily_stock;
        $this->cogs = $product->cogs;
        $this->price = $product->price;
        $this->isActive = $product->is_active;
        $this->categoryId = $product->category_id;
        $this->showForm = true;
    }

    public function removeImage(): void
    {
        $this->newImage = null;
        $this->existingImage = null;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'newImage' => 'nullable|image|max:2048',
            'stock' => 'required|integer|min:0',
            'dailyStock' => 'required|integer|min:0',
            'cogs' => 'required|integer|min:0',
            'price' => 'required|integer|min:0',
            'categoryId' => 'nullable|exists:categories,id',
        ]);

        $data = [
            ...$validated,
            'daily_stock' => $validated['dailyStock'],
            'category_id' => $validated['categoryId'],
            'is_active' => $this->isActive,
        ];

        if ($this->newImage) {
            if ($this->editingId && $this->existingImage) {
                Storage::disk('public')->delete($this->existingImage);
            }
            $data['image'] = $this->newImage->store('products', 'public');
        } elseif ($this->editingId && $this->existingImage === null) {
            if ($this->editingId) {
                $product = Product::find($this->editingId);
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
            }
            $data['image'] = null;
        } else {
            unset($data['newImage']);
        }

        if ($this->editingId) {
            Product::find($this->editingId)->update($data);
            Flux::toast(variant: 'success', text: 'Menu berhasil diperbarui.');
        } else {
            Product::create($data);
            Flux::toast(variant: 'success', text: 'Menu berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function delete(Product $product): void
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();
        Flux::toast(variant: 'success', text: 'Menu berhasil dihapus.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'description', 'newImage', 'existingImage', 'stock', 'dailyStock', 'cogs', 'price', 'categoryId']);
        $this->isActive = true;
    }
}; ?>

<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
                {{ __('Manajemen Menu') }}
            </p>
            <flux:subheading>Kelola produk dan stok menu</flux:subheading>
        </div>
        <flux:button variant="primary" class="rounded-[50px]!" wire:click="openCreate">Tambah Menu</flux:button>
    </div>

    <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari menu..." class="mb-4 max-w-2xl" />

    @if ($showForm)
        <form wire:submit="save" class="mb-6 rounded-[24px] border border-hairline bg-canvas p-6">
            <flux:heading size="lg" class="mb-4">{{ $editingId ? 'Edit' : 'Tambah' }} Menu</flux:heading>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <flux:input wire:model="name" label="Nama Menu" required />
                </div>
                <div class="md:col-span-2">
                    <flux:textarea wire:model="description" label="Deskripsi" />
                </div>

                <div>
                    <div class="mb-1 text-sm font-medium">Gambar Menu</div>
                    <input type="file" wire:model="newImage" accept="image/*"
                        class="block w-full rounded-[8px] border border-hairline bg-canvas text-sm file:mr-3 file:rounded-[6px] file:border-0 file:bg-surface-soft file:px-3 file:py-1.5 file:text-sm" />
                    <div wire:loading wire:target="newImage" class="mt-1 text-xs text-ink/60">Uploading...</div>

                    @if ($newImage)
                        <div class="mt-2 flex items-center gap-2">
                            <img src="{{ $newImage->temporaryUrl() }}" class="h-20 w-20 rounded-[8px] object-cover" />
                            <button type="button" wire:click="$set('newImage', null)" class="text-xs text-red-500">&times; Hapus</button>
                        </div>
                    @elseif ($existingImage)
                        <div class="mt-2 flex items-center gap-2">
                            <img src="{{ asset('storage/' . $existingImage) }}" class="h-20 w-20 rounded-[8px] object-cover" />
                            <button type="button" wire:click="removeImage" class="text-xs text-red-500">&times; Hapus</button>
                        </div>
                    @endif

                    @error('newImage')
                        <div class="mt-1 text-xs text-red-500">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <flux:select wire:model="categoryId" label="Kategori">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </flux:select>
                </div>

                <flux:input wire:model="price" label="Harga Jual" type="number" required />
                <flux:input wire:model="cogs" label="Harga Modal (COGS)" type="number" required />
                <flux:input wire:model="stock" label="Stok" type="number" required />
                <flux:input wire:model="dailyStock" label="Stok Harian" type="number" required />
            </div>

            <div class="mt-4">
                <flux:checkbox wire:model="isActive" label="Aktif" />
            </div>

            <div class="mt-4 flex gap-2">
                <flux:button variant="primary" type="submit" class="rounded-[50px]!">Simpan</flux:button>
                <flux:button wire:click="cancel" class="rounded-[50px]!">Batal</flux:button>
            </div>
        </form>
    @endif

    <div class="overflow-x-auto rounded-[24px] border border-hairline">
        <table class="w-full">
            <thead>
                <tr class="border-b border-hairline bg-canvas">
                    <th class="p-3 text-left text-sm font-[480]">Gambar</th>
                    <th class="p-3 text-left text-sm font-[480]">Nama</th>
                    <th class="p-3 text-left text-sm font-[480]">Kategori</th>
                    <th class="p-3 text-left text-sm font-[480]">Harga</th>
                    <th class="p-3 text-left text-sm font-[480]">Modal</th>
                    <th class="p-3 text-left text-sm font-[480]">Stok</th>
                    <th class="p-3 text-left text-sm font-[480]">Status</th>
                    <th class="p-3 text-right text-sm font-[480]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft">
                @forelse ($this->products as $product)
                    <tr class="hover:bg-surface-soft">
                        <td class="p-3">
                            @if ($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" class="h-10 w-10 rounded-[6px] object-cover" />
                            @else
                                <div class="flex h-10 w-10 items-center justify-center rounded-[6px] bg-surface-soft text-xs text-ink/40">-</div>
                            @endif
                        </td>
                        <td class="p-3">
                            <div class="font-[480] text-ink">{{ $product->name }}</div>
                            @if ($product->description)
                                <div class="text-xs text-ink/60">{{ Str::limit($product->description, 60) }}</div>
                            @endif
                        </td>
                        <td class="p-3 text-sm text-ink/60">{{ $product->category?->name ?? '-' }}</td>
                        <td class="p-3 text-ink">Rp {{ number_format($product->price) }}</td>
                        <td class="p-3 text-ink">Rp {{ number_format($product->cogs) }}</td>
                        <td class="p-3 text-ink">
                            <div>{{ $product->stock }}</div>
                            <div class="text-xs text-ink/60">Harian: {{ $product->daily_stock }}</div>
                        </td>
                        <td class="p-3">
                            @if ($product->is_active && $product->stock > 0)
                                <flux:badge color="green">Tersedia</flux:badge>
                            @elseif ($product->is_active)
                                <flux:badge color="yellow">Habis</flux:badge>
                            @else
                                <flux:badge>Nonaktif</flux:badge>
                            @endif
                        </td>
                        <td class="p-3 text-right">
                            <flux:button size="sm" class="rounded-[50px]!" wire:click="openEdit({{ $product->id }})">Edit</flux:button>
                            <flux:button size="sm" variant="danger" class="rounded-[50px]!" wire:click="delete({{ $product->id }})"
                                wire:confirm="Yakin hapus menu ini?">Hapus</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-ink/60">Belum ada menu. Tambahkan menu pertama.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->products->links() }}
    </div>
</div>
