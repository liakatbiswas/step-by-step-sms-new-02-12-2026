@php
    $editing = isset($role) && $role->exists;
    $isProtected = $isProtected ?? false;
    $selectedPermissions = old('permissions', $editing ? $role->permissions->pluck('name')->all() : []);
    $selectedPermissions = is_array($selectedPermissions) ? $selectedPermissions : [];
@endphp

<div>
    <label for="name" class="mb-1 block text-sm font-medium text-slate-800 dark:text-slate-200">
        {{ __('Role Name') }} <span class="text-rose-500">*</span>
    </label>
    <input id="name" type="text" name="name" value="{{ old('name', $editing ? $role->name : '') }}"
        placeholder="e.g. exam-controller"
        @disabled($isProtected) @required(! $isProtected)
        class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm disabled:cursor-not-allowed disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:disabled:bg-slate-800/40">
    @if ($isProtected)
        <p class="mt-1 text-xs text-slate-500">{{ __('System role name cannot be changed.') }}</p>
    @endif
    @error('name')
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>

<div class="mt-6 space-y-4">
    <h2 class="text-sm font-semibold text-slate-800 dark:text-white">{{ __('Permissions') }}</h2>

    @foreach ($permissionGroups as $groupKey => $group)
        <fieldset class="rounded-xl border border-slate-200 p-4 dark:border-slate-800" x-data>
            <div class="mb-3 flex items-center justify-between">
                <legend class="text-sm font-medium text-slate-800 dark:text-white">{{ __($group['label']) }}</legend>
                <label class="flex cursor-pointer items-center gap-1.5 text-xs text-indigo-600 dark:text-indigo-400">
                    <input type="checkbox" class="size-3.5 accent-indigo-600"
                        @change="$el.closest('fieldset').querySelectorAll('input[name=\'permissions[]\']').forEach(cb => cb.checked = $el.checked)">
                    {{ __('Select all') }}
                </label>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                @foreach ($group['items'] as $permissionKey => $permissionLabel)
                    <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50">
                        <input type="checkbox" name="permissions[]" value="{{ $permissionKey }}"
                            class="mt-0.5 size-4 accent-indigo-600"
                            @checked(in_array($permissionKey, $selectedPermissions, true))>
                        <span>
                            <span class="block font-medium text-slate-800 dark:text-slate-200">{{ __($permissionLabel) }}</span>
                            <span class="block font-mono text-[11px] text-slate-400">{{ $permissionKey }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach

    @error('permissions.*')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
