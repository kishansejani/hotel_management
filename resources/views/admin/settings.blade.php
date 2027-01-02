@extends('layouts.admin', ['title' => 'Settings'])

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mx-auto max-w-3xl space-y-6">
    @csrf @method('PUT')

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">Restaurant</h3>

        @php $logoUrl = !empty($settings['restaurant_logo']) ? url('media/' . ltrim($settings['restaurant_logo'], '/')) : null; @endphp
        <div class="flex flex-wrap items-center gap-4 rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-200/70"
             x-data="{ preview: @js($logoUrl), remove: false, pick(e) { const f = e.target.files?.[0]; if (f) { this.remove = false; this.preview = URL.createObjectURL(f); } } }">
            <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-600 text-white ring-1 ring-stone-200">
                <template x-if="preview && !remove">
                    <img :src="preview" class="size-full object-cover" alt="Logo">
                </template>
                <template x-if="!preview || remove">
                    <svg class="size-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>
                    </svg>
                </template>
            </div>
            <div class="flex-1 space-y-1.5">
                <div class="text-xs font-bold uppercase tracking-wider text-stone-500">Restaurant Icon / Logo</div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="btn-light btn-sm cursor-pointer">
                        <span>Upload Logo</span>
                        <input type="file" name="logo_file" accept="image/*" class="hidden" @change="pick($event)">
                    </label>
                    <button type="button" x-show="preview && !remove" @click="remove = true; preview = null" class="btn-sm btn text-red-600 hover:bg-red-50">Remove</button>
                    <input type="hidden" name="remove_logo" :value="remove ? '1' : '0'">
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Restaurant name</label><input name="restaurant_name" value="{{ old('restaurant_name', $settings['restaurant_name']) }}" required class="input"></div>
            <div><label class="label">Welcome headline</label><input name="restaurant_tagline" value="{{ old('restaurant_tagline', $settings['restaurant_tagline']) }}" class="input"></div>
            <div><label class="label">Currency symbol</label><input name="currency" value="{{ old('currency', $settings['currency']) }}" required class="input"></div>
            <div><label class="label">Tax %</label><input name="tax_percent" type="number" step="0.01" min="0" value="{{ old('tax_percent', $settings['tax_percent']) }}" required class="input"></div>
        </div>
    </div>

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">📱 QR code address</h3>
        <div>
            <label class="label">Address customers' phones can open</label>
            <input name="public_url" type="url" value="{{ old('public_url', $settings['public_url']) }}" class="input" placeholder="https://yourrestaurant.com  or  http://192.168.1.42:8000">
        </div>
    </div>

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">⭐ Reviews &amp; 📲 Alerts</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Google review link</label><input name="google_review_url" type="url" value="{{ old('google_review_url', $settings['google_review_url']) }}" class="input" placeholder="https://g.page/r/…/review"></div>
            <div><label class="label">Owner WhatsApp number</label><input name="owner_whatsapp" value="{{ old('owner_whatsapp', $settings['owner_whatsapp']) }}" placeholder="919876543210" class="input"></div>
        </div>
    </div>

    <div class="flex justify-end"><button class="btn-primary">Save settings</button></div>
</form>
@endsection
