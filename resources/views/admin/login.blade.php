<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · India Chalk admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@400;500&family=Saira+Semi+Condensed:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body>
<div class="login">
    <form class="card" method="post" action="{{ route('admin.login.attempt') }}">
        @csrf
        <img src="{{ asset('images/brand/logo-black-400.png') }}" alt="India Chalk">
        <h1>Sign in</h1>
        @if($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif
        <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
        <div class="f"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
        <div class="f"><label class="toggle"><input type="checkbox" name="remember" value="1"> Keep me signed in</label></div>
        <button class="btn" type="submit" style="width:100%;justify-content:center">Sign in</button>
    </form>
</div>
</body>
</html>
