@extends('admin.layout')
@section('title', ucfirst($type))
@section('content')
<h1>{{ $type === 'subjects' ? 'Subjects' : 'Dhaka areas' }}</h1>

<form class="filters" method="POST" action="{{ route('admin.catalog.store', $type) }}">
  @csrf
  <input type="text" name="name" placeholder="{{ $type === 'subjects' ? 'New subject, e.g. Economics' : 'New area, e.g. Tejgaon' }}" maxlength="80" required>
  <button class="btn primary sm" type="submit">Add</button>
</form>

<div class="card">
  <table>
    <tr><th>Name</th><th>Tutors using it</th><th>Posts using it</th><th></th></tr>
    @foreach ($items as $item)
      <tr>
        <td><b>{{ $item->name }}</b></td>
        <td>{{ $item->tutor_profiles_count }}</td>
        <td>{{ $item->requirements_count }}</td>
        <td>
          @if ($item->tutor_profiles_count + $item->requirements_count === 0)
            <form method="POST" action="{{ route('admin.catalog.destroy', [$type, $item->id]) }}" onsubmit="return confirm('Delete {{ $item->name }}?')">
              @csrf @method('DELETE')
              <button class="btn sm danger">Delete</button>
            </form>
          @else
            <span class="muted">In use</span>
          @endif
        </td>
      </tr>
    @endforeach
  </table>
</div>
@endsection
