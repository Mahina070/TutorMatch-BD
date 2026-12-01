@extends('admin.layout')
@section('title', 'Users')
@section('content')
<h1>Users</h1>
<form class="filters" method="GET" action="{{ route('admin.users.index') }}">
  <input type="search" name="q" value="{{ $q }}" placeholder="Search name or email">
  <select name="role">
    @foreach (['all' => 'All roles', 'student' => 'Students / parents', 'tutor' => 'Tutors', 'admin' => 'Admins'] as $key => $label)
      <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
    @endforeach
  </select>
  <button class="btn sm" type="submit">Filter</button>
</form>

<div class="card">
  <table>
    <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr>
    @forelse ($users as $u)
      <tr>
        <td><b>{{ $u->name }}</b></td>
        <td>{{ $u->email }}</td>
        <td>{{ $u->role }}</td>
        <td><span class="badge {{ $u->status }}">{{ $u->status }}</span></td>
        <td>{{ $u->created_at->format('d M Y') }}</td>
        <td>
          @if ($u->role !== 'admin')
            @if ($u->status === 'active')
              <form method="POST" action="{{ route('admin.users.suspend', $u) }}" onsubmit="return confirm('Suspend this account?')">@csrf<button class="btn sm danger">Suspend</button></form>
            @else
              <form method="POST" action="{{ route('admin.users.reactivate', $u) }}">@csrf<button class="btn sm">Reactivate</button></form>
            @endif
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">No users found.</td></tr>
    @endforelse
  </table>
</div>
{{ $users->links('admin.pager') }}
@endsection
