<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased">
@include('partials.toast')
<header class="sticky top-0 z-30 flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-stone-200/80 bg-white/95 px-4 py-3 backdrop-blur sm:px-6">
    <div class="flex items-center gap-2.5">
        <div class="grid size-8 place-items-center rounded-lg bg-brand-600 text-white">
            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>
            </svg>
        </div>
        <div class="font-display text-lg font-bold text-stone-900">{{ \App\Models\Setting::get('restaurant_name') }}</div>
    </div>
    <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-600">{{ $title }}</span>
    <div class="ml-auto flex flex-wrap items-center gap-3 text-sm sm:gap-4">
        @yield('header')
        <span class="hidden text-stone-500 sm:inline">{{ auth()->user()->name }}</span>
        @if (auth()->user()->isOwner())
            <a href="{{ route('admin.dashboard') }}" class="font-medium text-stone-600 hover:text-brand-700">Dashboard</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="font-semibold text-red-600 hover:text-red-700">Log out</button>
        </form>
    </div>
</header>
@yield('content')
@stack('scripts')
</body>
</html>
