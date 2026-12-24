<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Reset password'])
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
            <p class="mt-2 max-w-md text-sm text-white/80">Choose a strong new password for your account.</p>
        </div>
    </div>

    <div class="flex flex-col justify-center bg-white px-6 py-12 sm:px-10 lg:col-span-5 xl:col-span-4 lg:px-10">
        <div class="mx-auto w-full max-w-sm">
            <div class="mb-6">
                <h1 class="font-display text-2xl font-bold text-stone-900">Set new password</h1>
                <p class="mt-1 text-sm text-stone-500">Enter your new password below.</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="label" for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="password">New password</label>
                    <input id="password" name="password" type="password" required minlength="6" autofocus class="input">
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" class="input">
                </div>
                @error('email')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                @error('password')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror

                <button class="btn-primary w-full py-3">Reset password</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
