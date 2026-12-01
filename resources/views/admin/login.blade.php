<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin log in · TutorMatch BD</title>
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="center">
  <form class="card login" method="POST" action="{{ route('admin.login.submit') }}">
    @csrf
    <h1>Admin log in</h1>
    <p class="muted">TutorMatch BD administration</p>
    @if ($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
    <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn primary" type="submit">Log in</button>
  </form>
</body>
</html>
