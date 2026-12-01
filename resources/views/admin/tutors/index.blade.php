@extends('admin.layout')
@section('title', 'Tutor verification')
@section('content')
<h1>Tutor verification</h1>
<div class="tabs">
  @foreach (['submitted' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'draft' => 'Drafts', 'all' => 'All'] as $key => $label)
    <a href="{{ route('admin.tutors.index', ['status' => $key]) }}" @class(['on' => $status === $key])>
      {{ $label }}@if ($key !== 'all') ({{ $counts[$key] ?? 0 }})@endif
    </a>
  @endforeach
</div>

<div class="card">
  <table>
    <tr><th>Tutor</th><th>Email</th><th>Fee</th><th>Status</th><th>Updated</th><th></th></tr>
    @forelse ($profiles as $p)
      <tr>
        <td><b>{{ $p->user->name }}</b></td>
        <td>{{ $p->user->email }}</td>
        <td>Tk {{ number_format($p->monthly_fee) }}</td>
        <td><span class="badge {{ $p->verification_status }}">{{ $p->verification_status }}</span></td>
        <td>{{ $p->updated_at->format('d M Y') }}</td>
        <td><a class="btn sm" href="{{ route('admin.tutors.show', $p) }}">Review</a></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">Nothing here.</td></tr>
    @endforelse
  </table>
</div>
{{ $profiles->links('admin.pager') }}
@endsection
