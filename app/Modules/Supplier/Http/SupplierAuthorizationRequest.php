<?php

namespace App\Modules\Supplier\Http;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SupplierAuthorizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageAuthorization', $this->route('supplier'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'authorization_status' => ['required', Rule::in(['authorized', 'revoked'])],
            'authorization_reference' => ['exclude_unless:authorization_status,authorized', 'required', 'string', 'max:255'],
            'authorization_expires_at' => ['exclude_unless:authorization_status,authorized', 'nullable', 'date_format:Y-m-d', 'after:today'],
        ];
    }
}
