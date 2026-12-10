@extends('layouts.app')
@section('title', 'Profile')

@section('content')
<h1 class="h4 mb-3">My profile</h1>
<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="{{ route('profile.update') }}" class="card shadow-sm">
            @csrf @method('PUT')
            <div class="card-body">
                <h2 class="h6">Account details</h2>
                <div class="mb-3"><label class="form-label" for="name">Name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"></div>
                <div class="mb-3"><label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" required></div>
                <div class="mb-3"><label class="form-label" for="phone">Phone</label>
                    <input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30"></div>
                <p class="small text-muted">Account type: {{ $user->roleLabel() }}</p>
                <button class="btn btn-brand">Save</button>
            </div>
        </form>
    </div>
    <div class="col-lg-6">
        <form method="post" action="{{ route('profile.password') }}" class="card shadow-sm">
            @csrf @method('PUT')
            <div class="card-body">
                <h2 class="h6">Change password</h2>
                <div class="mb-3"><label class="form-label" for="current_password">Current password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password"></div>
                <div class="mb-3"><label class="form-label" for="password">New password</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
                <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm new password</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
                <button class="btn btn-outline-brand">Change password</button>
            </div>
        </form>
    </div>
</div>
@endsection
