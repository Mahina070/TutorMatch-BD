@extends('admin.layout')
@section('title', 'Review account documents')
@section('content')
<p><a href="{{ route('admin.verifications.index') }}">← Back to account verification</a></p>
<h1>{{ $verification->user->name }} <span class="badge {{ $verification->status }}">{{ $verification->status }}</span></h1>

<div class="card">
  <dl class="kv">
    <div><dt>Email</dt><dd>{{ $verification->user->email }}</dd></div>
    <div><dt>Phone</dt><dd>{{ $verification->user->phone }}</dd></div>
    <div><dt>Account type</dt><dd>{{ $verification->user->role === 'student' ? 'Parent / student' : 'Tutor' }}</dd></div>
    @if ($verification->user->role === 'tutor')
      <div><dt>Academic document</dt><dd>{{ str_replace('_', ' ', ucfirst($verification->academic_document_type)) }}</dd></div>
      <div><dt>Identity document</dt><dd>{{ str_replace('_', ' ', ucfirst($verification->identity_document_type)) }}</dd></div>
    @endif
    @if ($verification->verified_by)
      <div><dt>Reviewed by</dt><dd>{{ $verification->verifier?->name }}</dd></div>
      <div><dt>Reviewed at</dt><dd>{{ $verification->verified_at?->format('d M Y, H:i') }}</dd></div>
    @endif
  </dl>
  <h2>Submitted documents</h2>
  <ul>
    @if ($verification->user->role === 'tutor')
      <li><a href="{{ route('admin.verifications.document', [$verification, 'academic']) }}">Download {{ str_replace('_', ' ', $verification->academic_document_type) }}</a></li>
      <li><a href="{{ route('admin.verifications.document', [$verification, 'identity']) }}">Download {{ str_replace('_', ' ', $verification->identity_document_type) }}</a></li>
    @else
      <li><a href="{{ route('admin.verifications.document', [$verification, 'nid']) }}">Download National ID</a></li>
      <li><a href="{{ route('admin.verifications.document', [$verification, 'birth_certificate']) }}">Download Birth Certificate</a></li>
    @endif
  </ul>
</div>

@if ($verification->status === 'pending')
  <form method="POST" action="{{ route('admin.verifications.approve', $verification) }}">
    @csrf
    <button class="btn primary" type="submit">Approve account</button>
  </form>
@else
  <p class="muted">This account's documents have been approved.</p>
@endif
@endsection
