<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public const ADMINISTRATIVE_ROLES = ['admin', 'teacher', 'clerk', 'staff'];

    public function authorize(): bool
    {
        $actor = $this->user();
        if (! $actor || ! $actor->hasRole('super-admin')) {
            return false;
        }

        /** @var User|null $target */
        $target = $this->route('user');
        if ($target && ($target->is($actor) || $target->hasRole('super-admin'))) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($target?->id),
            ],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in(self::ADMINISTRATIVE_ROLES)],
        ];
    }
}
