<?php

namespace App\Http\Requests;

class TransferenciaSocioRequest extends BaseRequest
{
    protected array $numericos = ['monto'];

    public function rules(): array
    {
        return ['monto' => ['required', 'numeric', 'gt:0']];
    }
}
