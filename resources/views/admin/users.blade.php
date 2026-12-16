@extends('layouts.app')
@section('title', 'Usuarios')
@section('breadcrumbs')
    <li class="breadcrumb-item active">Usuarios y roles</li>
@endsection
@section('content')
<div class="ui-resource-page">
    <x-ui.page-header eyebrow="Administración" title="Usuarios y roles" description="Administra las cuentas y los permisos de acceso.">
        <a class="btn btn-primary" href="{{ url('/admin/users') }}"><i class="fas fa-user-plus"></i> Nueva cuenta</a>
    </x-ui.page-header>
    <form method="POST" action="{{ url($editUser ? '/admin/users/'.$editUser->id.'/save' : '/admin/users/save') }}" class="card ui-form-card mb-4" id="account-form">@csrf
        <div class="card-body">
            <div class="ui-form-card__title"><i class="fas fa-{{ $editUser ? 'user-edit' : 'user-plus' }}"></i> {{ $editUser ? 'Actualizar usuario y contraseña' : 'Crear cuenta' }}</div>
            @if($editUser)<p class="text-muted">Edita el nombre de usuario o escribe una contraseña nueva. Déjala vacía para conservar la actual.</p>@endif
            <div class="form-row">
                <div class="form-group col-md-4"><label for="username">Usuario</label><input class="form-control" id="username" name="username" value="{{ old('username', $editUser->username ?? '') }}" required @if($editUser?->username === 'root') readonly @endif></div>
                <div class="form-group col-md-4"><label for="email">Correo</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $editUser->email ?? '') }}" required></div>
                <div class="form-group col-md-4"><label for="password">{{ $editUser ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label><input class="form-control" id="password" name="password" type="password" autocomplete="new-password" @unless($editUser) required @endunless minlength="8"></div>
                <div class="form-group col-md-3"><label for="status">Estado</label>@if($editUser?->username === 'root')<input type="hidden" name="status" value="10"><input class="form-control" id="status" value="Activo · cuenta protegida" disabled>@else<select class="form-control" id="status" name="status"><option value="10" @selected((int) old('status', $editUser->status ?? 10) === 10)>Activo</option><option value="9" @selected((int) old('status', $editUser->status ?? 10) === 9)>Inactivo</option><option value="0" @selected((int) old('status', $editUser->status ?? 10) === 0)>Desactivado</option></select>@endif</div>
                <div class="form-group col-md-3"><label for="role">Rol principal</label>@if($editUser?->username === 'root')<input type="hidden" name="role" value="admin"><input class="form-control" id="role" value="Administrador principal" disabled>@else<select class="form-control" id="role" name="role">@foreach(['admin', 'psicologo', 'tutor', 'alumno'] as $role)<option value="{{ $role }}" @selected(old('role', $editRole ?? 'admin') === $role)>{{ ucfirst($role) }}</option>@endforeach</select>@endif</div>
            </div>
            <button class="btn btn-primary"><i class="fas fa-save"></i> {{ $editUser ? 'Guardar cambios' : 'Crear cuenta' }}</button>
        </div>
    </form>
    <div class="card ui-table-card"><div class="table-responsive"><table class="table ui-table mb-0"><thead><tr><th>Cuenta</th><th>Correo</th><th>Estado</th><th>Roles</th><th class="text-right">Acciones</th></tr></thead><tbody>
    @forelse($users as $user)<tr><td><strong>{{ $user->username }}</strong>@if($user->username === 'root')<small class="d-block text-primary">Administrador principal · cuenta protegida</small>@endif<small class="d-block text-muted">ID {{ $user->id }}</small></td><td>{{ $user->email }}</td><td><x-ui.status-badge :status="$user->isActive() ? 'active' : 'inactive'" :label="$user->isActive() ? 'Activo' : 'Inactivo'" /></td><td>{{ $roles[(string) $user->id] ?? 'Sin rol' }}</td><td class="text-right"><x-ui.action-menu><a class="dropdown-item" href="{{ url('/admin/users?edit='.$user->id) }}"><i class="fas fa-edit"></i> {{ $user->username === 'root' ? 'Cambiar contraseña' : 'Editar' }}</a>@unless($user->username === 'root')<form method="POST" action="{{ url('/admin/users/'.$user->id.'/delete') }}" onsubmit="return confirm('¿Desactivar esta cuenta?');">@csrf<button class="dropdown-item text-danger"><i class="fas fa-user-slash"></i> Desactivar</button></form>@endunless</x-ui.action-menu></td></tr>@empty
        <tr><td colspan="5" class="ui-empty-state">No hay cuentas registradas.</td></tr>
    @endforelse
    </tbody></table></div><div class="card-body">{{ $users->links() }}</div></div>
</div>
@endsection
