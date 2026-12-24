<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Verify OTP & Reset Password'])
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
            <p class="mt-2 max-w-md text-sm text-white/80">Enter the 6-digit OTP sent to your email and set your new password.</p>
        </div>
    </div>

    <div class="flex flex-col justify-center bg-white px-6 py-12 sm:px-10 lg:col-span-5 xl:col-span-4 lg:px-10">
        <div class="mx-auto w-full max-w-sm">
            <a href="{{ route('password.request') }}" class="mb-6 inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-stone-800">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Change email / Resend OTP
            </a>

            <div class="mb-6">
                <h1 class="font-display text-2xl font-bold text-stone-900">Enter OTP &amp; New Password</h1>
                <p class="mt-1 text-sm text-stone-500">Check your inbox for the 6-digit OTP (valid for 10 minutes).</p>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-xl bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700 ring-1 ring-brand-200">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="input bg-stone-50">
                </div>
                <div>
                    <label class="label" for="otp">6-Digit OTP</label>
                    <input id="otp" name="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autofocus placeholder="123456" class="input text-center font-mono text-lg font-bold tracking-[0.35em]">
                </div>
                <div>
                    <label class="label" for="password">New password</label>
                    <input id="password" name="password" type="password" required minlength="6" placeholder="••••••••" class="input">
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" placeholder="••••••••" class="input">
                </div>
                @error('email')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                @error('otp')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                @error('password')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror

                <button class="btn-primary w-full py-3">Verify OTP &amp; Reset Password</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
