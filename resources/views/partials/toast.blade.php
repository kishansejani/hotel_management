<div x-data x-cloak x-show="$store.toast.visible" x-transition.opacity
     class="fixed inset-x-0 top-4 z-[100] flex justify-center px-4 pointer-events-none">
    <div class="pointer-events-auto max-w-sm rounded-2xl px-4 py-3 text-sm font-medium shadow-lg"
         :class="$store.toast.type === 'error' ? 'bg-red-600 text-white' : 'bg-stone-900 text-white'"
         x-text="$store.toast.msg"></div>
</div>

{{-- SweetAlert-style confirmation modal --}}
<div x-data x-cloak
     x-show="$store.confirm.open"
     x-transition.opacity.duration.150ms
     @keydown.escape.window="if ($store.confirm.open) $store.confirm.answer(false)"
     @click.self="$store.confirm.answer(false)"
     class="fixed inset-0 z-[110] flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
    <div x-show="$store.confirm.open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl ring-1 ring-stone-200">
        <div class="mx-auto mb-4 grid size-14 place-items-center rounded-full"
             :class="$store.confirm.danger ? 'bg-red-50 text-red-600 ring-4 ring-red-50/60' : 'bg-brand-50 text-brand-600 ring-4 ring-brand-50/60'">
            <svg x-show="$store.confirm.danger" class="size-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <svg x-show="!$store.confirm.danger" class="size-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>

        <h3 class="text-lg font-bold text-stone-900" x-text="$store.confirm.title"></h3>
        <p x-show="$store.confirm.text" class="mt-1.5 text-sm text-stone-500" x-text="$store.confirm.text"></p>

        <div class="mt-6 flex gap-2.5">
            <button type="button" @click="$store.confirm.answer(false)"
                    class="btn-light flex-1 py-2.5" x-text="$store.confirm.cancelText"></button>
            <button type="button" @click="$store.confirm.answer(true)"
                    class="btn flex-1 py-2.5 text-white shadow-xs"
                    :class="$store.confirm.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-brand-600 hover:bg-brand-700'"
                    x-text="$store.confirm.confirmText"></button>
        </div>
    </div>
</div>

@if (session('success') || session('error') || $errors->any())
    <script>
        document.addEventListener('alpine:init', () => {
            setTimeout(() => Alpine.store('toast').show(@js(session('error') ?? $errors->first() ?: session('success')), @js(session('error') || $errors->any() ? 'error' : 'success')), 50);
        });
    </script>
@endif
