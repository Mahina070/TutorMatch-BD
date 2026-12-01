@extends('admin.layout')
@section('title', 'Reviews')
@section('content')
<h1>Ratings and reviews</h1>
<div class="tabs">
  @foreach (['pending' => 'To moderate', 'published' => 'Published', 'hidden' => 'Hidden', 'all' => 'All'] as $key => $label)
    <a href="{{ route('admin.reviews.index', ['status' => $key]) }}" @class(['on' => $status === $key])>{{ $label }}</a>
  @endforeach
</div>

<div class="card">
  <table>
    <tr><th>Tutor</th><th>Rating</th><th>Review</th><th>By</th><th>Status</th><th></th></tr>
    @forelse ($reviews as $r)
      <tr>
        <td><b>{{ $r->tutorProfile->user->name }}</b></td>
        <td>{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</td>
        <td>{{ $r->comment }}</td>
        <td>{{ $r->reviewer->name }}</td>
        <td><span class="badge {{ $r->status }}">{{ $r->status }}</span></td>
        <td class="row">
          @if ($r->status !== 'published')
            <form method="POST" action="{{ route('admin.reviews.approve', $r) }}">@csrf<button class="btn sm primary">Publish</button></form>
          @endif
          @if ($r->status !== 'hidden')
            <form method="POST" action="{{ route('admin.reviews.hide', $r) }}">@csrf<button class="btn sm danger">Hide</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">No reviews here.</td></tr>
    @endforelse
  </table>
</div>
{{ $reviews->links('admin.pager') }}
@endsection
