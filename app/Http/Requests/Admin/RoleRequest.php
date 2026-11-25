<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()?->hasRole('super-admin')) {
            return false;
        }

        /** @var Role|null $role */
        $role = $this->route('role');
        if ($role && $role->name === 'super-admin') {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge([
                'name' => Str::slug(trim($this->input('name'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Role|null $role */
        $role = $this->route('role');
        $isProtected = $role && in_array($role->name, config('permissions.protected_roles'), true);

        $rules = [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(array_keys(config('permissions.permissions'))),
            ],
        ];

        if (! $isProtected) {
            $rules['name'] = [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role?->id),
            ];
        }

        return $rules;
    }
}
