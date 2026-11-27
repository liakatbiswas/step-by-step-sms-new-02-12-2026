<x-app-layout :title="__('Verify & Link Guardian')">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('admin.students.show', $student) }}" class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                ← {{ __('Back to Student Profile') }}
            </a>
            <h1 class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ __('Verify & Link Guardian') }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $student->student_id }} — {{ $student->student_name_en }} ({{ $student->student_name_bn }})
            </p>
        </div>

        {{-- Step 1: Lookup by Mobile Number --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('1. Check Existing Account by Mobile Number') }}</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Before creating a new Guardian account, check if this mobile number is already verified on an existing account.') }}
            </p>

            <form method="GET" action="{{ route('admin.students.guardians.create', $student) }}" class="mt-3 flex flex-col gap-3 sm:flex-row">
                <input
                    type="tel"
                    name="lookup_phone"
                    value="{{ $lookupPhone }}"
                    placeholder="017XXXXXXXX"
                    class="w-full max-w-xs rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <button
                    type="submit"
                    class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-slate-700"
                >
                    {{ __('Check Mobile Number') }}
                </button>
            </form>

            @if ($existingUser)
                <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4 text-xs text-indigo-900 dark:border-indigo-800/60 dark:bg-indigo-950/30 dark:text-indigo-200">
                    <p class="font-bold">{{ __('Existing Verified Account Found') }}</p>
                    <p class="mt-1">
                        {{ __('Name') }}: <strong>{{ $existingUser->name }}</strong> ·
                        {{ __('Roles') }}: <strong>{{ $existingUser->getRoleNames()->implode(', ') }}</strong>
                    </p>
                    @if ($existingUser->hasRole('guardian'))
                        <p class="mt-1 text-emerald-700 dark:text-emerald-300">
                            {{ __('This user already has a Guardian account. Submitting below will link this student to the existing Guardian account without changing their password.') }}
                        </p>
                    @elseif ($canAttachExistingRole)
                        <p class="mt-1 text-amber-800 dark:text-amber-300">
                            {{ __('This account does not have the Guardian role yet. Submitting below will add the Guardian role to this existing account without changing their password.') }}
                        </p>
                    @else
                        <p class="mt-1 font-semibold text-rose-700 dark:text-rose-400">
                            {{ __('This mobile belongs to an existing staff/teacher account. Only Super Admin can attach the Guardian role to it.') }}
                        </p>
                    @endif
                </div>
            @elseif ($lookupPhone !== '')
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/30 dark:text-emerald-300">
                    {{ __('No existing verified account found for this mobile number. Submitting below will create a new Guardian account with a 24-hour temporary password.') }}
                </div>
            @endif
        </div>

        {{-- Step 2: Verify & Link Form --}}
        <form
            method="POST"
            action="{{ route('admin.students.guardians.store', $student) }}"
            class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            @csrf

            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('2. Verify Details & Link to Student') }}</h2>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Verified Mobile Number') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="{{ old('phone', $lookupPhone) }}"
                        placeholder="017XXXXXXXX"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Guardian Name') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $existingUser?->name ?? $application?->guardian_name) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="relationship" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Relationship with Student') }} <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="relationship"
                        name="relationship"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">{{ __('Select Relationship') }}</option>
                        @foreach (['father', 'mother', 'brother', 'sister', 'uncle', 'aunt', 'other'] as $relation)
                            <option value="{{ $relation }}" @selected(old('relationship', $application?->guardian_relation) === $relation)>
                                {{ __(ucfirst($relation)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('relationship')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Email') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $existingUser?->email ?? $application?->guardian_email) }}"
                        @readonly($existingUser !== null)
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 read-only:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="occupation" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Occupation') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                    </label>
                    <input
                        type="text"
                        id="occupation"
                        name="occupation"
                        value="{{ old('occupation', $existingUser?->guardian?->occupation ?? $application?->guardian_occupation) }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>

                <div class="flex items-end">
                    <label class="flex w-full cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 dark:border-slate-800">
                        <input
                            type="checkbox"
                            name="is_primary"
                            value="1"
                            @checked(old('is_primary', $student->guardians->isEmpty()))
                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ __('Primary Guardian') }}</span>
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ __('Address') }} <span class="text-xs font-normal text-slate-400">({{ __('Optional') }})</span>
                    </label>
                    <textarea
                        id="address"
                        name="address"
                        rows="2"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >{{ old('address', $existingUser?->guardian?->address ?? $application?->guardian_address) }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <a
                    href="{{ route('admin.students.show', $student) }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
                >
                    {{ __('Cancel') }}
                </a>
                <button
                    type="submit"
                    class="cursor-pointer rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                    {{ __('Verify & Link Guardian') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
