@extends('admin.settings.layout')

@section('settings_title', 'Notifications')
@section('settings_sub', 'Choose who gets an email for each event. Text messages are set up under SMS.')

@php
    $audiences = ['customer' => 'Customer', 'admin' => 'Admin team', 'linguist' => 'Linguist'];
    $smsOn = (bool) $sms['enabled'];
@endphp

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.notifications.update') }}" class="ad-form ad-form-wide" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <h3>Events</h3>
    <p>Email text comes from <a href="{{ route('admin.settings.email-templates.index') }}">Email templates</a>.</p>
    <div class="table-responsive">
      <table class="ad-table no-check notif-table">
        <thead>
          <tr>
            <th scope="col">Event</th>
            @foreach ($audiences as $label)
              <th scope="col" class="text-center">Email to {{ Str::lower($label) }}</th>
            @endforeach
            <th scope="col" class="text-center">SMS</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($events as $event)
          <tr>
            <td class="cell-main wrap"><strong class="d-block">{{ $event->label() }}</strong><span class="muted">{{ $event->description() }}</span></td>
            @foreach ($audiences as $audience => $label)
              @php $key = $event->value.'_'.$audience.'_email'; @endphp
              <td class="text-center cell-inline">
                @if (in_array($audience, $event->emailAudiences(), true))
                  <input type="hidden" name="{{ $key }}" value="0">
                  <input class="form-check-input" type="checkbox" role="switch" name="{{ $key }}" value="1" @checked(old($key, $values[$key])) aria-label="{{ $event->label() }}: email to {{ Str::lower($label) }}">
                @else
                  <span class="muted" aria-label="Not available">—</span>
                @endif
              </td>
            @endforeach
            <td class="text-center cell-inline">
              @if ($smsOn && $sms['event_'.$event->value])
                <a href="{{ route('admin.settings.sms.edit') }}" class="status s-done"><i class="fa-solid fa-comment-sms"></i>On</a>
              @else
                <a href="{{ route('admin.settings.sms.edit') }}" class="status s-off"><i class="fa-solid fa-comment-slash"></i>Off</a>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="ad-form-section ad-form-narrow">
    <h3>Admin team recipients</h3>
    <p>Who gets the "Email to admin team" messages.</p>
    <label class="form-label" for="f_admin_recipients">Email addresses<span class="opt">one per line, up to 10</span></label>
    <textarea class="form-control @error('admin_recipients') is-invalid @enderror" id="f_admin_recipients" name="admin_recipients" rows="4" maxlength="1000" spellcheck="false" placeholder="orders@example.com">{{ old('admin_recipients', $values['admin_recipients']) }}</textarea>
    @error('admin_recipients')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="form-text">If empty, admin emails go to the support email in General settings.</div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save notifications</button>
  </div>
</form>
@endsection
