<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioRequest extends BaseRequest
{
    public function rules(): array
    {
        $id = $this->route('usuario')?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'rol' => ['required', Rule::in(array_column(RolUsuario::cases(), 'value'))],
            'unidad_id' => ['nullable', 'required_if:rol,lector_unidad', Rule::exists('unidades_negocio', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'email' => 'email', 'password' => 'contraseña', 'unidad_id' => 'unidad'];
    }

    public function messages(): array
    {
        return ['unidad_id.required_if' => 'Un lector de unidad necesita una unidad asignada.'];
    }
}
