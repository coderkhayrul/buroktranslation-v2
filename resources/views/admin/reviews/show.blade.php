@extends('layouts.admin')

@section('title', 'Review of '.$review->order->number)

@php
    $tz = config('app.display_timezone', 'UTC');
    $S = \App\Enums\ReviewStatus::class;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $review->title,
      'sub' => $review->author_name.($review->author_location ? ', '.$review->author_location : '').' · '.$review->created_at->timezone($tz)->format('M j, Y'),
      'crumbs' => ['Customers' => route('admin.customers.index'), 'Reviews' => route('admin.reviews.index'), $review->order->number => null],
  ])

  @include('admin.partials.flash', ['keys' => ['review', 'reply']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="rvBody">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="rvBody"><span class="text-warning" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span></h2>
          <span class="status {{ $review->status->badge() }}">{{ $review->status->label() }}</span>
        </div>
        <p style="white-space: pre-line;">{{ $review->body }}</p>
        <div class="d-flex flex-wrap gap-2">
          @foreach ($tags as $tag)<span class="status s-off">{{ $tag }}</span>@endforeach
          <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Verified order</span>
        </div>

        @can('moderate', $review)
        <div class="d-flex flex-wrap gap-2 mt-4">
          @if ($review->status !== $S::Approved)
            <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}">@csrf<input type="hidden" name="action" value="approve"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Publish</button></form>
          @endif
          @if ($review->status === $S::Approved)
            <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}">@csrf<input type="hidden" name="action" value="{{ $review->is_featured ? 'unfeature' : 'feature' }}"><button type="submit" class="btn btn-ghost-ad"><i class="fa-{{ $review->is_featured ? 'regular' : 'solid' }} fa-star"></i>{{ $review->is_featured ? 'Remove from homepage' : 'Feature on homepage' }}</button></form>
          @endif
          @if ($review->status !== $S::Hidden)
            <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}" data-confirm="Hide this review? It won’t be shown anywhere.">@csrf<input type="hidden" name="action" value="hide"><button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-eye-slash"></i>Hide</button></form>
          @endif
        </div>
        @endcan
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="rvReply">
        <div class="ad-card-head p-0 mb-1"><h2 id="rvReply">Reply</h2></div>
        <p class="ad-card-sub mb-3">Shown under the review when it is published.@if ($review->replied_at) Last saved by {{ $review->repliedBy?->name ?? 'the team' }} on {{ $review->replied_at->timezone($tz)->format('M j, Y') }}.@endif</p>
        @can('moderate', $review)
        <form method="POST" action="{{ route('admin.reviews.reply', $review) }}" class="ad-form" novalidate data-busy>
          @csrf
          <textarea class="form-control @error('reply') is-invalid @enderror" id="f_reply" name="reply" rows="4" maxlength="2000" aria-label="Reply">{{ old('reply', $review->reply) }}</textarea>
          @error('reply')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand"><i class="fa-solid fa-reply"></i>Save reply</button>
            <span class="form-text">Leave it empty and save to remove the reply.</span>
          </div>
        </form>
        @else
          <p class="mb-0" style="white-space: pre-line;">{{ $review->reply ?: 'No reply yet.' }}</p>
        @endcan
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="rvOrder">
        <div class="ad-card-head p-0 mb-3"><h2 id="rvOrder">Order</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Order</span><span class="text-end">@can('orders.view')<a href="{{ route('admin.orders.show', $review->order) }}">{{ $review->order->number }}</a>@else{{ $review->order->number }}@endcan</span></li>
          <li><span>Customer</span><span class="text-end">@if ($review->user)<a href="{{ route('admin.customers.show', $review->user) }}">{{ $review->user->fullName() }}</a><small class="d-block muted">{{ $review->user->email }}</small>@else{{ $review->author_name }}@endif</span></li>
          <li><span>Delivered</span><span class="text-end">{{ $review->order->delivered_at?->timezone($tz)->format('M j, Y') ?? '—' }}</span></li>
          <li><span>Shown as</span><span class="text-end">{{ $review->author_name }}@if ($review->author_location)<small class="d-block muted">{{ $review->author_location }}</small>@endif</span></li>
          <li><span>Homepage</span><span class="text-end">{{ $review->is_featured ? 'Featured' : 'No' }}</span></li>
        </ul>
      </section>
    </div>
  </div>
@endsection
