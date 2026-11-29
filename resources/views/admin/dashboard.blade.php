@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<h1>Dashboard</h1>
<div class="stats">
  @foreach ($stats as $label => $value)
    <div class="stat"><b>{{ $value }}</b><span>{{ $label }}</span></div>
  @endforeach
</div>

<h2>Recent activity</h2>
<div class="card">
  <table>
    <tr><th>When</th><th>Who</th><th>Action</th><th>Details</th></tr>
    @forelse ($activity as $log)
      <tr>
        <td>{{ $log->created_at->format('d M, H:i') }}</td>
        <td>{{ $log->user?->name ?? 'System' }}</td>
        <td>{{ $log->action }}</td>
        <td>{{ $log->details }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="muted">No activity yet.</td></tr>
    @endforelse
  </table>
</div>
@endsection
