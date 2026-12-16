@extends('layouts.admin')

@section('title', 'Order '.$order->number)

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $S = \App\Enums\OrderStatus::class;
    $when = fn ($at): string => $at ? $at->timezone($tz)->format('M j, Y g:i A') : '—';
    $next = $order->status->next();
    $canDeliver = in_array($order->status, [$S::Translating, $S::InReview], true);
    $canRevise = in_array($order->status, [$S::InReview, $S::Delivered], true);
    $steps = [
        [$S::Received, 'Order received', $order->placed_at],
        [$S::FilesChecked, 'Files checked', $order->files_checked_at],
        [$S::Translating, 'Translating', $order->translating_at],
        [$S::InReview, 'Second-linguist review', $order->review_at],
        [$S::Delivered, 'Delivered', $order->delivered_at],
    ];
    $stage = $order->status->stage();
    $lines = $order->details['lines'] ?? [];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $order->number.' · '.$order->customer_name,
      'sub' => $order->service_type->label().' · '.$order->pairLabel().' · '.$order->quantityLabel().($order->placed_at ? ' · placed '.$order->placed_at->timezone($tz)->format('M j, Y g:i A') : ''),
      'crumbs' => ['Orders' => route('admin.orders.index'), $order->number => null],
  ])

  @include('admin.partials.flash', ['keys' => ['status', 'files', 'revision', 'linguist_id', 'reassign_reason', 'source_language_id', 'target_language_id', 'units', 'rate', 'due_at', 'file', 'kind', 'body']])

  @if ($order->revision_requested_at && $order->status === \App\Enums\OrderStatus::Delivered)
  <div class="ad-alert mb-3" role="status">
    <span class="ad-alert-icon"><i class="fa-solid fa-rotate-left"></i></span>
    <p><strong>The customer asked for changes</strong> on {{ $order->revision_requested_at->timezone($tz)->format('M j, g:i A') }}. Their message is in the internal notes. Start the revision below when it is ready to go back to the linguist.</p>
  </div>
  @endif

  <div class="row g-3">
    <div class="col-lg-7">
      {{-- Pipeline --}}
      <section class="ad-card h-auto" aria-labelledby="ordPipeline">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="ordPipeline">Progress</h2>
          <span class="status {{ $order->status->badge() }}"><i class="fa-solid {{ $order->status->icon() }}"></i>{{ $order->status->label() }}</span>
        </div>
        @if ($order->status === $S::PendingPayment)
          <p class="mb-0 muted">Waiting for payment{{ $order->payment_gateway ? ' by '.$order->payment_gateway->label() : '' }}. Work starts once it arrives.</p>
        @elseif ($order->status === $S::Cancelled)
          <p class="mb-0">Cancelled {{ $when($order->cancelled_at) }}.@if ($order->cancel_reason) <span class="muted">{{ $order->cancel_reason }}</span>@endif</p>
        @else
          <ul class="sys-list list-unstyled">
            @foreach ($steps as $i => [$status, $label, $at])
              @php $done = $stage !== null && $i <= $stage; @endphp
              <li>
                <span><i class="fa-solid {{ $done ? 'fa-circle-check text-success' : 'fa-circle text-muted' }} me-2"></i>{{ $label }}@if ($i === $stage && $status !== $S::Delivered) <small class="muted">· now</small>@endif</span>
                <span class="text-end muted">{{ $done ? $when($at) : '' }}</span>
              </li>
            @endforeach
          </ul>
        @endif

        @can('manage', $order)
          @if ($next)
            <form method="POST" action="{{ route('admin.orders.advance', $order) }}" class="mt-3" data-confirm="Move {{ $order->number }} to {{ $next->label() }}?">
              @csrf
              <button type="submit" class="btn btn-brand"><i class="fa-solid {{ $next->icon() }}"></i>Mark as {{ strtolower($next->label()) }}</button>
              <small class="muted ms-2">Linguists move it to translating and review when they start and deliver.</small>
            </form>
          @endif
        @endcan
      </section>

      {{-- Customer documents --}}
      <section class="ad-card h-auto mt-3" aria-labelledby="ordSource">
        <div class="ad-card-head p-0 mb-3"><h2 id="ordSource">Customer documents</h2></div>
        @include('admin.orders.partials.files', ['files' => $sourceFiles, 'empty' => 'No documents uploaded.', 'selectable' => false])
        @if ($order->service_type === \App\Enums\ServiceType::Certified && $sourceFiles->isNotEmpty())
          <p class="form-text mb-0 mt-2">The customer counted {{ $order->quantityLabel() }}. Check the count against our estimate before work starts.</p>
        @endif
      </section>

      {{-- Translations and delivery --}}
      <section class="ad-card h-auto mt-3" aria-labelledby="ordWork">
        <div class="ad-card-head p-0 mb-1"><h2 id="ordWork">Translations and certificate</h2></div>
        <p class="ad-card-sub mb-3">Files from the linguist and the team. Tick the ones the customer should receive, then deliver.</p>
        @if ($canDeliver)
          @can('manage', $order)
          <form method="POST" action="{{ route('admin.orders.deliver', $order) }}" id="deliverForm" data-confirm="Deliver {{ $order->number }}? The customer is told the translation is ready." data-busy>
            @csrf
          </form>
          @endcan
        @endif
        @include('admin.orders.partials.files', ['files' => $workFiles, 'empty' => 'Nothing uploaded yet.', 'selectable' => $canDeliver && auth('admin')->user()->can('manage', $order)])
        @error('files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @if ($canDeliver)
          @can('manage', $order)
            <div class="ad-form-actions"><button type="submit" form="deliverForm" class="btn btn-brand"><i class="fa-solid fa-paper-plane"></i>Deliver to customer</button></div>
          @endcan
        @endif

        @if ($order->status->isOpen() || $order->status === $S::Delivered)
          @can('manage', $order)
          <form method="POST" action="{{ route('admin.orders.files', $order) }}" enctype="multipart/form-data" class="ad-form mt-3" novalidate data-busy>
            @csrf
            <div class="row g-2 align-items-end">
              <div class="col-sm-4">
                <label class="form-label" for="up_kind">Upload</label>
                <select class="form-select" id="up_kind" name="kind">
                  <option value="certificate" @selected(old('kind', 'certificate') === 'certificate')>Certificate</option>
                  <option value="translation" @selected(old('kind') === 'translation')>Translation</option>
                </select>
              </div>
              <div class="col-sm-8">
                <label class="form-label visually-hidden" for="up_file">File</label>
                <input type="file" class="form-control @error('file') is-invalid @enderror" id="up_file" name="file" accept=".pdf,.doc,.docx" required>
              </div>
            </div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-upload"></i>Upload file</button></div>
          </form>
          @endcan
        @endif
      </section>

      @if ($canRevise)
        @can('manage', $order)
        <section class="ad-card h-auto mt-3" aria-labelledby="ordRevision">
          <div class="ad-card-head p-0 mb-1"><h2 id="ordRevision">Request a revision</h2></div>
          <p class="ad-card-sub mb-3">The order goes back to translating and the linguist who delivered sees your note.</p>
          <form method="POST" action="{{ route('admin.orders.revision', $order) }}" class="ad-form" novalidate>
            @csrf
            <label class="form-label" for="rev_body">What needs to change?</label>
            <textarea class="form-control" id="rev_body" name="body" rows="3" maxlength="2000" required>{{ old('body') }}</textarea>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="from_customer" value="1" id="rev_customer" @checked(old('from_customer', $order->revision_requested_at !== null))>
              <label class="form-check-label" for="rev_customer">The customer asked for this</label>
            </div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-rotate-left"></i>Send back for revision</button></div>
          </form>
        </section>
        @endcan
      @endif

      {{-- Internal notes --}}
      <section class="ad-card h-auto mt-3" aria-labelledby="ordNotes">
        <div class="ad-card-head p-0 mb-1"><h2 id="ordNotes">Internal notes</h2></div>
        <p class="ad-card-sub mb-3">Only the team sees these.</p>
        @forelse ($order->notes as $note)
          <div class="mb-3 pb-3 border-bottom">
            <div class="d-flex justify-content-between gap-2">
              <strong>{{ $note->admin?->name ?? ($note->admin_id === null && str_starts_with($note->body, 'Customer revision request') ? 'Customer' : 'Admin') }}</strong>
              <small class="muted">{{ $note->created_at->timezone($tz)->format('M j, g:i A') }}</small>
            </div>
            <p class="mb-0 mt-1" style="white-space: pre-line;">{{ $note->body }}</p>
          </div>
        @empty
          <p class="muted">No notes yet.</p>
        @endforelse
        @can('manage', $order)
        <form method="POST" action="{{ route('admin.orders.notes', $order) }}" class="ad-form" novalidate>
          @csrf
          <label class="form-label visually-hidden" for="note_body">Add a note</label>
          <textarea class="form-control" id="note_body" name="body" rows="2" maxlength="2000" placeholder="Add a note for the team" required></textarea>
          <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-comment"></i>Add note</button></div>
        </form>
        @endcan
      </section>
    </div>

    <div class="col-lg-5">
      {{-- Customer and order --}}
      <section class="ad-card h-auto" aria-labelledby="ordDetails">
        <div class="ad-card-head p-0 mb-3"><h2 id="ordDetails">Order details</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Customer</span><span class="text-end">{{ $order->customer_name }}<small class="d-block muted"><a href="mailto:{{ $order->customer_email }}">{{ $order->customer_email }}</a>@if ($order->customer_phone) · {{ $order->customer_phone }}@endif</small>@if ($order->user)<small class="d-block muted">Signed-in customer</small>@endif</span></li>
          <li><span>Service</span><span class="text-end">{{ $order->service_type->label() }}<small class="d-block muted">{{ $order->pairLabel() }} · {{ $order->quantityLabel() }}</small></span></li>
          @if ($order->purpose)<li><span>For</span><span class="text-end">{{ $order->purpose->label() }}</span></li>@endif
          <li><span>Speed</span><span class="text-end">{{ $order->rush ? 'Rush' : 'Standard' }}</span></li>
          @php $extras = array_filter(['Notarization' => $order->notarization && ! $order->apostille, 'Apostille (with notarization)' => $order->apostille, 'Printed copy' => $order->printed_copy]); @endphp
          @if ($extras)<li><span>Add-ons</span><span class="text-end">{{ implode(', ', array_keys($extras)) }}</span></li>@endif
          @if ($order->name_spelling)<li><span>Name spelling</span><span class="text-end">{{ $order->name_spelling }}</span></li>@endif
          <li>
            <span>Due</span>
            <span class="text-end {{ $order->isOverdue() ? 'text-danger' : '' }}">{{ $when($order->due_at) }}@if ($order->isOverdue())<small class="d-block">Overdue</small>@endif</span>
          </li>
          <li><span>Updates</span><span class="text-end">{{ $order->notify_email ? 'Email' : 'No progress emails' }}{{ $order->notify_sms ? ' and SMS' : '' }}</span></li>
          @if ($order->quote)<li><span>From quote</span><span class="text-end">@can('view', $order->quote)<a href="{{ route('admin.quotes.show', $order->quote) }}">{{ $order->quote->reference }}</a>@else{{ $order->quote->reference }}@endcan</span></li>@endif
        </ul>
        @if ($order->customer_notes)
          <h3 class="h6 mt-4">Customer notes</h3>
          <p class="mb-0" style="white-space: pre-line;">{{ $order->customer_notes }}</p>
        @endif
        @if ($order->status->isOpen())
          @can('manage', $order)
          <form method="POST" action="{{ route('admin.orders.reschedule', $order) }}" class="ad-form mt-3" novalidate>
            @csrf
            <label class="form-label" for="due_at">Change the due date</label>
            <div class="d-flex gap-2">
              <input type="datetime-local" class="form-control @error('due_at') is-invalid @enderror" id="due_at" name="due_at" value="{{ old('due_at', $order->due_at?->timezone($tz)->format('Y-m-d\TH:i')) }}" required>
              <button type="submit" class="btn btn-ghost-ad">Save</button>
            </div>
            <div class="form-text">{{ $tz }} time. The customer sees the new date on the tracking page.</div>
          </form>
          @endcan
        @endif
      </section>

      {{-- Price and payment --}}
      <section class="ad-card h-auto mt-3" aria-labelledby="ordPrice">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="ordPrice">Price</h2>
          <span class="status {{ $order->isPaid() ? 's-done' : 's-off' }}">{{ $order->payment_status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          @foreach ($lines as $line)
            <li><span>{{ $line['label'] }}@if (! empty($line['note']))<small class="d-block muted">{{ $line['note'] }}</small>@endif</span><span class="text-end">{{ $money((int) $line['amount_cents']) }}</span></li>
          @endforeach
          @if ($order->discount_cents > 0)<li><span>Discount{{ $order->promo_code ? ' ('.$order->promo_code.')' : '' }}</span><span class="text-end">−{{ $money($order->discount_cents) }}</span></li>@endif
          <li><span><strong>Total</strong></span><span class="text-end"><strong>{{ $money($order->total_cents) }}</strong></span></li>
          @if ($order->refunded_cents > 0)<li><span>Refunded</span><span class="text-end">{{ $money($order->refunded_cents) }}</span></li>@endif
        </ul>
        @if ($order->payments->isNotEmpty())
          @can('viewAny', \App\Models\Payment::class)
            <ul class="sys-list list-unstyled mt-3">
              @foreach ($order->payments as $payment)
                <li><span><a href="{{ route('admin.payments.show', $payment) }}">{{ $payment->gateway->label() }}</a><small class="d-block muted">{{ $payment->created_at->timezone($tz)->format('M j, g:i A') }}</small></span><span class="text-end">{{ $money($payment->amount_cents) }}<small class="d-block muted">{{ $payment->status->label() }}</small></span></li>
              @endforeach
            </ul>
          @endcan
        @endif
      </section>

      {{-- Linguist --}}
      <section class="ad-card h-auto mt-3" aria-labelledby="ordLinguist">
        <div class="ad-card-head p-0 mb-3"><h2 id="ordLinguist">Linguist</h2></div>
        @if ($order->assignments->isEmpty())
          <p class="muted">Not assigned yet.</p>
        @else
          <ul class="sys-list list-unstyled">
            @foreach ($order->assignments as $a)
              <li>
                <span><a href="{{ route('admin.assignments.show', $a) }}">{{ $a->linguist->fullName() }}</a><small class="d-block muted">Due {{ $a->due_at->timezone($tz)->format('M j, g:i A') }}</small></span>
                <span class="text-end"><span class="status {{ $a->status->badge() }}">{{ $a->status->label() }}</span></span>
              </li>
            @endforeach
          </ul>
        @endif

        @if ($order->status->isOpen())
          @can('manage', $order)
            @include('admin.orders.partials.assign-form')
          @endcan
        @endif
      </section>

      {{-- Shipment --}}
      @if ($order->shipment)
        @php $sh = $order->shipment; @endphp
        <section class="ad-card h-auto mt-3" aria-labelledby="ordShipment">
          <div class="ad-card-head p-0 mb-3">
            <h2 id="ordShipment">Printed copy</h2>
            <span class="status {{ $sh->status->badge() }}"><i class="fa-solid {{ $sh->status->icon() }}"></i>{{ $sh->status->label() }}</span>
          </div>
          <ul class="sys-list list-unstyled">
            <li><span>Method</span><span class="text-end">{{ $sh->method->label() }}</span></li>
            <li><span>To</span><span class="text-end">{{ $sh->recipient_name }}<small class="d-block muted">{{ $sh->addressLabel() }}</small></span></li>
            @if ($sh->tracking_number)<li><span>Tracking</span><span class="text-end">{{ $sh->courier }} · {{ $sh->tracking_number }}</span></li>@endif
          </ul>
          @can('view', $sh)
            <a href="{{ route('admin.shipping.edit', $sh) }}" class="btn btn-ghost-ad btn-sm mt-3"><i class="fa-solid fa-truck-fast"></i>Manage shipment</a>
          @endcan
        </section>
      @endif

      {{-- Cancel --}}
      @if ($order->status->isOpen() || $order->status === $S::PendingPayment)
        @can('manage', $order)
        <section class="ad-card h-auto mt-3" aria-labelledby="ordCancel">
          <div class="ad-card-head p-0 mb-1"><h2 id="ordCancel">Cancel order</h2></div>
          <p class="ad-card-sub mb-3">Linguist work on it is cancelled too. A payment is not refunded automatically: refund it from Finance → Payments.</p>
          <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="ad-form" novalidate data-confirm="Cancel order {{ $order->number }}?">
            @csrf
            <label class="form-label" for="cancel_body">Reason</label>
            <input type="text" class="form-control" id="cancel_body" name="body" maxlength="500" required>
            <div class="ad-form-actions"><button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-ban"></i>Cancel order</button></div>
          </form>
        </section>
        @endcan
      @endif
    </div>
  </div>
@endsection
