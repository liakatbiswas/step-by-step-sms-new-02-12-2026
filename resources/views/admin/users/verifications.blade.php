<x-app-layout title="Contact Verification">
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-slate-800 dark:text-white">{{ __('Manual Contact Verification') }}</h1>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            {{ __('Verify user email addresses and Bangladeshi mobile numbers after confirming identity.') }}
        </p>
    </div>

    @if (session('success'))
        <div
            class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @error('contact')
        <div
            class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            {{ $message }}
        </div>
    @enderror

    <div
        class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead
                    class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('User') }}</th>
                        <th class="px-4 py-3">{{ __('Email Verification') }}</th>
                        <th class="px-4 py-3">{{ __('Mobile Verification') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($users as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900 dark:text-white">{{ $item->name }}</p>
                                <p class="text-xs text-slate-500">{{ $item->getRoleNames()->implode(', ') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->email && !$item->email_verified_at)
                                    <div class="flex items-center gap-2">
                                        <span>{{ $item->email }}</span>
                                        <form method="POST"
                                            action="{{ route('admin.contact-verifications.store', $item) }}">
                                            @csrf
                                            <input type="hidden" name="field" value="email">
                                            <input type="hidden" name="value" value="{{ $item->email }}">
                                            <button type="submit"
                                                class="cursor-pointer rounded-md bg-indigo-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-indigo-700">
                                                {{ __('Verify Email') }}
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span
                                        class="text-xs text-emerald-600">{{ $item->email ? __('Verified') : '—' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->phone && !$item->phone_verified_at)
                                    <div class="flex items-center gap-2">
                                        <span>{{ $item->phone }}</span>
                                        <form method="POST"
                                            action="{{ route('admin.contact-verifications.store', $item) }}">
                                            @csrf
                                            <input type="hidden" name="field" value="phone">
                                            <input type="hidden" name="value" value="{{ $item->phone }}">
                                            <button type="submit"
                                                class="cursor-pointer rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700">
                                                {{ __('Verify Mobile') }}
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span
                                        class="text-xs text-emerald-600">{{ $item->phone ? __('Verified') : __('Not added') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-slate-500">
                                {{ __('No pending contact verifications.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
