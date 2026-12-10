@extends('layouts.app')
@section('title', 'Sign up')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Create an account</h1>
                <form method="post" action="{{ route('register') }}">
                    @csrf
                    <div class="mb-3">
                        <span class="form-label d-block">I am a…</span>
                        <div class="btn-group w-100" role="group" aria-label="Account type">
                            <input type="radio" class="btn-check" name="role" id="role_customer" value="customer" @checked(old('role', 'customer') === 'customer')>
                            <label class="btn btn-outline-brand" for="role_customer"><i class="bi bi-cart"></i> Customer</label>
                            <input type="radio" class="btn-check" name="role" id="role_owner" value="store_owner" @checked(old('role') === 'store_owner')>
                            <label class="btn btn-outline-brand" for="role_owner"><i class="bi bi-shop"></i> Store owner</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="name">Full name</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="phone">Phone <span class="text-muted small">(optional)</span></label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="03xx-xxxxxxx">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="password">Password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required minlength="8" autocomplete="new-password">
                            <div class="form-text">At least 8 characters, with letters and numbers.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="password_confirmation">Confirm password</label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                        </div>
                    </div>
                    <button class="btn btn-brand w-100">Sign up</button>
                </form>
                <p class="small text-center mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
            </div>
        </div>
    </div>
</div>
@endsection
