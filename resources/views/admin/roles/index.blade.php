<x-app-layout title="Roles">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-800 dark:text-white">{{ __('Roles') }}</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Assign granular permissions to each school role.') }}
            </p>
        </div>

        <a href="{{ route('admin.roles.create') }}"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            {{ __('+ New Role') }}
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('Role Name') }}</th>
                        <th class="px-4 py-3">{{ __('Users') }}</th>
                        <th class="px-4 py-3">{{ __('Permissions') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($roles as $role)
                        @php($isProtected = in_array($role->name, $protectedRoles, true))
                        <tr>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-900 dark:text-white">{{ ucwords(str_replace('-', ' ', $role->name)) }}</span>
                                <span class="ml-1.5 font-mono text-xs text-slate-400">{{ $role->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $role->users_count }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                {{ $role->name === 'super-admin' ? __('All permissions') : $role->permissions_count }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($role->name === 'super-admin')
                                    <span class="text-xs text-slate-400">{{ __('Protected') }}</span>
                                @else
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.roles.edit', $role) }}"
                                            class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200">
                                            {{ __('Edit') }}
                                        </a>

                                        @unless ($isProtected)
                                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                                onsubmit="return confirm('{{ __('Delete this role permanently?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="cursor-pointer rounded-md border border-rose-300 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-500/40 dark:text-rose-400">
                                                    {{ __('Delete') }}
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
