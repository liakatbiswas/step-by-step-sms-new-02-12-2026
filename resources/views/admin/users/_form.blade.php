@php
    $editing = isset($user) && $user->exists;
    $selectedRoles = old('roles', $editing ? $user->getRoleNames()->all() : []);
    $selectedRoles = is_array($selectedRoles) ? $selectedRoles : [];
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
            {{ __('Full Name') }} <span class="text-rose-500">*</span>
        </label>
        <input id="name" type="text" name="name" value="{{ old('name', $editing ? $user->name : '') }}" required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
            {{ __('Email Address') }} <span class="text-rose-500">*</span>
        </label>
        <input id="email" type="email" name="email" value="{{ old('email', $editing ? $user->email : '') }}"
            required
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
        @error('email')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<fieldset class="mt-5 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
    <legend class="px-1 text-sm font-medium text-slate-800 dark:text-white">{{ __('Roles') }}</legend>
    <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">
        {{ __('Select one or more administrative roles for this account.') }}
    </p>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($roles as $roleName)
            <label
                class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/60">
                <input type="checkbox" name="roles[]" value="{{ $roleName }}" class="size-4 accent-indigo-600"
                    @checked(in_array($roleName, $selectedRoles, true))>
                <span class="text-slate-700 dark:text-slate-200">{{ ucwords(str_replace('-', ' ', $roleName)) }}</span>
            </label>
        @endforeach
    </div>

    @error('roles')
        <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('roles.*')
        <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
    @enderror
</fieldset>

@unless ($editing)
    <div class="mt-4 rounded-lg bg-indigo-50 px-4 py-3 text-xs text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
        {{ __('A temporary password valid for 24 hours will be generated and shown once after creating this account.') }}
    </div>
@endunless
