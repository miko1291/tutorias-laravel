@extends('layouts.app')

@section('title', 'Cambiar contraseña')

@section('content')
<div class="student-area-page account-password-page">
    @include('expediente._student-header', [
        'activePage' => 'perfil',
        'pageIcon' => 'key',
        'pageTitle' => 'Cambiar contraseña',
        'pageDescription' => 'Actualiza la contraseña de acceso a tu cuenta.',
    ])

    <section class="card ui-form-card account-password-card" aria-labelledby="password-form-title">
        <div class="card-body">
            <h2 class="ui-form-card__title" id="password-form-title"><i class="bi bi-shield-lock" aria-hidden="true"></i> Seguridad de la cuenta</h2>
            <p class="text-muted">Confirma tu contraseña actual y elige una nueva de al menos 8 caracteres.</p>

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 pl-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('account.password.update') }}" autocomplete="off">
                @csrf
                <div class="form-group">
                    <label for="current-password">Contraseña actual</label>
                    <input class="form-control @error('current_password') is-invalid @enderror" id="current-password" type="password" name="current_password" autocomplete="current-password" required>
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="new-password">Nueva contraseña</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group col-md-6">
                        <label for="password-confirmation">Confirma la nueva contraseña</label>
                        <input class="form-control" id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required>
                    </div>
                </div>
                <div class="account-password-actions">
                    <a class="btn btn-outline-secondary" href="{{ url('/expediente/perfil') }}">Cancelar</a>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Guardar contraseña</button>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
.account-password-page{max-width:1100px;margin:0 auto 40px}.account-password-card{margin-top:20px}.account-password-card .card-body{padding:28px}.account-password-card .form-group label{font-weight:700;color:#355672}.account-password-card .form-control{min-height:48px;border-color:var(--tecm-blue-line);border-radius:8px}.account-password-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:18px;border-top:1px solid var(--tecm-blue-line)}@media(max-width:600px){.account-password-card .card-body{padding:20px}.account-password-actions{flex-direction:column-reverse}.account-password-actions .btn{width:100%}}
</style>
@endpush
