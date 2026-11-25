<x-app-layout title="Users">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-800 dark:text-white">{{ __('Users') }}</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Manage school accounts, roles, status, and temporary passwords.') }}
            </p>
        </div>

        @can('users.create')
            <a href="{{ route('admin.users.create') }}"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                {{ __('+ Create User') }}
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div
            class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter bar --}}
    <form method="GET" action="{{ route('admin.users.index') }}"
        class="mb-4 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-4">
        <input type="search" name="search" value="{{ $filters['search'] }}"
            placeholder="{{ __('Search name or email...') }}"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">

        <select name="role"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            <option value="">{{ __('All roles') }}</option>
            @foreach ($roles as $roleName)
                <option value="{{ $roleName }}" @selected($filters['role'] === $roleName)>
                    {{ ucwords(str_replace('-', ' ', $roleName)) }}
                </option>
            @endforeach
        </select>

        <select name="status"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            <option value="">{{ __('All statuses') }}</option>
            <option value="active" @selected($filters['status'] === 'active')>{{ __('Active') }}</option>
            <option value="inactive" @selected($filters['status'] === 'inactive')>{{ __('Inactive') }}</option>
        </select>

        <div class="flex gap-2">
            <button type="submit"
                class="flex-1 cursor-pointer rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-indigo-600 dark:hover:bg-indigo-700">
                {{ __('Filter') }}
            </button>
            <a href="{{ route('admin.users.index') }}"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                {{ __('Reset') }}
            </a>
        </div>
    </form>

    {{-- Users table --}}
    <div
        class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead
                    class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('Name & Email') }}</th>
                        <th class="px-4 py-3">{{ __('Roles') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($users as $item)
                        @php($canManage = !$item->is(auth()->user()) && !$item->hasRole('super-admin'))
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900 dark:text-white">{{ $item->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $item->email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($item->getRoleNames() as $roleName)
                                        <span
                                            class="rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                                            {{ ucwords(str_replace('-', ' ', $roleName)) }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->is_active)
                                    <span
                                        class="rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">{{ __('Active') }}</span>
                                @else
                                    <span
                                        class="rounded-md bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ __('Inactive') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($canManage)
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        @can('users.edit')
                                            <a href="{{ route('admin.users.edit', $item) }}"
                                                class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200">
                                                {{ __('Edit') }}
                                            </a>

                                            <form method="POST" action="{{ route('admin.users.toggle', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="cursor-pointer rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium {{ $item->is_active ? 'text-rose-600 hover:bg-rose-50 dark:text-rose-400' : 'text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400' }} dark:border-slate-700">
                                                    {{ $item->is_active ? __('Deactivate') : __('Activate') }}
                                                </button>
                                            </form>
                                        @endcan

                                        @can('users.create')
                                            <form method="POST"
                                                action="{{ route('admin.users.temporary-password', $item) }}"
                                                onsubmit="return confirm('{{ __('Reset temporary password and sign this user out of all active sessions?') }}')">
                                                @csrf
                                                <button type="submit"
                                                    class="cursor-pointer rounded-md border border-amber-300 px-2.5 py-1 text-xs font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-500/40 dark:text-amber-300">
                                                    {{ __('Reset Password') }}
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">{{ __('Protected') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('No users found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
</x-app-layout>
