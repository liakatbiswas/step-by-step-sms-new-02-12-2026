<x-app-layout title="My Profile">
    <div class="mx-auto max-w-3xl space-y-5">
        @if (session('status') === 'profile-information-updated')
            <div
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                {{ __('Profile information updated successfully.') }}
            </div>
        @endif

        @if (!$user->profileIsReady())
            <div
                class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                <h2 class="font-semibold">{{ __('Complete your profile and contact verification') }}</h2>
                <p class="mt-1 text-xs">
                    {{ __('Add your name and valid Bangladeshi mobile number, then ask an authorized administrator to verify your email and mobile number to access the dashboard.') }}
                </p>
                <div class="mt-3 flex flex-wrap gap-3 text-xs font-medium">
                    <span>{{ __('Email') }}:
                        {{ $user->email_verified_at ? __('Verified') : __('Pending verification') }}</span>
                    <span>&bull;</span>
                    <span>{{ __('Mobile') }}:
                        {{ $user->phone_verified_at ? __('Verified') : __('Pending verification') }}</span>
                </div>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Profile Information') }}</h1>
            <p class="mt-1 mb-5 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Update your personal details. Changing your email or mobile number requires re-verification.') }}
            </p>

            <form method="POST" action="{{ route('user-profile-information.update') }}" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-4">
                    @if ($user->avatar)
                        <img src="{{ Storage::disk('public')->url($user->avatar) }}" alt="{{ $user->name }}"
                            class="size-16 rounded-full object-cover ring-2 ring-slate-200 dark:ring-slate-700">
                    @else
                        <span
                            class="grid size-16 place-items-center rounded-full bg-linear-to-br from-indigo-500 to-purple-500 text-lg font-bold text-white">
                            {{ Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}
                        </span>
                    @endif

                    <div>
                        <label for="avatar"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Photo (Optional)') }}</label>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                            class="text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:font-medium file:text-slate-700 dark:file:bg-slate-800 dark:file:text-slate-200">
                        @error('avatar', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        @if ($user->avatar)
                            <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                <input type="checkbox" name="remove_avatar" value="1"
                                    class="size-3.5 accent-indigo-600">
                                {{ __('Remove current photo') }}
                            </label>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Full Name') }}
                            *</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('name', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ __('Mobile Number') }} {{ $user->requiresAdministrativeProfile() ? '*' : '' }}
                        </label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                            placeholder="01712345678" @required($user->requiresAdministrativeProfile())
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('phone', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Email Address') }}
                            *</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('email', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="current_password"
                            class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ __('Current Password (only to change email)') }}
                        </label>
                        <input id="current_password" type="password" name="current_password"
                            autocomplete="current-password"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        @error('current_password', 'updateProfileInformation')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="address"
                        class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Address (Optional)') }}</label>
                    <input id="address" type="text" name="address" value="{{ old('address', $user->address) }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                </div>

                <div>
                    <label for="bio"
                        class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">{{ __('Short Bio (Optional)') }}</label>
                    <textarea id="bio" name="bio" rows="3"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('bio', $user->bio) }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                        {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
