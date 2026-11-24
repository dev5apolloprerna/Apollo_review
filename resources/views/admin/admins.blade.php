@extends('layouts.admin')
@section('title', 'Admin Users & Roles')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <h1 class="h1 mb-3">Administrators</h1>
        @foreach ($admins as $a)
            <form method="POST" action="{{ route('admin.admins.update', $a) }}" class="card mb-3 flex flex-wrap items-center gap-3 p-4">@csrf @method('PUT')
                <div class="flex-1"><div class="font-semibold">{{ $a->name }}</div><div class="text-xs text-slate-500">{{ $a->email }} · 2FA {{ $a->two_factor_confirmed_at ? 'on' : 'not enrolled' }} · last login {{ $a->last_login_at?->diffForHumans() ?? 'never' }}</div></div>
                <select name="role_id" class="input w-auto">@foreach ($roles as $r)<option value="{{ $r->id }}" @selected($a->role_id === $r->id)>{{ $r->label }}</option>@endforeach</select>
                <label class="text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($a->is_active)> Active</label>
                <label class="text-sm"><input type="checkbox" name="reset_2fa" value="1"> Reset 2FA</label>
                <button class="btn-secondary btn-sm">Save</button>
            </form>
        @endforeach
        <form method="POST" action="{{ route('admin.admins.store') }}" class="card space-y-2">@csrf<h2 class="h2">Add administrator</h2>
            <div class="grid gap-2 md:grid-cols-2"><input name="name" required placeholder="Name" class="input"><input name="email" type="email" required placeholder="Email" class="input">
                <input name="password" type="password" required placeholder="Temporary password (12+ chars, mixed)" class="input"><select name="role_id" class="input">@foreach ($roles as $r)<option value="{{ $r->id }}">{{ $r->label }}</option>@endforeach</select></div>
            <button class="btn-primary btn-sm">Create</button></form>
    </div>
    <div>
        <h2 class="h2 mb-3">Roles & permissions</h2>
        @foreach ($roles as $role)
            <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="card mb-3 p-4">@csrf @method('PUT')
                <div class="font-semibold">{{ $role->label }}</div>
                @if ($role->is_super)<p class="text-xs text-slate-500">All permissions.</p>@else
                    <div class="mt-2 grid grid-cols-1 gap-1 text-xs">@foreach ($permissions as $p)<label><input type="checkbox" name="permissions[]" value="{{ $p->id }}" @checked($role->permissions->contains($p))> {{ $p->name }}</label>@endforeach</div>
                    <button class="btn-secondary btn-sm mt-2">Save</button>@endif
            </form>
        @endforeach
        <form method="POST" action="{{ route('admin.roles.store') }}" class="card space-y-2 p-4">@csrf<input name="name" placeholder="role_key" required class="input"><input name="label" placeholder="Label" required class="input"><button class="btn-secondary btn-sm">Add role</button></form>
    </div>
</div>
@endsection
