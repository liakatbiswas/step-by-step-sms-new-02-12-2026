<x-app-layout :title="$guardian->user->name" :crumbs="['Guardians' => route('admin.guardians.index'), $guardian->user->name => null]">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.guardians.index') }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                    ← {{ __('Back to Guardians') }}
                </a>
                <p class="font-mono text-sm text-slate-500 dark:text-slate-400">{{ $guardian->user->verified_phone }}</p>
            </div>

            @can('students.reset-password')
                @if (! $hasAdminRole || auth()->user()->hasRole('super-admin'))
                    <div x-data="{ confirmReset: false }">
                        <template x-if="!confirmReset">
                            <button
                                type="button"
                                @click="confirmReset = true"
                                class="cursor-pointer rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-300"
                            >
                                {{ __('Reset Temporary Password') }}
                            </button>
                        </template>
                        <template x-if="confirmReset">
                            <div class="inline-flex items-center gap-2">
                                <form method="POST" action="{{ route('admin.guardians.reset-password', $guardian) }}">
                                    @csrf
                                    <button type="submit" class="cursor-pointer rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700">
                                        {{ __('Confirm Reset') }}
                                    </button>
                                </form>
                                <button type="button" @click="confirmReset = false" class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                    {{ __('Cancel') }}
                                </button>
                            </div>
                        </template>
                    </div>
                @endif
            @endcan
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-900/20 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/20 dark:text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('guardian_temporary_credentials'))
            @php $gCreds = session('guardian_temporary_credentials'); @endphp
            <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 shadow-xs dark:border-amber-700 dark:bg-amber-950/30">
                <h2 class="text-base font-bold text-amber-900 dark:text-amber-300">
                    {{ __('One-Time Guardian Login Credentials') }}
                </h2>
                <p class="mt-1 text-xs text-amber-800 dark:text-amber-200">
                    {{ __('Hand over this temporary password privately to the guardian now. It will not be shown again and expires in 24 hours.') }}
                </p>
                <div class="mt-4 grid grid-cols-1 gap-4 rounded-xl bg-white p-4 text-sm dark:bg-slate-900 sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Verified Mobile (Login)') }}</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-indigo-700 dark:text-indigo-300">{{ $gCreds['phone'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Temporary Password') }}</p>
                        <p class="mt-0.5 font-mono text-base font-bold text-rose-600 dark:text-rose-400">{{ \\Illuminate\\Support\\Facades\\Crypt::decryptString($gCreds['password']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">{{ __('Expires At (BST)') }}</p>
                        <p class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ $gCreds['expires_at'] }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Guardian Details') }}</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Verified Mobile') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $guardian->user->verified_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Email') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $guardian->user->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Occupation') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $guardian->occupation ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Address') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">{{ $guardian->address ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Account Roles') }}</dt>
                        <dd class="text-slate-800 dark:text-slate-200">
                            {{ $guardian->user->getRoleNames()->map(fn ($r) => ucwords(str_replace('-', ' ', $r)))->implode(', ') }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900 lg:col-span-2">
                <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-white">{{ __('Linked Students') }}</h2>

                <div class="space-y-3">
                    @forelse ($guardian->students as $student)
                        @php $enrollment = $student->activeEnrollment; @endphp
                        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800 sm:flex-row sm:items-center">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-indigo-700 dark:text-indigo-300">{{ $student->student_id }}</span>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ __(ucfirst($student->pivot->relationship)) }}
                                    </span>
                                    @if ($student->pivot->is_primary)
                                        <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            {{ __('Primary') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 font-semibold text-slate-900 dark:text-white">
                                    {{ $student->student_name_en }} ({{ $student->student_name_bn }})
                                </p>
                                @if ($enrollment?->classroom)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $enrollment->classroom->schoolClass?->school_class_name }} · {{ $enrollment->classroom->shift?->shift_name }} · {{ __('Sec') }} {{ $enrollment->classroom->section?->section_name }} · {{ __('Roll') }} {{ $enrollment->class_roll }}
                                    </p>
                                @endif
                            </div>

                            @can('students.view')
                                <a
                                    href="{{ route('admin.students.show', $student) }}"
                                    class="self-start rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:self-center"
                                >
                                    {{ __('View Student') }}
                                </a>
                            @endcan
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No students linked yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
