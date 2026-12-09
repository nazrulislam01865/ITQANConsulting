@extends('admin.layouts.app')

@section('title', 'Contact Response')

@section('content')
<div class="page-head">
  <div>
    <h2>Contact response.</h2>
    <p>Submitted on {{ $submission->created_at?->format('d M Y, h:i A') }}.</p>
  </div>
  <div class="button-row">
    <a class="btn" href="{{ route('admin.contact-submissions.index', $submission->isSpam() ? ['view' => 'spam'] : []) }}">Back to {{ $submission->isSpam() ? 'Spam' : 'Responses' }}</a>
    @unless($submission->isSpam())
      <form method="POST" action="{{ route('admin.contact-submissions.spam', $submission) }}" onsubmit="return confirm('Move this message to Spam?')">
        @csrf
        <button class="btn" type="submit">Mark as spam</button>
      </form>
    @endunless
    <form class="danger-inline" method="POST" action="{{ route('admin.contact-submissions.destroy', $submission) }}" onsubmit="return confirm('Delete this contact response?')">
      @csrf
      @method('DELETE')
      <button class="btn danger" type="submit">Delete</button>
    </form>
  </div>
</div>

@if($submission->isSpam())
  <div class="card" style="margin-bottom:18px;border-color:rgba(255,184,77,.45)">
    <div class="section-card" style="flex-wrap:wrap">
      <div>
        <h3>Kept as spam <span class="pill off">No email sent</span></h3>
        <p>{{ $submission->spam_reason ?: 'The spam filters kept this message apart.' }}</p>
      </div>
      <form method="POST" action="{{ route('admin.contact-submissions.not-spam', $submission) }}">
        @csrf
        <button class="btn small primary" type="submit">This is not spam</button>
      </form>
    </div>
  </div>
@endif

<div class="grid two">
  <div class="card light">
    <h3>Sender</h3>
    <p><strong>Name:</strong> {{ $submission->name }}</p>
    <p><strong>Company:</strong> {{ $submission->company_name ?: '—' }}</p>
    <p><strong>Email:</strong> <a href="mailto:{{ $submission->email }}">{{ $submission->email }}</a></p>
    <p><strong>Phone / WhatsApp:</strong> {{ $submission->phone ?: '—' }}</p>
  </div>

  <div class="card light">
    <h3>Request Details</h3>
    <p><strong>Support requested:</strong> {{ collect($submission->support_types ?? [])->filter()->join(', ') ?: ($submission->need ?: '—') }}</p>
    <p><strong>Problem areas:</strong> {{ collect($submission->areas ?? [])->filter()->join(', ') ?: '—' }}</p>
    <p><strong>Budget:</strong> {{ $submission->budget_range ?: '—' }}</p>
    <p><strong>Preferred Method:</strong> {{ $submission->preferred_contact_method ?: '—' }}</p>
  </div>
</div>

<div class="card light" style="margin-top:18px">
  <h3>Message</h3>
  <p style="white-space:pre-line">{{ $submission->message }}</p>
</div>

@php
  $emailState = match ($submission->email_status) {
    \App\Models\ContactSubmission::EMAIL_SENT => ['Sent', ''],
    \App\Models\ContactSubmission::EMAIL_FAILED => ['Not sent yet', 'off'],
    \App\Models\ContactSubmission::EMAIL_NOT_SENT => ['Not sent', 'off'],
    default => ['Not recorded', 'off'],
  };
@endphp
<div class="card" style="margin-top:18px">
  <div class="section-card" style="flex-wrap:wrap">
    <div>
      <h3>Notification email <span class="pill {{ $emailState[1] }}">{{ $emailState[0] }}</span></h3>
      <p>
        @if($submission->email_status === \App\Models\ContactSubmission::EMAIL_SENT)
          Sent {{ $submission->email_sent_at?->format('d M Y, h:i A') }} to {{ config('itqan_contact.recipient_email') }}.
        @elseif($submission->email_status === \App\Models\ContactSubmission::EMAIL_FAILED)
          Tried {{ $submission->email_attempts }} {{ $submission->email_attempts === 1 ? 'time' : 'times' }}, last {{ $submission->email_last_tried_at?->diffForHumans() }}.
          @if($submission->email_attempts < \App\Services\Frontend\ContactNotifier::MAX_ATTEMPTS && $submission->created_at?->gt(now()->subHours(\App\Services\Frontend\ContactNotifier::RETRY_HOURS)))
            It is tried again automatically every 15 minutes.
          @else
            Automatic retries have stopped; use the button to try again.
          @endif
        @elseif($submission->email_status === null)
          This response was saved before email tracking existed.
        @endif
      </p>
      @if($submission->email_error)
        <p class="help" style="margin-top:8px">Reason: {{ $submission->email_error }}</p>
      @endif
      @if($submission->email_correlation_id)
        <p class="help">Tracking ID: <code>{{ $submission->email_correlation_id }}</code></p>
      @endif
    </div>
    <form method="POST" action="{{ route('admin.contact-submissions.resend-email', $submission) }}">
      @csrf
      <button class="btn small {{ $submission->email_status === \App\Models\ContactSubmission::EMAIL_SENT ? '' : 'primary' }}" type="submit">Send email again</button>
    </form>
  </div>
</div>

<div class="card" style="margin-top:18px">
  <h3>Technical Info</h3>
  <p><strong>IP:</strong> {{ $submission->ip_address ?: '—' }}</p>
  <p><strong>User Agent:</strong> {{ $submission->user_agent ?: '—' }}</p>
</div>
@endsection
