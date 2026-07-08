<?php

use App\Models\Category;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination, WithFileUploads;

    public string $name = '';
    public $newImage = null;
    public ?string $existingImage = null;
    public ?int $editingId = null;
    public bool $showForm = false;

    public function getCategoriesProperty()
    {
        return Category::orderBy('name')->paginate(15);
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEdit(Category $category): void
    {
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->existingImage = $category->image;
        $this->showForm = true;
    }

    public function removeImage(): void
    {
        $this->newImage = null;
        $this->existingImage = null;
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:255|unique:categories,name' . ($this->editingId ? ',' . $this->editingId : ''),
            'newImage' => 'nullable|image|max:2048',
        ]);

        $data = [
            'name' => $this->name,
            'slug' => Str::slug($this->name),
        ];

        if ($this->newImage) {
            if ($this->editingId && $this->existingImage && ! str_starts_with($this->existingImage, 'http')) {
                Storage::disk('public')->delete($this->existingImage);
            }
            $data['image'] = $this->newImage->store('categories', 'public');
        } elseif ($this->editingId && $this->existingImage === null) {
            if ($this->editingId) {
                $cat = Category::find($this->editingId);
                if ($cat->image && ! str_starts_with($cat->image, 'http')) {
                    Storage::disk('public')->delete($cat->image);
                }
            }
            $data['image'] = null;
        }

        if ($this->editingId) {
            Category::find($this->editingId)->update($data);
            Flux::toast(variant: 'success', text: 'Kategori berhasil diperbarui.');
        } else {
            Category::create($data);
            Flux::toast(variant: 'success', text: 'Kategori berhasil ditambahkan.');
        }

        $this->resetForm();
    }

    public function delete(Category $category): void
    {
        if ($category->image && ! str_starts_with($category->image, 'http')) {
            Storage::disk('public')->delete($category->image);
        }
        $category->delete();
        Flux::toast(variant: 'success', text: 'Kategori berhasil dihapus.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'newImage', 'existingImage']);
    }
}; ?>

<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="font-mono text-[18px] font-[400] uppercase leading-[1.30] tracking-[0.54px] text-ink">
                {{ __('Kategori') }}
            </p>
            <flux:subheading>Kelola kategori menu</flux:subheading>
        </div>
        <flux:button variant="primary" class="rounded-[50px]!" wire:click="openCreate">Tambah Kategori</flux:button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mb-6 rounded-[24px] border border-hairline bg-canvas p-6">
            <flux:heading size="lg" class="mb-4">{{ $editingId ? 'Edit' : 'Tambah' }} Kategori</flux:heading>
            <div class="space-y-4">
                <flux:input wire:model="name" label="Nama Kategori" required placeholder="Contoh: Makanan" />

                <div>
                    <div class="mb-1 text-sm font-medium">Gambar Kategori</div>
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
                            <img src="{{ str_starts_with($existingImage, 'http') ? $existingImage : asset('storage/' . $existingImage) }}" class="h-20 w-20 rounded-[8px] object-cover" />
                            <button type="button" wire:click="removeImage" class="text-xs text-red-500">&times; Hapus</button>
                        </div>
                    @endif

                    @error('newImage')
                        <div class="mt-1 text-xs text-red-500">{{ $message }}</div>
                    @enderror
                </div>

                <div class="flex gap-2">
                    <flux:button variant="primary" type="submit" class="rounded-[50px]!">Simpan</flux:button>
                    <flux:button wire:click="cancel" class="rounded-[50px]!">Batal</flux:button>
                </div>
            </div>
        </form>
    @endif

    <div class="overflow-x-auto rounded-[24px] border border-hairline">
        <table class="w-full">
            <thead>
                <tr class="border-b border-hairline bg-canvas">
                    <th class="p-3 text-left text-sm font-[480]">Gambar</th>
                    <th class="p-3 text-left text-sm font-[480]">Nama Kategori</th>
                    <th class="p-3 text-left text-sm font-[480]">Slug</th>
                    <th class="p-3 text-left text-sm font-[480]">Produk</th>
                    <th class="p-3 text-right text-sm font-[480]">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft">
                @forelse ($this->categories as $category)
                    <tr class="hover:bg-surface-soft">
                        <td class="p-3">
                            @if ($category->image)
                                <img src="{{ str_starts_with($category->image, 'http') ? $category->image : asset('storage/' . $category->image) }}" class="h-10 w-10 rounded-[6px] object-cover" />
                            @else
                                <div class="flex h-10 w-10 items-center justify-center rounded-[6px] bg-surface-soft text-xs text-ink/40">-</div>
                            @endif
                        </td>
                        <td class="p-3 font-[480] text-ink">{{ $category->name }}</td>
                        <td class="p-3 text-sm text-ink/60">{{ $category->slug }}</td>
                        <td class="p-3 text-sm text-ink">{{ $category->products_count ?? $category->products()->count() }}</td>
                        <td class="p-3 text-right">
                            <flux:button size="sm" class="rounded-[50px]!" wire:click="openEdit({{ $category->id }})">Edit</flux:button>
                            <flux:button size="sm" variant="danger" class="rounded-[50px]!" wire:click="delete({{ $category->id }})"
                                wire:confirm="Yakin hapus kategori '{{ $category->name }}'?">Hapus</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-ink/60">Belum ada kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $this->categories->links() }}
    </div>
</div>
