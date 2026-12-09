<form method="POST" action="{{ $action }}" class="grid grid-cols-2 gap-3 md:grid-cols-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div><label class="label">Nombre</label><input name="name" class="input" required value="{{ old('name', $usuario?->name) }}"></div>
    <div><label class="label">Email</label><input name="email" type="email" class="input" required value="{{ old('email', $usuario?->email) }}"></div>
    <div><label class="label">Rol</label>
        <select name="rol" class="input">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('rol', $usuario?->rol?->value ?? 'admin') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
    <div><label class="label">Unidad (solo lector)</label>
        <select name="unidad_id" class="input"><option value="">—</option>@foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(old('unidad_id', $usuario?->unidad_id) == $u->id)>{{ $u->nombre }}</option>@endforeach</select></div>
    <div><label class="label">Contraseña {{ $usuario ? '(dejar vacía para no cambiar)' : '' }}</label><input name="password" type="password" class="input" autocomplete="new-password"></div>
    <div><label class="label">Repetir contraseña</label><input name="password_confirmation" type="password" class="input" autocomplete="new-password"></div>
    <div class="col-span-2 md:col-span-3"><button class="btn btn-primary">{{ $usuario ? 'Guardar' : 'Crear usuario' }}</button></div>
</form>
