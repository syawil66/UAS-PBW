@extends('layouts.app')

@section('content')
<style>
    .auth-container { max-width: 500px; margin: 50px auto; padding: 30px; background: #f4f1ed; border-radius: 15px; color: #2b2b2b; }
    .auth-container h1 { font-family: serif; text-align: center; color: #1a1a1a; margin-bottom: 25px; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #2b2b2b; }
    .form-group input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; box-sizing: border-box; background: #fff; color: #1a1a1a; }
    .btn-submit { width: 100%; padding: 15px; background: #5a5a5a; color: white; border: none; border-radius: 10px; cursor: pointer; font-size: 16px; }
    .auth-container .auth-errors { color: #b00020; margin-bottom: 15px; }
    .auth-container .auth-errors p { color: #b00020; }
</style>

<div class="container auth-container">
    <h1>Register</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="form-group">
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
        </div>

        @if ($errors->any())
            <div class="auth-errors">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <button type="submit" class="btn-submit">Register</button>
    </form>
</div>
@endsection
