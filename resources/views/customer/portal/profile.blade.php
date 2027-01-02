@extends('layouts.customer_portal', ['title' => 'My Profile'])

@section('content')
<form method="POST" action="{{ route('customer.portal.profile.update') }}" enctype="multipart/form-data"
      class="card mx-auto max-w-2xl space-y-5 p-6"
      x-data="{
          preview: @js($customer->avatar_url),
          pickFile(e) {
              const f = e.target.files?.[0];
              if (f) this.preview = URL.createObjectURL(f);
          }
      }">
    @csrf
    @method('PUT')

    <div class="flex flex-wrap items-center gap-4 border-b border-stone-100 pb-5">
        <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-100 text-2xl font-bold text-brand-700 ring-2 ring-brand-200">
            <template x-if="preview"><img :src="preview" x-on:error="preview = null" class="size-full object-cover"></template>
            <template x-if="!preview"><span>{{ strtoupper(substr($customer->display_name, 0, 1)) }}</span></template>
        </div>
        <div>
            <h1 class="font-display text-xl font-bold text-stone-900">{{ $customer->display_name }}</h1>
            <p class="text-xs text-stone-500">Mobile: {{ $customer->phone }}</p>
            <label class="btn-light btn-sm mt-2 cursor-pointer inline-flex items-center gap-1.5">
                <svg class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <span>Change profile picture</span>
                <input type="file" name="profile_photo" accept="image/*" class="hidden" @change="pickFile($event)">
            </label>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label">Full Name <span class="text-red-500">*</span></label>
            <input name="name" value="{{ old('name', $customer->name) }}" required maxlength="80" class="input">
        </div>
        <div>
            <label class="label">Email</label>
            <input name="email" type="email" value="{{ old('email', $customer->email) }}" maxlength="120" placeholder="you@example.com" class="input">
        </div>
        <div class="sm:col-span-2">
            <label class="label">Address</label>
            <input name="address" value="{{ old('address', $customer->address) }}" maxlength="255" placeholder="Street / Area" class="input">
        </div>
        <div>
            <label class="label">City</label>
            <input name="city" value="{{ old('city', $customer->city) }}" maxlength="80" class="input">
        </div>
        <div>
            <label class="label">State</label>
            <input name="state" value="{{ old('state', $customer->state) }}" maxlength="80" class="input">
        </div>
        <div>
            <label class="label">Pincode</label>
            <input name="pincode" value="{{ old('pincode', $customer->pincode) }}" maxlength="15" class="input">
        </div>
    </div>

    <div class="flex justify-end border-t border-stone-100 pt-4">
        <button class="btn-primary px-6 py-3">Save Profile</button>
    </div>
</form>

<form method="POST" action="{{ route('customer.logout') }}" class="mt-4">
    @csrf
    <button type="submit" class="w-full rounded-2xl bg-red-50 py-3 text-sm font-bold text-red-600 ring-1 ring-red-200 transition hover:bg-red-100">
        Log out
    </button>
</form>
@endsection
