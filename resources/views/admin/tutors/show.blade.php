@extends('admin.layout')
@section('title', $profile->user->name)
@section('content')
<p><a href="{{ route('admin.tutors.index') }}">← Back to verification</a></p>
<h1>{{ $profile->user->name }} <span class="badge {{ $profile->verification_status }}">{{ $profile->verification_status }}</span></h1>

<div class="card">
  <dl class="kv">
    <div><dt>Email</dt><dd>{{ $profile->user->email }}</dd></div>
    <div><dt>Phone</dt><dd>{{ $profile->user->phone }}</dd></div>
    <div><dt>Education</dt><dd>{{ $profile->education ?: 'Not provided' }}</dd></div>
    <div><dt>Experience</dt><dd>{{ $profile->experience_years }} years</dd></div>
    <div><dt>Monthly fee</dt><dd>Tk {{ number_format($profile->monthly_fee) }}</dd></div>
    <div><dt>Teaching modes</dt><dd>{{ implode(', ', $profile->teaching_modes ?? []) ?: '—' }}</dd></div>
    <div><dt>Available times</dt><dd>{{ implode(', ', $profile->available_times ?? []) ?: '—' }}</dd></div>
    <div><dt>Subjects</dt><dd>{{ $profile->subjects->pluck('name')->implode(', ') ?: '—' }}</dd></div>
    <div><dt>Classes</dt><dd>{{ $profile->gradeLevels->sortBy('sort_order')->pluck('name')->implode(', ') ?: '—' }}</dd></div>
    <div><dt>Areas</dt><dd>{{ $profile->areas->pluck('name')->implode(', ') ?: '—' }}</dd></div>
    <div><dt>Submitted</dt><dd>{{ $profile->submitted_at?->format('d M Y, H:i') ?? 'Not submitted' }}</dd></div>
    @if ($profile->verified_by)
      <div><dt>Last decision by</dt><dd>{{ $profile->verifier?->name }}</dd></div>
    @endif
  </dl>
  <h3>About</h3>
  <p>{{ $profile->bio ?: 'No bio provided.' }}</p>
  @if ($profile->verification_note)
    <div class="flash bad"><b>Rejection reason:</b> {{ $profile->verification_note }}</div>
  @endif
</div>

@if ($profile->verification_status === 'submitted')
  <div class="row">
    <form method="POST" action="{{ route('admin.tutors.approve', $profile) }}">
      @csrf
      <button class="btn primary" type="submit">Approve profile</button>
    </form>
    <form method="POST" action="{{ route('admin.tutors.reject', $profile) }}" class="grow">
      @csrf
      <label>Reason for rejection (the tutor will see this)
        <textarea name="reason" rows="2" required maxlength="500">{{ old('reason') }}</textarea>
      </label>
      <button class="btn danger" type="submit">Reject profile</button>
    </form>
  </div>
@else
  <p class="muted">This profile is not waiting for a decision.</p>
@endif
@endsection
