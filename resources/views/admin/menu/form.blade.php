@extends('layouts.admin', ['title' => $item->exists ? 'Edit: '.$item->name : 'Add menu item'])

@section('back')
    <a href="{{ route('admin.menu.index') }}" class="btn-light btn-sm">← Menu</a>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $item->exists ? route('admin.menu.update', $item) : route('admin.menu.store') }}"
      class="card mx-auto max-w-3xl space-y-5 p-6">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Name</label><input name="name" value="{{ old('name', $item->name) }}" required class="input"></div>
        <div>
            <label class="label">Category</label>
            <x-select name="category_id"
                      :options="$categories->pluck('name', 'id')->all()"
                      :value="old('category_id', $item->category_id ?? $categories->first()?->id)"
                      placeholder="" />
        </div>
        <div><label class="label">Price ({{ \App\Models\Setting::get('currency') }})</label><input name="price" type="number" step="0.01" min="0" value="{{ old('price', $item->price) }}" required class="input"></div>
        <div class="sm:col-span-2"><label class="label">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $item->description) }}</textarea></div>
        <div><label class="label">Prep time</label><input name="prep_time" value="{{ old('prep_time', $item->prep_time) }}" placeholder="15–20 min" class="input"></div>
        <div>
            <label class="label">Spice level</label>
            <x-select name="spice_level"
                      :options="array_combine(\App\Models\MenuItem::SPICE_LEVELS, \App\Models\MenuItem::SPICE_LEVELS)"
                      :value="old('spice_level', $item->spice_level)"
                      placeholder="— None —" />
        </div>
        <div>
            <label class="label">Stock (portions)</label>
            <input name="stock" type="number" min="0" value="{{ old('stock', $item->stock) }}" placeholder="Leave empty = unlimited" class="input">
            <p class="mt-1 text-xs text-stone-500">When it hits 0 the item turns "not available" automatically.</p>
        </div>
        <div><label class="label">Sort order</label><input name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="input"></div>
    </div>

    <div class="rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-200/70"
         x-data="{
            preview: @js($item->image_url),
            fileName: '',
            remove: false,
            pickFile(e) {
                const f = e.target.files?.[0];
                if (!f) return;
                this.fileName = f.name;
                this.remove = false;
                this.preview = URL.createObjectURL(f);
            }
         }">
        <label class="label">Photo</label>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="relative grid size-24 shrink-0 place-items-center overflow-hidden rounded-xl bg-white ring-1 ring-stone-200">
                <template x-if="preview && !remove">
                    <img :src="preview" class="size-full object-cover" alt="Dish preview">
                </template>
                <template x-if="!preview || remove">
                    <svg class="size-8 text-stone-300" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </template>
            </div>

            <div class="flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="btn-light btn-sm cursor-pointer">
                        <svg class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Upload photo</span>
                        <input type="file" name="image_file" accept="image/*" class="hidden" @change="pickFile($event)">
                    </label>
                    <template x-if="preview && !remove">
                        <button type="button" @click="remove = true; fileName = ''; preview = null" class="btn-sm btn text-red-600 hover:bg-red-50">Remove photo</button>
                    </template>
                    <input type="hidden" name="remove_image" :value="remove ? '1' : '0'">
                </div>
                <p class="text-xs text-stone-500" x-text="fileName ? 'Selected: ' + fileName : 'JPG, PNG or WebP up to 3 MB.'"></p>
                <input name="image_url" type="url" placeholder="…or paste an image URL" class="input bg-white">
            </div>
        </div>
    </div>

    <div class="rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-200/70"
         x-data="{ variants: @js(old('variants', $item->variants ?? [])) }">
        <div class="mb-2 flex items-center justify-between">
            <div>
                <div class="text-sm font-bold text-stone-800">Portion Variants (optional)</div>
                <div class="text-xs text-stone-500">e.g. Half / Full, Regular / Large with custom prices</div>
            </div>
            <button type="button" @click="variants.push({ name: '', price: '' })" class="btn-light btn-sm text-brand-700">+ Add variant</button>
        </div>
        <div class="space-y-2">
            <template x-for="(v, idx) in variants" :key="idx">
                <div class="flex items-center gap-2">
                    <input type="text" name="variants_name[]" x-model="v.name" placeholder="Variant (e.g. Half)" class="input bg-white flex-1 py-1.5 text-sm">
                    <input type="number" step="0.01" min="0" name="variants_price[]" x-model="v.price" placeholder="Price" class="input bg-white w-28 py-1.5 text-sm">
                    <button type="button" @click="variants.splice(idx, 1)" class="rounded-lg p-2 text-red-500 hover:bg-red-50" title="Remove">
                        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>
            <p x-show="!variants.length" class="text-xs text-stone-400">No variants added — base price will be used.</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-6">
        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $item->is_available)) class="size-4 rounded text-brand-600"> Available (ON)</label>
        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="jain_available" value="1" @checked(old('jain_available', $item->jain_available ?? false)) class="size-4 rounded text-brand-600"> Jain Option Available</label>
    </div>

    <div class="flex justify-end gap-2 border-t border-stone-100 pt-5">
        <a href="{{ route('admin.menu.index') }}" class="btn-light">Cancel</a>
        <button class="btn-primary">{{ $item->exists ? 'Save changes' : 'Add item' }}</button>
    </div>
</form>
@endsection
