@extends('admin.settings.layout')

@section('settings_title', 'Email templates')
@section('settings_sub', $template->name.' · '.$template->description)

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.email-templates.update', $template) }}" class="ad-form" id="templateForm" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <div class="row g-3">
      <div class="col-12">
        @include('admin.settings.partials.switch', ['name' => 'is_active', 'label' => 'Use this template', 'checked' => $template->is_active, 'hint' => 'When off, the built-in Laravel wording is sent instead.'])
      </div>
      <div class="col-12">
        <span class="form-label d-block">Placeholders</span>
        <div class="placeholder-chips" aria-label="Insert a placeholder">
          @foreach (array_unique([...$template->placeholders, 'site_name', 'support_phone', 'support_email']) as $placeholder)
            <button type="button" data-insert="{{ '{'.$placeholder.'}' }}">{{ '{'.$placeholder.'}' }}</button>
          @endforeach
        </div>
        <div class="form-text">Click to insert at the cursor. Values are filled in when the email is sent.</div>
      </div>
      @include('admin.settings.partials.field', ['name' => 'subject', 'label' => 'Subject', 'col' => 'col-12', 'value' => $template->subject, 'attrs' => ['maxlength' => 200, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'greeting', 'label' => 'Greeting', 'col' => 'col-12', 'value' => $template->greeting, 'optional' => true, 'attrs' => ['maxlength' => 200]])
      <div class="col-12">
        <label class="form-label" for="f_body">Message</label>
        <textarea class="form-control mono @error('body') is-invalid @enderror" id="f_body" name="body" rows="7" maxlength="5000" required>{{ old('body', $template->body) }}</textarea>
        @error('body')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">Each line becomes its own paragraph. Plain text only.</div>
      </div>
      @include('admin.settings.partials.field', ['name' => 'action_text', 'label' => 'Button text', 'value' => $template->action_text, 'optional' => true, 'hint' => 'The button links to the right page automatically.', 'attrs' => ['maxlength' => 60]])
      <div class="col-12">
        <label class="form-label" for="f_outro">Closing text<span class="opt">optional</span></label>
        <textarea class="form-control mono @error('outro') is-invalid @enderror" id="f_outro" name="outro" rows="3" maxlength="2000">{{ old('outro', $template->outro) }}</textarea>
        @error('outro')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save template</button>
    <a href="{{ route('admin.settings.email-templates.index') }}" class="btn btn-ghost-ad">Back to templates</a>
    @if ($template->editor)<span class="form-text m-0 ms-auto">Last edited by {{ $template->editor->name }}, {{ $template->updated_at->diffForHumans() }}</span>@endif
  </div>
</form>

@if ($hasDefault)
<form method="POST" action="{{ route('admin.settings.email-templates.restore', $template) }}" class="mt-3" data-confirm="Replace your wording with the default text?">
  @csrf
  <button type="submit" class="btn btn-ghost-ad btn-sm"><i class="fa-solid fa-rotate-left"></i>Restore default text</button>
</form>
@endif
@endsection
