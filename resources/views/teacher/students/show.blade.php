<x-app-layout :title="$student->student_name_en">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $student->student_name_en }}</h1>
                @if ($student->student_name_bn)
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $student->student_name_bn }}</p>
                @endif
            </div>
            <a href="{{ route('teacher.students.index') }}" class="text-sm text-slate-600 hover:underline dark:text-slate-300">
                ← {{ __('Back to My Students') }}
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Student ID') }}</span>
                <div class="mt-0.5 font-mono text-sm font-semibold text-slate-900 dark:text-white">{{ $student->student_id }}</div>
            </div>
            <div>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Status') }}</span>
                <div class="mt-0.5 text-sm font-medium text-slate-900 dark:text-white">{{ $student->status?->label() ?? '—' }}</div>
            </div>
            <div>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Date of Birth') }}</span>
                <div class="mt-0.5 text-sm text-slate-900 dark:text-white">{{ $student->date_of_birth?->format('d M Y') ?? '—' }}</div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-4 text-base font-semibold text-slate-900 dark:text-white">{{ __('Enrollments in My Assigned Classrooms') }}</h2>
            <div class="space-y-3">
                @forelse ($student->enrollments as $enrollment)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 p-3 text-sm dark:border-slate-800">
                        <div>
                            <div class="font-medium text-slate-900 dark:text-white">
                                {{ $enrollment->classroom->displayLabel() }} ({{ $enrollment->academicYear->academic_year_name }})
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Roll') }}: {{ $enrollment->class_roll }}
                                @if ($enrollment->academic_group)
                                    · {{ __('Group') }}: {{ $enrollment->academic_group->label() }}
                                @endif
                                @if ($enrollment->fourthSubject?->academicSubject?->subject)
                                    · {{ __('Fourth Subject') }}: {{ $enrollment->fourthSubject->academicSubject->subject->displayName() }}
                                @endif
                            </div>
                        </div>
                        <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-medium {{ $enrollment->status === \App\Models\Enrollment::STATUS_ACTIVE ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                            {{ $enrollment->status === \App\Models\Enrollment::STATUS_ACTIVE ? __('Active') : __('Archived') }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('No matching enrollments.') }}</p>
                @endforelse
            </div>
        </div>

        @if ($student->parents)
            <div class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-6 sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Father Information') }}</h3>
                    <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $student->parents->father_name_en ?: $student->parents->father_name_bn ?: '—' }}</p>
                    @if ($student->parents->father_phone)
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $student->parents->father_phone }}</p>
                    @endif
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Mother Information') }}</h3>
                    <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $student->parents->mother_name_en ?: $student->parents->mother_name_bn ?: '—' }}</p>
                    @if ($student->parents->mother_phone)
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $student->parents->mother_phone }}</p>
                    @endif
                </div>
            </div>
        @endif

        @if ($student->guardians->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-white">{{ __('Linked Guardians') }}</h2>
                <div class="divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    @foreach ($student->guardians as $guardian)
                        <div class="flex items-center justify-between py-2">
                            <div>
                                <div class="font-medium text-slate-900 dark:text-white">{{ $guardian->user?->name ?? '—' }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $guardian->pivot->relationship ?? '' }}</div>
                            </div>
                            <div class="font-mono text-xs text-slate-600 dark:text-slate-300">
                                {{ $guardian->user?->phone ?? '—' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
