@extends('layouts.app')
@section('title', 'Users')

@section('content')
@include('admin._nav')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <form class="d-flex gap-2" method="get">
        <input type="search" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Name or email" aria-label="Search users">
        <select name="role" class="form-select form-select-sm" aria-label="Role">
            <option value="">All roles</option>
            @foreach(\App\Models\User::ROLES as $value => $label)<option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
    <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-person-plus"></i> Add user</a>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td class="small">{{ $user->email }}</td>
                    <td><span class="badge text-bg-light border">{{ $user->roleLabel() }}</span>
                        @if($user->stores_count)<span class="small text-muted">{{ $user->stores_count }} store(s)</span>@endif</td>
                    <td>@if($user->is_active)<span class="badge bg-success-subtle text-success-emphasis">Active</span>@else<span class="badge text-bg-secondary">Inactive</span>@endif</td>
                    <td class="small text-muted">{{ $user->created_at->format('d M Y') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @unless($user->is(auth()->user()))
                            <form method="post" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Delete {{ addslashes($user->name) }}? Their lists and reports are deleted too.')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
