@props([
    'name',
    'options' => [],
    'value' => '',
    'placeholder' => 'Select…',
    'autoSubmit' => false,
    'size' => 'md',
    'disabled' => false,
    'form' => null,
])

@php
    $selected = (string) ($value ?? '');
    $items = collect($options)->map(fn ($label, $key) => ['value' => (string) $key, 'label' => (string) $label])->values();
    $btnPad = $size === 'sm' ? 'px-2.5 py-1.5 text-xs rounded-lg' : 'px-3.5 py-2.5 text-sm rounded-xl';
@endphp

<div {{ $attributes->merge(['class' => 'relative']) }}
     x-data="{
        open: false,
        val: @js($selected),
        items: @js($items),
        get label() {
            const found = this.items.find(i => i.value === this.val);
            return found ? found.label : @js($placeholder);
        },
        pick(v) {
            if (this.val === v) { this.open = false; return; }
            this.val = v;
            this.open = false;
            @if($autoSubmit)
                this.$nextTick(() => this.$el.closest('form')?.submit());
            @endif
        }
     }"
     @click.outside="open = false"
     @keydown.escape.window="open = false">
    <input type="hidden" name="{{ $name }}" :value="val" @if($form) form="{{ $form }}" @endif>
    <button type="button"
            @if($disabled) disabled @endif
            @click="open = !open"
            class="flex w-full items-center justify-between gap-2 bg-white text-left font-medium text-stone-800 ring-1 ring-stone-200 transition hover:ring-brand-500/60 focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:opacity-60 disabled:cursor-not-allowed {{ $btnPad }}"
            :class="open && 'ring-2 ring-brand-500'">
        <span class="truncate" :class="!val && @js($placeholder !== '') ? 'text-stone-500' : 'text-stone-800'" x-text="label"></span>
        <svg class="size-4 shrink-0 text-stone-400 transition-transform duration-150" :class="open && 'rotate-180 text-brand-600'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute left-0 z-40 mt-1.5 max-h-60 w-full min-w-[160px] overflow-y-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-stone-200">
        @if($placeholder)
            <button type="button" @click="pick('')"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-medium transition"
                    :class="val === '' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-600 hover:bg-stone-50 hover:text-stone-900'">
                <span class="truncate">{{ $placeholder }}</span>
                <svg x-show="val === ''" class="size-3.5 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </button>
        @endif
        <template x-for="item in items" :key="item.value">
            <button type="button" @click="pick(item.value)"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-medium transition"
                    :class="val === item.value ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-stone-700 hover:bg-stone-50 hover:text-stone-900'">
                <span class="truncate" x-text="item.label"></span>
                <svg x-show="val === item.value" class="size-3.5 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </button>
        </template>
    </div>
</div>
