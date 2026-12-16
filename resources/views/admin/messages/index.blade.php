@extends('layouts.admin')

@section('title', 'Messages')

@php $tz = config('app.display_timezone', 'UTC'); @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Messages',
      'sub' => 'Inquiries from the website contact form. Reply by email or turn one into a support ticket.',
      'crumbs' => ['Support' => null, 'Messages' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="msTitle">
    <div class="ad-card-head pad">
      <div><h2 id="msTitle">{{ $tabs[$filters['tab']] }}</h2></div>
      <form method="GET" action="{{ route('admin.messages.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name, email or subject" aria-label="Search messages" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter messages">
      @foreach ($tabs as $value => $label)
        @php $active = $filters['tab'] === $value; @endphp
        <a href="{{ route('admin.messages.index', array_filter(['tab' => $value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$value] }}</span></a>
      @endforeach
    </nav>

    @if ($messages->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-envelope-open"></i><p>No messages match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead><tr><th scope="col">From</th><th scope="col">Subject</th><th scope="col">Status</th><th scope="col">Received</th></tr></thead>
        <tbody>
          @foreach ($messages as $inquiry)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.messages.show', $inquiry) }}" class="o-id">@if ($inquiry->status === App\Enums\ContactMessageStatus::New)<strong>{{ $inquiry->name }}</strong>@else{{ $inquiry->name }}@endif<small>{{ $inquiry->email }}</small></a></td>
            <td class="cell-inline">{{ Str::limit($inquiry->subject, 70) }}<small class="d-block muted">{{ Str::limit($inquiry->message, 80) }}</small></td>
            <td class="cell-inline"><span class="status {{ $inquiry->status->badge() }}">{{ $inquiry->status->label() }}</span>@if ($inquiry->support_ticket_id)<span class="system-chip"><i class="fa-solid fa-headset"></i>Ticket</span>@endif</td>
            <td class="cell-inline"><span class="muted" title="{{ $inquiry->created_at->timezone($tz)->format('M j, Y g:i A') }}">{{ $inquiry->created_at->diffForHumans() }}</span></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $messages->firstItem() ?? 0 }}–{{ $messages->lastItem() ?? 0 }} of {{ $messages->total() }}</small>
      {{ $messages->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
