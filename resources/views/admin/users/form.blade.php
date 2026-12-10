@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'Add user')

@section('content')
@include('admin._nav')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card shadow-sm">
            @csrf @if($user->exists) @method('PUT') @endif
            <div class="card-body">
                <h1 class="h5 mb-3">{{ $user->exists ? 'Edit '.$user->name : 'Add user' }}</h1>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="email">Email</label><input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"></div>
                    <div class="col-md-6"><label class="form-label" for="role">Role</label>
                        <select class="form-select" id="role" name="role">
                            @foreach(\App\Models\User::ROLES as $value => $label)<option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label" for="password">Password @if($user->exists)<span class="small text-muted">(leave blank to keep)</span>@endif</label>
                        <input type="password" class="form-control" id="password" name="password" @unless($user->exists) required @endunless autocomplete="new-password"></div>
                    <div class="col-md-6"><label class="form-label" for="password_confirmation">Confirm password</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password"></div>
                    <div class="col-12"><div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                        <label class="form-check-label" for="is_active">Active (can log in)</label></div></div>
                </div>
                <button class="btn btn-brand mt-3">Save</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-link mt-3">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
