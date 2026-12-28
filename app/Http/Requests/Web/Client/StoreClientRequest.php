<?php

namespace App\Http\Requests\Web\Client;

use App\Rules\CcpKey;
use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'branch_id'  => ['required', 'integer', 'exists:branches,id'],
            'wilaya_id'  => ['required', 'integer', 'exists:wilayas,id'],
            'firstname'  => ['required', 'string', 'max:255'],
            'lastname'   => ['required', 'string', 'max:255'],
            'phone'      => ['required', 'string', 'max:20'],
            'birthdate'  => ['nullable', 'date'],
            'address'    => ['nullable', 'string', 'max:500'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'employer'   => ['nullable', 'string', 'max:255'],
            'nin'        => ['nullable', 'string', 'max:50', 'unique:clients,nin'],
            'ccp_number' => ['nullable', 'string', 'max:50', 'unique:clients,ccp_number'],
            'ccp_key'    => ['nullable', 'string', 'max:10', new CcpKey],
            'eccp'       => ['nullable', 'string', 'max:255'],
            'image'      => ['nullable', 'image', 'max:2048'],
            'documents'   => ['nullable', 'array'],
            'documents.*' => ['file', 'max:10240'],
            'metadata'   => ['nullable', 'json'],
        ];
    }
}
