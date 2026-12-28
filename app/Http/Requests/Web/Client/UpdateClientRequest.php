<?php

namespace App\Http\Requests\Web\Client;

use App\Rules\CcpKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('client')?->id;

        return [
            'branch_id'  => ['sometimes', 'required', 'integer', 'exists:branches,id'],
            'wilaya_id'  => ['sometimes', 'required', 'integer', 'exists:wilayas,id'],
            'firstname'  => ['sometimes', 'required', 'string', 'max:255'],
            'lastname'   => ['sometimes', 'required', 'string', 'max:255'],
            'phone'      => ['sometimes', 'required', 'string', 'max:20'],
            'birthdate'  => ['sometimes', 'nullable', 'date'],
            'address'    => ['sometimes', 'nullable', 'string', 'max:500'],
            'occupation' => ['sometimes', 'nullable', 'string', 'max:255'],
            'employer'   => ['sometimes', 'nullable', 'string', 'max:255'],
            'nin'        => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('clients', 'nin')->ignore($id)],
            'ccp_number' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('clients', 'ccp_number')->ignore($id)],
            'ccp_key'    => ['sometimes', 'nullable', 'string', 'max:10', new CcpKey],
            'eccp'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_banned'  => ['sometimes', 'boolean'],
            'image'      => ['nullable', 'image', 'max:2048'],
            'metadata'   => ['nullable', 'json'],
        ];
    }
}
