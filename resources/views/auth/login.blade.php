@extends('layouts.app')
@section('title', 'Log in')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Log in</h1>
                <form method="post" action="{{ route('login') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <button class="btn btn-brand w-100">Log in</button>
                </form>
                <p class="small text-center mt-3 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
            </div>
        </div>
        @if(app()->environment('local'))
            <div class="alert alert-info small mt-3">
                <strong>Demo accounts</strong> (password: <code>password</code>):<br>
                admin@grocery.test · owner@grocery.test · customer@grocery.test
            </div>
        @endif
    </div>
</div>
@endsection
