<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-cream font-sans text-stone-800 antialiased">
@include('partials.toast')

@php $cust = auth('customer')->user(); @endphp

<div class="mx-auto min-h-screen max-w-md bg-cream pb-[calc(6rem+env(safe-area-inset-bottom))] sm:shadow-xl">
    <header class="sticky top-0 z-30 flex items-center justify-between gap-2 bg-cream/95 px-4 py-3 backdrop-blur">
        <a href="{{ route('customer.portal.home') }}" class="flex min-w-0 items-center gap-2.5" x-data="{ imgOk: {{ $cust->avatar_url ? 'true' : 'false' }} }">
            <template x-if="imgOk">
                <img src="{{ $cust->avatar_url }}" x-on:error="imgOk = false" class="size-9 shrink-0 rounded-full object-cover ring-2 ring-brand-200">
            </template>
            <template x-if="!imgOk">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-600 text-xs font-bold text-white">
                    {{ strtoupper(substr($cust->display_name, 0, 1)) }}
                </span>
            </template>
            <div class="min-w-0">
                <div class="truncate font-display text-base font-bold text-brand-800 leading-tight">{{ \App\Models\Setting::get('restaurant_name') }}</div>
                <div class="truncate text-[11px] font-medium text-stone-500">Welcome, {{ $cust->display_name }}</div>
            </div>
        </a>

        <div class="flex items-center gap-1.5">
            <div x-data class="notranslate flex items-center rounded-full bg-white p-0.5 text-[10px] font-bold ring-1 ring-stone-200">
                <button type="button" @click="$store.lang.set('en')" class="rounded-full px-2 py-1 transition" :class="$store.lang.current === 'en' ? 'bg-brand-600 text-white' : 'text-stone-500'">EN</button>
                <button type="button" @click="$store.lang.set('gu')" class="rounded-full px-2 py-1 transition" :class="$store.lang.current === 'gu' ? 'bg-brand-600 text-white' : 'text-stone-500'">ગુજ</button>
                <button type="button" @click="$store.lang.set('hi')" class="rounded-full px-2 py-1 transition" :class="$store.lang.current === 'hi' ? 'bg-brand-600 text-white' : 'text-stone-500'">हिं</button>
            </div>
        </div>
    </header>

    <main class="px-4 pt-1">
        @yield('content')
    </main>
</div>

{{-- Mobile Bottom Navigation --}}
<nav class="fixed inset-x-0 bottom-0 z-40 mx-auto max-w-md border-t border-stone-200 bg-white/95 backdrop-blur pb-[env(safe-area-inset-bottom)]">
    @php
        $nav = [
            ['customer.portal.home', 'Home', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['customer.portal.slots', 'Book Slot', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ['customer.portal.history', 'History', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ['customer.portal.reviews', 'Reviews', 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z'],
            ['customer.portal.profile', 'Profile', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        ];
    @endphp
    <div class="grid grid-cols-5">
        @foreach ($nav as [$route, $label, $icon])
            @php $active = request()->routeIs($route); @endphp
            @if ($route === 'customer.portal.profile')
                <div class="group relative flex flex-col items-center" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                    <div x-show="open" x-cloak class="absolute bottom-full right-1 pb-2">
                        <div class="w-max whitespace-nowrap rounded-xl bg-white p-1 shadow-xl ring-1 ring-stone-200">
                            <a href="{{ route('customer.portal.profile') }}" class="block rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-700 hover:bg-brand-50 hover:text-brand-700" x-text="$store.lang.t('Profile')">Profile</a>
                            <form method="POST" action="{{ route('customer.logout') }}">@csrf
                                <button type="submit" class="w-full rounded-lg px-2.5 py-1.5 text-left text-xs font-semibold text-red-600 hover:bg-red-50" x-text="$store.lang.t('Log out')">Log out</button>
                            </form>
                        </div>
                    </div>
                    <a href="{{ route($route) }}" class="flex w-full flex-col items-center gap-0.5 py-2.5 text-[10px] font-semibold {{ $active ? 'text-brand-600' : 'text-stone-400' }}">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                        <span x-data x-text="$store.lang.t(@js($label))">{{ $label }}</span>
                    </a>
                </div>
            @else
                <a href="{{ route($route) }}" class="flex flex-col items-center gap-0.5 py-2.5 text-[10px] font-semibold {{ $active ? 'text-brand-600' : 'text-stone-400' }}">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    <span x-data x-text="$store.lang.t(@js($label))">{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </div>
</nav>
@include('partials.lang-translate')
@stack('scripts')
</body>
</html>
