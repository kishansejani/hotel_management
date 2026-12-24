@props(['col', 'index', 'label'])
<th x-show="isVisible('{{ $col }}')"
    @click="sortBy('{{ $col }}', {{ $index }})"
    {{ $attributes->merge(['class' => 'cursor-pointer select-none group hover:bg-stone-100/80 transition-colors']) }}>
    <div class="inline-flex items-center gap-1.5">
        <span>{{ $label }}</span>
        <span class="inline-flex flex-col text-stone-300 group-hover:text-stone-500"
              :class="sortCol === '{{ $col }}' && '!text-brand-600'">
            <svg class="size-3 transition-transform"
                 :class="sortCol === '{{ $col }}' && sortDir === 'desc' ? 'rotate-180' : ''"
                 fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 15l4 4 4-4M8 9l4-4 4 4" x-show="sortCol !== '{{ $col }}'"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" x-show="sortCol === '{{ $col }}'"/>
            </svg>
        </span>
    </div>
</th>
