@extends('layouts.customer_portal', ['title' => 'My Reviews'])

@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('customer.portal.reviews.store') }}" x-data="{ rating: 5, hover: 0 }" class="card space-y-4 p-5 text-center">
        @csrf
        <h2 class="font-display text-xl font-bold text-stone-900">Share a Review</h2>
        <div class="flex justify-center gap-1" @mouseleave="hover = 0">
            @for ($i = 1; $i <= 5; $i++)
                <button type="button" @click="rating = {{ $i }}" @mouseenter="hover = {{ $i }}" class="text-4xl transition active:scale-90"
                        :class="(hover || rating) >= {{ $i }} ? 'text-saffron-400' : 'text-stone-200'">★</button>
            @endfor
        </div>
        <input type="hidden" name="rating" :value="rating">

        <div class="text-left">
            <label class="label">Table (optional)</label>
            <x-select name="dining_table_id"
                      :options="$tables->pluck('name', 'id')->all()"
                      placeholder="General" />
        </div>

        <div class="text-left">
            <label class="label">Your Feedback</label>
            <textarea name="comment" rows="3" maxlength="1000" placeholder="How was the food & service?" class="input"></textarea>
        </div>

        <button class="btn-primary w-full py-3">Submit Review</button>
    </form>

    <div class="space-y-3">
        <h2 class="font-bold text-stone-900">Your Submitted Reviews</h2>
        @forelse ($reviews as $r)
            <div class="card p-4">
                <div class="flex items-center justify-between">
                    <span class="text-lg text-saffron-400">{{ str_repeat('★', $r->rating) }}<span class="text-stone-200">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                    <span class="text-xs text-stone-500">{{ $r->diningTable?->name ?? 'General' }} · {{ $r->created_at->diffForHumans() }}</span>
                </div>
                @if ($r->comment)<p class="mt-2 text-sm text-stone-700">{{ $r->comment }}</p>@endif
            </div>
        @empty
            <div class="card p-8 text-center text-sm text-stone-400">You haven't submitted any reviews yet.</div>
        @endforelse
    </div>
</div>
@endsection
