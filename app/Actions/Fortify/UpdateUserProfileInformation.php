<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        if (isset($input['phone']) && is_string($input['phone'])) {
            $input['phone'] = User::normalizePhone($input['phone']);
        }

        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        $emailChanged = ($input['email'] ?? null) !== $user->email;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => $emailChanged
                ? ['required', 'string', 'current_password:web']
                : ['nullable', 'string'],
            'phone' => [
                $user->requiresAdministrativeProfile() ? 'required' : 'nullable',
                'string',
                'regex:/^01[3-9][0-9]{8}$/',
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_avatar' => ['nullable', 'boolean'],
        ])->validateWithBag('updateProfileInformation');

        $oldAvatar = $user->avatar;
        $newAvatar = null;

        if (isset($input['avatar'])) {
            $newAvatar = $input['avatar']->store('avatars', 'public');
            if (! $newAvatar) {
                throw ValidationException::withMessages(['avatar' => __('The photo could not be uploaded.')])
                    ->errorBag('updateProfileInformation');
            }
        }

        try {
            DB::transaction(function () use ($user, $input, $emailChanged, $newAvatar, &$oldAvatar): void {
                $current = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $oldAvatar = $current->avatar;

                $data = [
                    'name' => $input['name'],
                    'email' => $input['email'],
                    'phone' => $input['phone'] ?? null,
                    'address' => $input['address'] ?? null,
                    'bio' => $input['bio'] ?? null,
                ];

                if ($newAvatar !== null) {
                    $data['avatar'] = $newAvatar;
                } elseif (filter_var($input['remove_avatar'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    $data['avatar'] = null;
                }

                $current->fill($data);
                if ($emailChanged) {
                    $current->auth_version = $current->auth_version + 1;
                }
                $current->save();

                if ($emailChanged && request()->hasSession()) {
                    request()->session()->put('auth.version', (int) $current->auth_version);
                }
            });
        } catch (\Throwable $exception) {
            if ($newAvatar) {
                Storage::disk('public')->delete($newAvatar);
            }

            throw $exception;
        }

        $user->refresh();

        if ($oldAvatar && $oldAvatar !== $user->avatar) {
            Storage::disk('public')->delete($oldAvatar);
        }
    }
}
