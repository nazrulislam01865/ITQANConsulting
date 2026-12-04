<article class="card section-card">
  <div>
    <div class="section-key">{{ $section->section_key }}</div>
    <h3>{{ $section->admin_title }}</h3>
    <p>{{ $section->label ?: 'No label set' }} • {{ $section->items_count }} item(s)</p>
    <div class="section-card-status"><span class="pill {{ $section->is_active ? '' : 'off' }}">{{ $section->is_active ? 'Active' : 'Hidden' }}</span></div>
  </div>
  <a class="btn primary" href="{{ route('admin.home.sections.edit', $section) }}">Edit</a>
</article>
