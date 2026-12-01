<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Admin') · TutorMatch BD</title>
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<header class="top">
  <div class="top-in">
    <a class="brand" href="{{ route('admin.dashboard') }}">TutorMatch BD <small>Admin</small></a>
    <nav>
      <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Dashboard</a>
      <a href="{{ route('admin.verifications.index') }}" @class(['on' => request()->routeIs('admin.verifications.*')])>Account documents</a>
      <a href="{{ route('admin.tutors.index') }}" @class(['on' => request()->routeIs('admin.tutors.*')])>Verification</a>
      <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>Users</a>
      <a href="{{ route('admin.posts.index') }}" @class(['on' => request()->routeIs('admin.posts.*')])>Posts</a>
      <a href="{{ route('admin.reviews.index') }}" @class(['on' => request()->routeIs('admin.reviews.*')])>Reviews</a>
      <a href="{{ route('admin.catalog.index', 'subjects') }}" @class(['on' => request()->is('admin/catalog/subjects')])>Subjects</a>
      <a href="{{ route('admin.catalog.index', 'areas') }}" @class(['on' => request()->is('admin/catalog/areas')])>Areas</a>
    </nav>
    <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn sm">Log out</button></form>
  </div>
</header>

<main class="page">
  @if (session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
  @if (session('error'))<div class="flash bad">{{ session('error') }}</div>@endif
  @if ($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
  @yield('content')
</main>
</body>
</html>
