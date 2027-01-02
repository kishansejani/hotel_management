<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased" x-data="adminShell()" x-init="start()">
@include('partials.toast')

@php
    $links = [
        ['admin.dashboard', 'Dashboard', 'M4 13h6V4H4v9zm0 7h6v-5H4v5zm10 0h6v-9h-6v9zm0-16v5h6V4h-6z', 'admin.dashboard'],
        ['admin.orders.index', 'Orders', 'M9 5h6M9 3h6a2 2 0 012 2 2 2 0 002 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 002-2 2 2 0 012-2zM9 12h6M9 16h4', 'admin.orders.*'],
        ['admin.menu.index', 'Menu & Prices', 'M4 6h16M4 12h16M4 18h10', 'admin.menu.*'],
        ['admin.categories.index', 'Categories', 'M7 7h.01M7 3h5l8.5 8.5a2 2 0 010 2.8l-5.2 5.2a2 2 0 01-2.8 0L4 11V6a3 3 0 013-3z', 'admin.categories.*'],
        ['admin.tables.index', 'Tables & QR', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM18 18h3v3h-3z', 'admin.tables.*'],
        ['admin.slots.index', 'Slot Bookings', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'admin.slots.*'],
        ['admin.customers', 'Customers', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'admin.customers'],
        ['admin.staff.index', 'Staff', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75', 'admin.staff.*'],
        ['admin.attendance.index', 'Attendance', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'admin.attendance.*'],
        ['admin.coupons.index', 'Coupons', 'M7 7h.01M7 3h5l8.5 8.5a2 2 0 010 2.8l-5.2 5.2a2 2 0 01-2.8 0L4 11V6a3 3 0 013-3z', 'admin.coupons.*'],
        ['admin.expenses.index', 'Expenses', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'admin.expenses.*'],
        ['admin.sales', 'Sales', 'M3 3v18h18M7 15l4-4 3 3 5-6', 'admin.sales'],
        ['admin.payments', 'Payments', 'M3 7h18v10H3zM3 10h18M7 14h3', 'admin.payments'],
        ['admin.reviews', 'Reviews', 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z', 'admin.reviews'],
        ['admin.settings', 'Settings', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z', 'admin.settings'],
    ];
@endphp

{{-- Light Sidebar --}}
<aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200/80 bg-white text-stone-700 transition-transform lg:translate-x-0"
       :class="nav && 'translate-x-0'">
    <div class="flex items-center gap-3 border-b border-stone-100 px-5 py-5">
        @php $brandLogo = \App\Models\Setting::get('restaurant_logo'); @endphp
        <div class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-600 text-white shadow-xs">
            @if ($brandLogo)
                <img src="{{ url('media/' . ltrim($brandLogo, '/')) }}" alt="Logo" class="size-full object-cover">
            @else
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>
                </svg>
            @endif
        </div>
        <div class="min-w-0">
            <div class="truncate font-display text-lg font-bold text-stone-900">{{ \App\Models\Setting::get('restaurant_name') }}</div>
            <div class="text-[11px] font-medium text-stone-400">Owner Dashboard</div>
        </div>
    </div>

    <nav class="no-scrollbar flex-1 space-y-0.5 overflow-y-auto px-3 py-4">
        @foreach ($links as [$route, $label, $icon, $pattern])
            @php $active = request()->routeIs($pattern); @endphp
            <a href="{{ route($route) }}"
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition {{ $active ? 'bg-brand-50 font-semibold text-brand-700' : 'font-medium text-stone-600 hover:bg-stone-50 hover:text-stone-900' }}">
                <svg class="size-5 shrink-0 {{ $active ? 'text-brand-600' : 'text-stone-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                <span class="flex-1">{{ $label }}</span>
                @if ($route === 'admin.orders.index')
                    <span x-show="counts.orders > 0" x-cloak x-text="counts.orders" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white"></span>
                @elseif ($route === 'admin.payments')
                    <span x-show="counts.payments > 0" x-cloak x-text="counts.payments" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white"></span>
                @endif
            </a>
        @endforeach

        <div class="my-3 border-t border-stone-100"></div>

        <a href="{{ route('kitchen.index') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-stone-600 transition hover:bg-stone-50 hover:text-stone-900">
            <svg class="size-5 shrink-0 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M12 12c2-2.96 0-7-1-8 0 3.038-1.773 4.741-3 6-1.226 1.26-2 3.24-2 5a6 6 0 1012 0c0-1.532-1.056-3.94-2-5-1.786 3-2.791 3-4 2z"/>
            </svg>
            <span class="flex-1">Kitchen Display</span>
            <span x-show="counts.kitchen > 0" x-cloak x-text="counts.kitchen" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white"></span>
            <svg class="size-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
        </a>

        <a href="{{ route('waiter.index') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-stone-600 transition hover:bg-stone-50 hover:text-stone-900">
            <svg class="size-5 shrink-0 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/>
            </svg>
            <span class="flex-1">Waiter Screen</span>
            <span x-show="counts.waiter > 0" x-cloak x-text="counts.waiter" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white"></span>
            <svg class="size-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
        </a>
    </nav>

    <div class="border-t border-stone-100 p-4">
        <div class="flex items-center gap-3">
            <div class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-semibold text-stone-900">{{ auth()->user()->name }}</div>
                <div class="truncate text-xs text-stone-400">{{ auth()->user()->email }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf
            <button class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-stone-500 transition hover:bg-red-50 hover:text-red-600">
                <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                Log out
            </button>
        </form>
    </div>
</aside>
<div x-show="nav" x-cloak @click="nav=false" class="fixed inset-0 z-40 bg-black/30 backdrop-blur-xs lg:hidden"></div>

<div class="lg:pl-64">
    <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-stone-200/80 bg-white/90 px-4 py-3 backdrop-blur sm:px-8">
        <button @click="nav=true" class="relative lg:hidden rounded-lg p-1.5 ring-1 ring-stone-200">
            <span x-show="counts.orders + counts.payments > 0" x-cloak x-text="counts.orders + counts.payments" class="absolute -right-2 -top-2 grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1 text-[11px] font-bold text-white"></span>
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <div class="flex items-center gap-2.5 min-w-0">
            @hasSection('back')
                @yield('back')
            @elseif (! request()->routeIs('admin.dashboard'))
                <a href="{{ route('admin.dashboard') }}" class="btn-light btn-sm shrink-0">← Back</a>
            @endif
            <h1 class="truncate text-lg font-bold text-stone-900">{{ $title ?? 'Dashboard' }}</h1>
        </div>
        <div class="ml-auto flex items-center gap-2">@yield('actions')</div>
    </header>
    <main class="p-4 sm:p-8">
        @yield('content')
    </main>
</div>
<script>
    // Sidebar notification badges: new orders / online payments since the owner last looked.
    function adminShell() {
        return {
            nav: false,
            counts: @js(\App\Http\Controllers\Admin\NotificationController::counts(auth()->user())),
            baseTitle: document.title,
            paint() {
                const n = this.counts.orders + this.counts.payments;
                document.title = (n ? '(' + n + ') ' : '') + this.baseTitle;
            },
            start() {
                this.paint();
                setInterval(async () => {
                    try {
                        const r = await api(@js(route('admin.notifications')));
                        if (r.orders > this.counts.orders) {
                            ding();
                            Alpine.store('toast').show('New order ' + (r.latest || ''));
                        } else if (r.payments > this.counts.payments) {
                            ding();
                            Alpine.store('toast').show('Online payment received');
                        }
                        this.counts = r;
                        this.paint();
                    } catch (e) {}
                }, 5000);
            },
        };
    }
</script>
@stack('scripts')
</body>
</html>
