@extends('admin.layouts.app')

@section('title', 'Insights')

@section('content')
<div class="page-head">
  <div>
    <h2>Insights stories.</h2>
    <p>Stories shown on the public Insights page. The featured story appears at the top.</p>
  </div>
  <a class="btn primary" href="{{ route('admin.insights.create') }}">Add story</a>
</div>

<p class="item-list-message" role="status" @unless(session('list_success')) hidden @endunless>{{ session('list_success') }}</p>

<div id="stories" class="list-anchor">
@if($insights->isEmpty())
  <div class="empty-list-card">No stories yet.</div>
@else
  <div class="table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Story</th><th>Category</th><th>Published</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
        @foreach($insights as $insight)
          <tr id="story-{{ $insight->id }}" class="{{ (int) session('highlight_item') === $insight->id ? 'is-highlighted' : '' }}">
            <td>
              <strong>{{ $insight->title }}</strong>
              <small>/insights/{{ $insight->slug }}</small>
            </td>
            <td><span class="pill">{{ $insight->category }}</span>@if($insight->is_featured) <span class="pill">Featured</span>@endif</td>
            <td>{{ $insight->published_on?->format('d M Y') ?? 'Not set' }}</td>
            <td><span class="pill {{ $insight->is_active ? '' : 'off' }}">{{ $insight->is_active ? 'Visible' : 'Hidden' }}</span></td>
            <td>
              <div class="item-list-actions">
                <a class="btn small" href="{{ route('admin.insights.edit', $insight) }}">Edit</a>
                <form method="POST" action="{{ route('admin.insights.destroy', $insight) }}" data-confirm="Delete this story?">
                  @csrf
                  @method('DELETE')
                  <button class="btn danger small" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  {{ $insights->links() }}
@endif
</div>
@endsection
