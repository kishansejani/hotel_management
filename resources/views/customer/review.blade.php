@extends('layouts.customer', ['title' => 'Review', 'back' => true])

@section('content')
<div class="px-4">
    <form method="POST"
          action="{{ route('customer.review.store', $table) }}"
          x-data="{
              rating: {{ (int) old('rating', 0) }},
              hover: 0,
              name: @js(old('customer_name', session("guest:{$table->code}.name") ?? auth('customer')->user()?->name ?? '')),
              lockedName: false,
              init() {
                  if (!this.name) {
                      try {
                          const g = JSON.parse(localStorage.getItem('guest:' + @js($table->code)));
                          if (g && g.name) this.name = g.name;
                      } catch {}
                  }
                  if (this.name) this.lockedName = true;
              }
          }"
          class="card p-6 text-center">
        @csrf
        <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
            <svg class="size-7" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
        </div>
        <h1 class="mt-3 font-display text-2xl font-bold text-stone-900">How was your meal?</h1>
        <p class="text-sm text-stone-500">Tap a star to rate</p>

        <div class="mt-5 flex justify-center gap-1.5" @mouseleave="hover = 0">
            @for ($i = 1; $i <= 5; $i++)
                <button type="button" @click="rating = {{ $i }}" @mouseenter="hover = {{ $i }}" class="text-5xl transition active:scale-90"
                        :class="(hover || rating) >= {{ $i }} ? 'text-saffron-400' : 'text-stone-200'">★</button>
            @endfor
        </div>
        <p class="mt-2 h-5 text-sm font-semibold text-brand-700" x-text="['', 'Poor', 'Okay', 'Good', 'Great', 'Excellent!'][hover || rating]"></p>
        <input type="hidden" name="rating" :value="rating">

        <div x-show="rating" x-cloak x-transition class="mt-4 space-y-3 text-left">
            <div>
                <label class="label">Your Name <span class="text-red-500">*</span></label>
                <input name="customer_name" x-model="name" required maxlength="80" class="input" :readonly="lockedName" :class="lockedName && 'bg-stone-100 text-stone-500 cursor-not-allowed'" placeholder="Enter your name">
                @error('customer_name')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Comment (optional)</label>
                <textarea name="comment" rows="3" maxlength="1000" class="input" placeholder="Tell us more (optional)">{{ old('comment') }}</textarea>
            </div>
            <button class="btn-primary w-full py-3.5">Submit review</button>
        </div>
    </form>
</div>
@endsection
