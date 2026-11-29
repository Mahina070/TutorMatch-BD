@extends('admin.layout')
@section('title', 'Tuition posts')
@section('content')
<h1>Tuition posts</h1>
<div class="tabs">
  @foreach (['active' => 'Active', 'closed' => 'Closed', 'removed' => 'Removed', 'all' => 'All'] as $key => $label)
    <a href="{{ route('admin.posts.index', ['status' => $key]) }}" @class(['on' => $status === $key])>{{ $label }}</a>
  @endforeach
</div>

<div class="card">
  <table>
    <tr><th>Post</th><th>Area</th><th>Budget</th><th>Posted by</th><th>Status</th><th></th></tr>
    @forelse ($posts as $post)
      <tr>
        <td><b>{{ $post->gradeLevel->name }} {{ $post->subject->name }}</b></td>
        <td>{{ $post->area->name }}</td>
        <td>Tk {{ number_format($post->budget_min) }} – {{ number_format($post->budget_max) }}</td>
        <td>{{ $post->user->name }}</td>
        <td><span class="badge {{ $post->status }}">{{ $post->status }}</span></td>
        <td class="row">
          @if ($post->status === 'active')
            <form method="POST" action="{{ route('admin.posts.close', $post) }}">@csrf<button class="btn sm">Close</button></form>
          @endif
          @if ($post->status !== 'removed')
            <form method="POST" action="{{ route('admin.posts.remove', $post) }}" onsubmit="return confirm('Remove this post?')">@csrf<button class="btn sm danger">Remove</button></form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">No posts.</td></tr>
    @endforelse
  </table>
</div>
{{ $posts->links('admin.pager') }}
@endsection
