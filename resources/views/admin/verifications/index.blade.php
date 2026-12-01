@extends('admin.layout')
@section('title', 'Account document verification')
@section('content')
<h1>Account document verification</h1>
<div class="filters">
  @foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'all' => 'All'] as $key => $label)
    <a class="btn sm {{ $status === $key ? 'primary' : '' }}" href="{{ route('admin.verifications.index', ['status' => $key]) }}">
      {{ $label }} ({{ $key === 'all' ? array_sum($counts->all()) : ($counts[$key] ?? 0) }})
    </a>
  @endforeach
</div>
<div class="card">
  <table>
    <tr><th>Name</th><th>Email</th><th>Account type</th><th>Document status</th><th>Submitted</th><th></th></tr>
    @forelse ($verifications as $verification)
      <tr>
        <td><b>{{ $verification->user->name }}</b></td>
        <td>{{ $verification->user->email }}</td>
        <td>{{ $verification->user->role === 'student' ? 'Parent / student' : 'Tutor' }}</td>
        <td><span class="badge {{ $verification->status }}">{{ $verification->status }}</span></td>
        <td>{{ $verification->created_at->format('d M Y') }}</td>
        <td><a class="btn sm" href="{{ route('admin.verifications.show', $verification) }}">Review documents</a></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">No account verifications found.</td></tr>
    @endforelse
  </table>
</div>
{{ $verifications->links('admin.pager') }}
@endsection
