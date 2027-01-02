<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Login'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-12">
    {{-- Left: Restaurant photo --}}
    <div class="relative hidden overflow-hidden bg-stone-200 lg:col-span-7 xl:col-span-8 lg:block">
        <img src="{{ asset('images/restaurant-login.jpg') }}"
             alt="{{ \App\Models\Setting::get('restaurant_name') }}"
             class="size-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-10 text-white">
            <h2 class="font-display text-3xl font-bold tracking-tight">{{ \App\Models\Setting::get('restaurant_name') }}</h2>
            <p class="mt-2 max-w-md text-sm text-white/80">Manage tables, live kitchen orders, menu pricing, and payments from one unified workspace.</p>
        </div>
    </div>

    {{-- Right: Light login form --}}
    <div class="flex flex-col justify-center bg-white px-6 py-12 sm:px-10 lg:col-span-5 xl:col-span-4 lg:px-10"
         x-data="loginPage()">
        <div class="mx-auto w-full max-w-sm">
            <div class="mb-6">
                <div class="mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>
                    </svg>
                </div>
                <h1 class="font-display text-2xl font-bold text-stone-900">Welcome back</h1>
                <p class="mt-1 text-sm text-stone-500">Sign in to {{ \App\Models\Setting::get('restaurant_name') }}</p>
            </div>

            {{-- Mode Switcher: Staff | User --}}
            <div class="mb-6 grid grid-cols-2 rounded-xl bg-stone-100 p-1">
                <button type="button" @click="mode = 'user'"
                        class="rounded-lg py-2 text-xs font-bold transition"
                        :class="mode === 'user' ? 'bg-white text-brand-700 shadow-xs' : 'text-stone-500 hover:text-stone-800'">
                    User Login (OTP)
                </button>
                <button type="button" @click="mode = 'staff'"
                        class="rounded-lg py-2 text-xs font-bold transition"
                        :class="mode === 'staff' ? 'bg-white text-brand-700 shadow-xs' : 'text-stone-500 hover:text-stone-800'">
                    Staff Login
                </button>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-xl bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700 ring-1 ring-brand-200">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Customer Mobile + OTP Form --}}
            <div x-show="mode === 'user'" class="space-y-4">
                <form x-show="otpStep === 1" @submit.prevent="sendOtp()" class="space-y-4">
                    <div>
                        <label class="label" for="cust_phone">Mobile Number</label>
                        <input id="cust_phone" x-model.trim="phone" type="tel" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" required placeholder="10-digit mobile number" class="input">
                    </div>
                    <p x-show="err" x-cloak class="text-sm font-medium text-red-600" x-text="err"></p>
                    <button type="submit" :disabled="busy" class="btn-primary w-full py-3 shadow-xs">
                        <span x-text="busy ? 'Sending OTP…' : 'Next →'"></span>
                    </button>
                </form>

                <form x-show="otpStep === 2" x-cloak @submit.prevent="verifyOtp()" class="space-y-4">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-stone-500">OTP sent to <b class="text-stone-800" x-text="phone"></b></span>
                        <button type="button" @click="otpStep = 1; err = ''; demoOtp = ''" class="font-semibold text-brand-600 hover:underline">Change</button>
                    </div>

                    <div x-show="demoOtp" class="grid grid-cols-6 gap-2">
                        <template x-for="(d, idx) in String(demoOtp || '').split('')" :key="idx">
                            <div class="grid h-11 place-items-center rounded-xl bg-brand-50 font-mono text-lg font-extrabold text-brand-800 ring-1 ring-brand-200" x-text="d"></div>
                        </template>
                    </div>

                    <div x-show="needsName">
                        <label class="label" for="cust_name">Your Name</label>
                        <input id="cust_name" x-model.trim="name" type="text" maxlength="80" :required="needsName" placeholder="Enter your name" class="input">
                    </div>

                    <div>
                        <input id="cust_otp" x-model.trim="otp" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required placeholder="Enter 6-digit OTP" class="input text-center font-mono text-base font-bold tracking-widest placeholder:font-sans placeholder:text-sm placeholder:font-medium placeholder:tracking-normal">
                    </div>

                    <p x-show="err" x-cloak class="text-sm font-medium text-red-600" x-text="err"></p>
                    <button type="submit" :disabled="busy" class="btn-primary w-full py-3 shadow-xs">
                        <span x-text="busy ? 'Verifying…' : 'Verify & Login'"></span>
                    </button>
                </form>
            </div>

            {{-- Staff Login Form --}}
            <form x-show="mode === 'staff'" x-cloak method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ show: false }">
                @csrf
                <div>
                    <label class="label" for="email">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="you@restaurant.com" class="input">
                </div>
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label class="label !mb-0" for="password">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline">Forgot password?</a>
                    </div>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" required placeholder="••••••••" class="input pr-10">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center pr-3 text-stone-400 hover:text-stone-600" tabindex="-1">
                            <svg x-show="!show" class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="show" x-cloak class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                @error('email')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror

                <label class="flex items-center gap-2 text-sm text-stone-600">
                    <input type="checkbox" name="remember" class="size-4 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                    <span>Keep me logged in</span>
                </label>

                <button class="btn-primary w-full py-3 shadow-xs">Log in</button>
            </form>
        </div>
    </div>
</div>

<script>
function loginPage() {
    return {
        mode: @js($errors->has('email') || old('email') ? 'staff' : 'user'),
        otpStep: 1,
        phone: '',
        name: '',
        otp: '',
        demoOtp: '',
        needsName: false,
        err: '',
        busy: false,
        async sendOtp() {
            if (!/^[0-9]{10}$/.test(this.phone)) {
                this.err = 'Please enter a valid 10-digit mobile number.';
                return;
            }
            this.err = '';
            this.busy = true;
            try {
                const r = await api(@js(route('customer.otp.send')), 'POST', { phone: this.phone });
                this.demoOtp = r.demo_otp || '';
                this.needsName = !!r.needs_name;
                this.otpStep = 2;
            } catch (e) {
                this.err = e.message;
            } finally {
                this.busy = false;
            }
        },
        async verifyOtp() {
            this.err = '';
            this.busy = true;
            try {
                const r = await api(@js(route('customer.otp.verify')), 'POST', {
                    phone: this.phone,
                    otp: this.otp,
                    name: this.name || null,
                });
                window.location = r.redirect;
            } catch (e) {
                this.err = e.message;
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
</body>
</html>
