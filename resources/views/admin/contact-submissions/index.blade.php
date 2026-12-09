@extends('admin.layouts.app')

@section('title', 'Contact Responses')

@section('content')
<style>
  .contact-bulk-toolbar{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:12px;margin:0 0 12px}
  .contact-bulk-toolbar .muted{font-size:.85rem}
  .contact-bulk-toolbar .btn:disabled{opacity:.45;cursor:not-allowed;transform:none;box-shadow:none}
  .admin-table th.contact-select-col,.admin-table td.contact-select-col{width:52px;text-align:center;padding-inline:12px}
  .contact-services{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:14px;margin:0 0 22px}
  .contact-service{display:grid;gap:10px;align-content:start;border:1px solid var(--admin-line);border-radius:20px;padding:16px 18px;background:rgba(255,255,255,.04)}
  .contact-service-head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
  .contact-service .help{margin:0}
  .contact-service form{margin:0}
  .contact-service-state{border-radius:999px;padding:4px 10px;font-size:.74rem;font-weight:900;white-space:nowrap}
  .contact-service-state.is-good{background:rgba(52,211,153,.14);color:#b7f5dc}
  .contact-service-state.is-bad{background:rgba(255,92,108,.14);color:#ffd3da}
  .contact-service-state.is-idle{background:rgba(255,255,255,.08);color:var(--admin-muted)}
  .contact-email-flag{display:inline-block;margin-top:6px;font-size:.74rem;font-weight:800;color:#ffb4bf}
  .admin-table input.contact-response-checkbox{appearance:auto;width:18px;height:18px;margin:0;padding:0;border:0;border-radius:4px;vertical-align:middle;accent-color:var(--admin-blue);cursor:pointer}
</style>

<div class="page-head">
  <div>
    <h2>Contact responses.</h2>
    <p>Messages submitted from the public contact form are saved here.</p>
  </div>
  <div class="button-row">
    <span class="pill">{{ $totalCount }} total</span>
    <span class="pill {{ $unreadCount > 0 ? '' : 'off' }}">{{ $unreadCount }} unread</span>
    @if($emailFailedCount > 0)
      <span class="pill off">{{ $emailFailedCount }} {{ $emailFailedCount === 1 ? 'email' : 'emails' }} not sent yet</span>
    @endif
  </div>
</div>

<nav class="tr-tabs" aria-label="Contact responses">
  <a href="{{ route('admin.contact-submissions.index') }}" class="{{ $showSpam ? '' : 'active' }}" @if(! $showSpam) aria-current="page" @endif>Inbox</a>
  <a href="{{ route('admin.contact-submissions.index', ['view' => 'spam']) }}" class="{{ $showSpam ? 'active' : '' }}" @if($showSpam) aria-current="page" @endif>
    Spam @if($spamCount > 0)<span class="nav-count" aria-label="{{ $spamCount }} kept as spam">{{ $spamCount }}</span>@endif
  </a>
</nav>
@if($showSpam)
  <p class="help" style="margin:0 0 16px;max-width:760px">The spam filters kept these messages apart. No email was sent for them. If a real person ended up here, open it and press <strong>This is not spam</strong>: it moves to the inbox and the email is sent.</p>
@endif

@if(! $showSpam && $services->isNotEmpty())
  {{-- Health of the outside services the form uses (docs/API_STANDARD_RECAPTCHA.md, API_STANDARD_EMAIL.md) --}}
  <section class="contact-services" aria-label="Contact form services">
    @foreach($services as $service)
      @php
        $isCaptcha = $service->key === \App\Models\ApiIntegration::RECAPTCHA;
        $inUse = $isCaptcha ? $captchaOn : $mailer === 'e2a';
        $paused = $service->circuitOpen();
        $failing = ! $paused && $service->last_failure_at && (! $service->last_success_at || $service->last_failure_at->gt($service->last_success_at));
        [$label, $tone] = match (true) {
          ! $inUse => ['Not in use', 'idle'],
          $paused => ['Paused until ' . $service->circuit_open_until->format('H:i'), 'bad'],
          $failing => ['Last call failed', 'bad'],
          $service->last_success_at !== null => ['Working', 'good'],
          default => ['No calls yet', 'idle'],
        };
      @endphp
      <div class="contact-service">
        <div class="contact-service-head">
          <strong>{{ $service->name }}</strong>
          <span class="contact-service-state is-{{ $tone }}">{{ $label }}</span>
        </div>
        <p class="help">
          @if(! $inUse)
            {{ $isCaptcha ? 'Switched off (CONTACT_CAPTCHA_ENABLED in .env).' : 'Emails go through the "' . $mailer . '" mailer instead.' }}
          @else
            Last worked: {{ $service->last_success_at?->diffForHumans() ?? 'never' }}.
            @if($failing && $service->last_error)
              <br>Last problem: {{ \Illuminate\Support\Str::limit($service->last_error, 160) }}
            @endif
          @endif
        </p>
        @if($isCaptcha)
          <form method="POST" action="{{ route('admin.contact-submissions.test-captcha') }}">
            @csrf
            <button class="btn small" type="submit">Test the spam check</button>
          </form>
        @endif
      </div>
    @endforeach
  </section>
@endif

@if($showSpam && $spamCount > 0)
  <form class="contact-bulk-toolbar" method="POST" action="{{ route('admin.contact-submissions.destroy-spam') }}" onsubmit="return confirm('Permanently delete all {{ $spamCount }} spam messages? This cannot be undone.')">
    @csrf
    @method('DELETE')
    <button class="btn small danger" type="submit">Delete all {{ $spamCount }} spam</button>
  </form>
@endif

@if($items->count())
  <form id="contact-bulk-form" class="contact-bulk-toolbar" method="POST" action="{{ route('admin.contact-submissions.bulk-destroy') }}">
    @csrf
    @method('DELETE')
    <span class="muted" id="contact-selected-count" role="status" aria-live="polite">0 selected on this page</span>
    <button class="btn small danger" id="contact-bulk-delete" type="submit" disabled>Delete selected</button>
  </form>
@endif

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr>
        <th class="contact-select-col">
          <input type="checkbox" class="contact-response-checkbox" id="contact-select-all" aria-label="Select all contact responses on this page" @disabled(!$items->count())>
        </th>
        <th>Date</th>
        <th>Name</th>
        <th>Contact</th>
        <th>Need</th>
        <th>Message</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $item)
        <tr>
          <td class="contact-select-col">
            <input type="checkbox" class="contact-response-checkbox contact-row-select" name="ids[]" value="{{ $item->id }}" form="contact-bulk-form" aria-label="Select response from {{ $item->name }}">
          </td>
          <td>{{ $item->created_at?->format('d M Y, h:i A') }}</td>
          <td>
            <strong>{{ $item->name }}</strong>
            @if($item->company_name)
              <br><span class="muted">{{ $item->company_name }}</span>
            @endif
          </td>
          <td>
            <a href="mailto:{{ $item->email }}">{{ $item->email }}</a>
            @if($item->phone)
              <br><span class="muted">{{ $item->phone }}</span>
            @endif
          </td>
          <td>{{ collect($item->support_types ?? [])->filter()->join(', ') ?: ($item->need ?: '—') }}</td>
          <td>{{ \Illuminate\Support\Str::limit($item->message, 90) }}</td>
          <td>
            <span class="pill {{ $item->status === 'unread' ? '' : 'off' }}">{{ ucfirst($item->status) }}</span>
            @if($item->status === 'spam' && $item->spam_reason)
              <br><span class="muted" style="font-size:.78rem">{{ \Illuminate\Support\Str::limit($item->spam_reason, 90) }}</span>
            @endif
            @if(in_array($item->email_status, [\App\Models\ContactSubmission::EMAIL_FAILED, \App\Models\ContactSubmission::EMAIL_NOT_SENT], true))
              <br><span class="contact-email-flag">Email not sent</span>
            @endif
          </td>
          <td class="button-row">
            <a class="btn small primary" href="{{ route('admin.contact-submissions.show', $item) }}">View</a>
            <form class="danger-inline" method="POST" action="{{ route('admin.contact-submissions.destroy', $item) }}" onsubmit="return confirm('Delete this contact response?')">
              @csrf
              @method('DELETE')
              <button class="btn small danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="8">{{ $showSpam ? 'No spam kept. Nothing was caught by the filters.' : 'No contact responses yet.' }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@if($items->hasPages())
  {{ $items->links('admin.partials.pagination') }}
@endif

@if($items->count())
<script>
(() => {
  const form = document.getElementById('contact-bulk-form');
  const selectAll = document.getElementById('contact-select-all');
  const rows = Array.from(document.querySelectorAll('.contact-row-select'));
  const deleteButton = document.getElementById('contact-bulk-delete');
  const selectedCount = document.getElementById('contact-selected-count');

  const updateSelection = () => {
    const count = rows.filter((checkbox) => checkbox.checked).length;
    deleteButton.disabled = count === 0;
    selectedCount.textContent = `${count} selected on this page`;
    selectAll.checked = count === rows.length;
    selectAll.indeterminate = count > 0 && count < rows.length;
  };

  selectAll.addEventListener('change', () => {
    rows.forEach((checkbox) => { checkbox.checked = selectAll.checked; });
    updateSelection();
  });

  rows.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));

  form.addEventListener('submit', (event) => {
    const count = rows.filter((checkbox) => checkbox.checked).length;
    if (count === 0 || !window.confirm(`Permanently delete ${count} selected contact ${count === 1 ? 'response' : 'responses'}? This cannot be undone.`)) {
      event.preventDefault();
    }
  });

  updateSelection();
})();
</script>
@endif
@endsection
