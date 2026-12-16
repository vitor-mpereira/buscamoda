<?php

namespace App\Modules\Supplier\Http;

use App\Modules\Supplier\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $supplier = $this->route('supplier');

        return $supplier instanceof Supplier
            ? Gate::allows('update', $supplier)
            : Gate::allows('create', Supplier::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $supplier = $this->route('supplier');
        $updating = $supplier instanceof Supplier;
        $slug = Rule::unique('suppliers', 'slug');
        if ($updating) {
            $slug->ignore($supplier);
        }

        $required = $updating ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$required, 'string', 'max:255'],
            'slug' => [...$required, 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug],
            'description' => ['nullable', 'string', 'max:4000'],
            'city' => [...$required, 'string', 'max:255'],
            'state' => [...$required, Rule::in(['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'])],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'contact_type' => ['required_with:official_contact', 'nullable', Rule::in(['email', 'whatsapp'])],
            'official_contact' => ['required_with:contact_type', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(['draft', 'active', 'suspended'])],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['contact_type', 'official_contact'])) {
                return;
            }

            $type = $this->input('contact_type');
            $value = $this->input('official_contact');

            if ($this->has('contact_type') !== $this->has('official_contact')) {
                $validator->errors()->add('official_contact', 'Informe o tipo e o valor juntos. Para remover o contato, deixe ambos em branco.');
            } elseif ($type === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $validator->errors()->add('official_contact', 'Informe um e-mail válido.');
            } elseif ($type === 'whatsapp' && preg_match('/^\+[1-9][0-9]{7,14}$/D', (string) $value) !== 1) {
                $validator->errors()->add('official_contact', 'Use o formato internacional com +, código de país e número, sem espaços.');
            }
        }];
    }
}
