<div class="relative" @click.outside="colMenu = false">
    <button type="button" @click="colMenu = !colMenu"
            class="btn-light btn-sm inline-flex items-center gap-1.5"
            title="Show or hide table columns">
        <svg class="size-3.5 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v16m6-16v16M4 8h16M4 16h16"/>
        </svg>
        <span>Columns</span>
        <span x-show="hidden.length > 0" x-cloak class="rounded-full bg-brand-100 px-1.5 text-[10px] font-bold text-brand-700" x-text="(cols.length - hidden.length) + '/' + cols.length"></span>
    </button>

    <div x-show="colMenu" x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         class="absolute right-0 z-40 mt-1.5 w-52 rounded-xl bg-white p-2 shadow-lg ring-1 ring-stone-200">
        <div class="mb-1.5 flex items-center justify-between px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-stone-400">
            <span>Visible columns</span>
            <button type="button" x-show="hidden.length > 0" @click="resetCols()" class="text-brand-600 hover:underline">Reset</button>
        </div>
        <div class="space-y-0.5">
            <template x-for="c in cols" :key="c.key">
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-50">
                    <input type="checkbox" :checked="isVisible(c.key)" @change="toggleCol(c.key)"
                           class="size-3.5 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                    <span x-text="c.label"></span>
                </label>
            </template>
        </div>
    </div>
</div>
