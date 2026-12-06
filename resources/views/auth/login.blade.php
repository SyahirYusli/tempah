@extends('layouts.app', ['title' => 'Sign in'])

@section('content')
<div class="login">
    <h1>Sign in</h1>
    <form class="form" method="POST" action="{{ url('/login') }}">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <div><button class="btn" type="submit">Sign in</button></div>
    </form>

    @if (app()->environment('local'))
        <div class="demo-accounts panel">
            <strong>Demo accounts</strong> (password <code>password</code>)
            <table>
                <tr><td>admin@computing.example.test</td><td>Admin, Computing</td></tr>
                <tr><td>staff@computing.example.test</td><td>Staff, Computing</td></tr>
                <tr><td>student@computing.example.test</td><td>Student, Computing</td></tr>
                <tr><td>admin@engineering.example.test</td><td>Admin, Engineering</td></tr>
                <tr><td>staff@engineering.example.test</td><td>Staff, Engineering</td></tr>
            </table>
        </div>
    @endif
</div>
@endsection
