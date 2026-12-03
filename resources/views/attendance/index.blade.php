<x-app-layout :title="__('Daily Attendance')">
    <div class="space-y-6"
         x-data="{
             correctionModalOpen: false,
             correctionUrl: '',
             correctionStudent: '',
             correctionStatus: 'present',
             correctionRemark: '',
             correctionReason: '',
             openCorrection(url, studentLabel, currentStatus, currentRemark) {
                 this.correctionUrl = url;
                 this.correctionStudent = studentLabel;
                 this.correctionStatus = currentStatus;
                 this.correctionRemark = currentRemark || '';
                 this.correctionReason = '';
                 this.correctionModalOpen = true;
             },
             markAllUnrecordedPresent() {
                 document.querySelectorAll('input[data-unrecorded-present]').forEach(el => {
                     el.checked = true;
                 });
             }
         }">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Daily Attendance') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Record daily attendance once per student per day (Present, Absent, or Approved Leave).') }}
                </p>
            </div>
            @if (auth()->user()->can('attendance.correct') || auth()->user()->can('attendance.manage-all'))
                <a href="{{ route('attendance.logs', ['academic_year_id' => $selectedYearId, 'classroom_id' => $selectedClassroomId]) }}"
                   class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    {{ __('Correction History') }}
                </a>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('attendance.index') }}"
              class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Academic Year') }}</label>
                <select name="academic_year_id" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($selectedYearId == $year->id)>
                            {{ $year->academic_year_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Classroom') }}</label>
                <select name="classroom_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @forelse ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected($selectedClassroomId == $classroom->id)>
                            {{ $classroom->displayLabel() }}
                        </option>
                    @empty
                        <option value="">{{ __('No assigned classrooms') }}</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-400">{{ __('Attendance Date') }}</label>
                <input type="date" name="attendance_date" value="{{ $attendanceDate }}" max="{{ $todayDhaka }}"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>

            <div class="flex items-end">
                <button type="submit"
                        class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 sm:w-auto dark:bg-indigo-600 dark:hover:bg-indigo-700">
                    {{ __('Load Sheet') }}
                </button>
            </div>
        </form>

        @if (! $selectedClassroom)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                {{ __('You are not assigned as Class Teacher for any classroom in this academic year.') }}
            </div>
        @else
            {{-- Summary Cards --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Total Students') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $summary['total'] }}</div>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-white p-4 dark:border-emerald-900/60 dark:bg-slate-900">
                    <div class="text-xs text-emerald-600 dark:text-emerald-400">{{ __('Present') }}</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-700 dark:text-emerald-300">{{ $summary['present'] }}</div>
                </div>
                <div class="rounded-xl border border-rose-200 bg-white p-4 dark:border-rose-900/60 dark:bg-slate-900">
                    <div class="text-xs text-rose-600 dark:text-rose-400">{{ __('Absent') }}</div>
                    <div class="mt-1 text-2xl font-bold text-rose-700 dark:text-rose-300">{{ $summary['absent'] }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-white p-4 dark:border-amber-900/60 dark:bg-slate-900">
                    <div class="text-xs text-amber-600 dark:text-amber-400">{{ __('Approved Leave') }}</div>
                    <div class="mt-1 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ $summary['approved_leave'] }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Pending') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-700 dark:text-slate-300">{{ $summary['unrecorded'] }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('attendance.record') }}"
                  class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
                <input type="hidden" name="attendance_date" value="{{ $attendanceDate }}">

                <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-white">
                            {{ $selectedClassroom->displayLabel() }} — {{ \Carbon\Carbon::parse($attendanceDate)->format('d M Y') }}
                        </div>
                        @if ($selectedClassroom->classTeacher)
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Class Teacher') }}: {{ $selectedClassroom->classTeacher->name }}
                            </div>
                        @endif
                    </div>

                    @if ($summary['unrecorded'] > 0)
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="markAllUnrecordedPresent()"
                                    class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                {{ __('Mark All Pending Present') }}
                            </button>
                            <button type="submit"
                                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                {{ __('Save Attendance') }}
                            </button>
                        </div>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('Roll') }}</th>
                                <th class="px-4 py-3">{{ __('Student') }}</th>
                                <th class="px-4 py-3">{{ __('Attendance Status') }}</th>
                                <th class="px-4 py-3">{{ __('Remark') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @forelse ($enrollments as $enrollment)
                                @php
                                    $record = $attendancesByStudent->get($enrollment->student_id);
                                    $oldStatus = old("entries.{$enrollment->id}.status");
                                    $oldRemark = old("entries.{$enrollment->id}.remark");
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900 dark:text-white">
                                        {{ $enrollment->class_roll }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-900 dark:text-white">{{ $enrollment->student->student_name_en }}</div>
                                        <div class="font-mono text-xs text-slate-500 dark:text-slate-400">
                                            {{ $enrollment->student->student_id }}
                                            @if ($enrollment->academic_group)
                                                · {{ $enrollment->academic_group->label() }}
                                            @endif
                                        </div>
                                    </td>

                                    @if ($record)
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $record->status->badgeClasses() }}">
                                                {{ $record->status->label() }}
                                            </span>
                                            @if ($record->classroom_id !== $selectedClassroom->id)
                                                <div class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                                    {{ __('Recorded in') }}: {{ $record->classroom?->displayLabel() }}
                                                </div>
                                            @endif
                                            @if ($record->last_corrected_at)
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                                    {{ __('Corrected by') }} {{ $record->lastCorrectedBy?->name }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                            {{ $record->remark ?: '—' }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right">
                                            @if ($canCorrect && ($record->classroom_id === $selectedClassroom->id || auth()->user()->can('attendance.manage-all')))
                                                <button type="button"
                                                        @click="openCorrection(
                                                            @js(route('attendance.correct', $record)),
                                                            @js($enrollment->student->student_name_en . ' (' . $enrollment->student->student_id . ')'),
                                                            @js($record->status->value),
                                                            @js($record->remark ?? '')
                                                        )"
                                                        class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                                    {{ __('Correct') }}
                                                </button>
                                            @else
                                                <span class="text-xs text-slate-400">{{ __('Locked') }}</span>
                                            @endif
                                        </td>
                                    @else
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <div class="flex flex-wrap items-center gap-3">
                                                @foreach ($statuses as $statusOption)
                                                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-700 dark:text-slate-300">
                                                        <input type="radio"
                                                               name="entries[{{ $enrollment->id }}][status]"
                                                               value="{{ $statusOption->value }}"
                                                               @if ($statusOption === \App\Enums\AttendanceStatus::Present) data-unrecorded-present @endif
                                                               @checked($oldStatus === $statusOption->value)
                                                               class="size-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                        <span>{{ $statusOption->label() }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="text"
                                                   name="entries[{{ $enrollment->id }}][remark]"
                                                   value="{{ $oldRemark }}"
                                                   placeholder="{{ __('Optional remark...') }}"
                                                   class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right">
                                            <span class="text-xs text-slate-400">{{ __('Pending') }}</span>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                        {{ __('No studying students found in this classroom.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($summary['unrecorded'] > 0)
                    <div class="flex justify-end border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                        <button type="submit"
                                class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ __('Save Attendance') }}
                        </button>
                    </div>
                @endif
            </form>

            {{-- Historical records for students who later transferred out or left --}}
            @if ($historicalAttendances->isNotEmpty())
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-4 py-3 text-sm font-semibold text-slate-800 dark:border-slate-800 dark:text-slate-200">
                        {{ __('Historical Records (Transferred / No Longer Active in This Classroom)') }}
                    </div>
                    <div class="divide-y divide-slate-200 text-sm dark:divide-slate-800">
                        @foreach ($historicalAttendances as $hist)
                            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                <div>
                                    <span class="font-medium text-slate-900 dark:text-white">{{ $hist->student->student_name_en }}</span>
                                    <span class="ml-2 font-mono text-xs text-slate-500">{{ $hist->student->student_id }}</span>
                                </div>
                                <span class="inline-flex rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $hist->status->badgeClasses() }}">
                                    {{ $hist->status->label() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        {{-- Attendance Correction Modal (Only rendered for users with attendance.correct) --}}
        @if ($canCorrect)
            <div x-show="correctionModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4">
                <div @click.outside="correctionModalOpen = false"
                     class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('Correct Attendance') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" x-text="correctionStudent"></p>

                    <form method="POST" :action="correctionUrl" class="mt-4 space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                                {{ __('New Status') }} <span class="text-rose-500">*</span>
                            </label>
                            <select name="status" x-model="correctionStatus" required
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                @foreach ($statuses as $statusOption)
                                    <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                                {{ __('Remark (Optional)') }}
                            </label>
                            <input type="text" name="remark" x-model="correctionRemark" maxlength="255"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-300">
                                {{ __('Correction Reason') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="reason" x-model="correctionReason" rows="3" required minlength="5" maxlength="500"
                                      placeholder="{{ __('Explain why this attendance record is being corrected...') }}"
                                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="correctionModalOpen = false"
                                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                {{ __('Cancel') }}
                            </button>
                            <button type="submit"
                                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                {{ __('Save Correction') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
