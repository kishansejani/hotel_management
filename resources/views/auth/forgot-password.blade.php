<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Forgot password'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-12">
    <div class="relative hidden overflow-hidden bg-stone-200 lg:col-span-7 xl:col-span-8 lg:block">
        <img src="{{ asset('images/restaurant-login.jpg') }}"
             alt="{{ \App\Models\Setting::get('restaurant_name') }}"
             class="size-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-10 text-white">
            <h2 class="font-display text-3xl font-bold tracking-tight">{{ \App\Models\Setting::get('restaurant_name') }}</h2>
            <p class="mt-2 max-w-md text-sm text-white/80">Reset your staff account password quickly via email OTP.</p>
        </div>
    </div>

    <div class="flex flex-col justify-center bg-white px-6 py-12 sm:px-10 lg:col-span-5 xl:col-span-4 lg:px-10">
        <div class="mx-auto w-full max-w-sm">
            <a href="{{ route('login') }}" class="mb-6 inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-stone-800">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Back to login
            </a>

            <div class="mb-6">
                <div class="mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h1 class="font-display text-2xl font-bold text-stone-900">Forgot password?</h1>
                <p class="mt-1 text-sm text-stone-500">Enter your email address and we'll send you a 6-digit OTP to reset your password.</p>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-xl bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700 ring-1 ring-brand-200">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="you@restaurant.com" class="input">
                </div>
                @error('email')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror

                <button class="btn-primary w-full py-3">Send OTP</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
