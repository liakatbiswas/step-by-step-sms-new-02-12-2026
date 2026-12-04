<x-app-layout>
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('Student Promotions & Next-Year Enrollment') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
                    {{ __('Review annual result proposals, approve promotions or retention, and assign new-year classrooms and class rolls.') }}
                </p>
            </div>
            <a
                href="{{ route('admin.promotions.history') }}"
                class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/60"
            >
                {{ __('Promotion History') }}
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 p-4 text-sm text-emerald-800 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 p-4 text-sm text-rose-800 dark:text-rose-300">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.promotions.index') }}" class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Source Academic Year') }}</label>
                    <select name="source_academic_year_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($selectedSourceYear?->id === $year->id)>
                                {{ $year->academic_year_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Source Class') }}</label>
                    <select name="source_school_class_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        @foreach ($classes as $schoolClass)
                            <option value="{{ $schoolClass->id }}" @selected($selectedClass?->id === $schoolClass->id)>
                                {{ $schoolClass->school_class_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Source Classroom (Optional)') }}</label>
                    <select name="classroom_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('All Classrooms') }}</option>
                        @foreach ($sourceClassrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($selectedClassroomId === $classroom->id)>
                                {{ $classroom->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Target Academic Year') }}</label>
                    <select name="target_academic_year_id" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <option value="">{{ __('Select Target Year') }}</option>
                        @foreach ($academicYears as $year)
                            @if (! $selectedSourceYear || $year->id !== $selectedSourceYear->id)
                                <option value="{{ $year->id }}" @selected($selectedTargetYear?->id === $year->id)>
                                    {{ $year->academic_year_name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 cursor-pointer">
                        {{ __('Load Proposals') }}
                    </button>
                </div>
            </div>
        </form>

        {{-- Annual Result & Target Year Readiness Banners --}}
        @if ($selectedSourceYear && $selectedClass)
            @if ($publication)
                <div class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 p-4 text-sm text-emerald-900 dark:text-emerald-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-semibold">{{ __('Published Final Annual Result Found') }}:</span>
                        {{ $publication->resultScheme->scheme_name }}
                        ({{ __('Published') }}: {{ $publication->published_at?->timezone('Asia/Dhaka')->format('d M Y') }})
                    </div>
                    <div class="text-xs font-medium">
                        @if ($isTerminalClass)
                            {{ __('Terminal Class (Class 10) — Passed students will be marked Completed.') }}
                        @else
                            {{ __('Promotion Path') }}: <strong>{{ $selectedClass->school_class_name }} &rarr; {{ $nextClass->school_class_name }}</strong>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-amber-300 dark:border-amber-500/40 bg-amber-50 dark:bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="font-semibold">{{ __('No Published Final Annual Result Found') }}</span>
                        — {{ __('Normal promotion/completion proposals require a Published Final Annual Result for :class (:year).', ['class' => $selectedClass->school_class_name, 'year' => $selectedSourceYear->academic_year_name]) }}
                    </div>
                    @can('results.scheme.manage')
                        <a href="{{ route('admin.result-schemes.index') }}" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-700 focus:outline-none focus:ring-4 focus:ring-amber-500/20">
                            {{ __('Go to Result Schemes') }}
                        </a>
                    @endcan
                </div>
            @endif

            @if (! $isTerminalClass && (! $selectedTargetYear || $selectedTargetYear->id === $selectedSourceYear->id))
                <div class="rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 p-4 text-sm text-rose-800 dark:text-rose-300">
                    {{ __('Please create and select a Target Academic Year (along with its active Classrooms) before enrolling promoted or retained students.') }}
                </div>
            @endif
        @endif

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Total Students') }}</div>
                <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ $summary['total'] }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $isTerminalClass ? __('Proposed Completed') : __('Proposed Promoted') }}</div>
                <div class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1">{{ $summary['proposed_promote_or_complete'] }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Proposed Retained') }}</div>
                <div class="text-2xl font-bold text-rose-700 dark:text-rose-300 mt-1">{{ $summary['proposed_retain'] }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs">
                <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Already Processed') }}</div>
                <div class="text-2xl font-bold text-indigo-700 dark:text-indigo-300 mt-1">{{ $summary['processed'] }}</div>
            </div>
        </div>

        {{-- Promotion Proposal Table --}}
        @php
            $promoteOptions = $promoteTargetClassrooms->map(fn ($c) => [
                'id' => $c->id,
                'label' => $c->displayLabel() . ' (' . $c->active_enrollments_count . '/' . $c->capacity . ')',
                'is_full' => $c->capacity > 0 && $c->active_enrollments_count >= $c->capacity,
            ])->values();

            $retainOptions = $retainTargetClassrooms->map(fn ($c) => [
                'id' => $c->id,
                'label' => $c->displayLabel() . ' (' . $c->active_enrollments_count . '/' . $c->capacity . ')',
                'is_full' => $c->capacity > 0 && $c->active_enrollments_count >= $c->capacity,
            ])->values();

            $promoteNeedsGroup = (bool) ($nextClass?->has_group ?? false);
            $retainNeedsGroup = (bool) ($selectedClass?->has_group ?? false);
        @endphp

        <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('Student') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Current Classroom & Roll') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Annual Result') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('System Proposal') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Status / Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @forelse ($rows as $row)
                            @php
                                $enrollment = $row['enrollment'];
                                $student = $row['student'];
                                $result = $row['result'];
                                $promotion = $row['promotion'];
                                $proposed = $row['proposed_decision'];
                                $isErrorRow = (int) old('source_enrollment_id') === (int) $enrollment->id;
                                $defaultDecision = $isErrorRow
                                    ? old('decision', $proposed->value)
                                    : $proposed->value;
                            @endphp

                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $student->student_name_en }}</div>
                                    <div class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $student->student_id }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                                    <div class="font-medium">{{ $enrollment->classroom->displayLabel() }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">
                                        {{ __('Roll') }}: <strong>{{ $enrollment->class_roll }}</strong>
                                        @if ($enrollment->academic_group)
                                            &middot; {{ $enrollment->academic_group->label() }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($result)
                                        <div class="font-semibold {{ $result->is_passed ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                                            {{ $result->is_passed ? __('Passed') : __('Failed') }}
                                            &middot; GPA {{ number_format((float) $result->gpa, 2) }} ({{ $result->letter_grade }})
                                        </div>
                                        <div class="text-slate-500 dark:text-slate-400">
                                            {{ __('Total') }}: {{ \App\Models\ExamSubject::formatMark($result->total_marks) }}
                                            @if ($result->merit_position)
                                                &middot; {{ __('Merit') }} #{{ $result->merit_position }}
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400 dark:text-slate-500">{{ __('No published result') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 font-semibold {{ $proposed->badgeClasses() }}">
                                        {{ $proposed->label() }}
                                    </span>
                                    <div class="text-slate-500 dark:text-slate-400 mt-1 max-w-xs">{{ $row['eligibility_reason'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($promotion)
                                        <div class="inline-flex flex-col items-end gap-1">
                                            <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold {{ $promotion->decision->badgeClasses() }}">
                                                {{ $promotion->decision->label() }}
                                            </span>
                                            @if ($promotion->targetEnrollment)
                                                <span class="text-xs text-slate-600 dark:text-slate-400">
                                                    &rarr; {{ $promotion->targetEnrollment->classroom->displayLabel() }} ({{ __('Roll') }}: {{ $promotion->targetEnrollment->class_roll }})
                                                </span>
                                            @endif
                                            <span class="text-[11px] text-slate-400 dark:text-slate-500">
                                                {{ __('By') }} {{ $promotion->approver?->name ?? '—' }}
                                            </span>
                                        </div>
                                    @else
                                        <button
                                            type="button"
                                            onclick="document.getElementById('promo-row-{{ $enrollment->id }}').classList.toggle('hidden')"
                                            class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 cursor-pointer"
                                        >
                                            {{ __('Process') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>

                            {{-- Expandable Approval Form Row --}}
                            @if (! $promotion)
                                <tr id="promo-row-{{ $enrollment->id }}" class="{{ $isErrorRow ? '' : 'hidden' }} bg-slate-50 dark:bg-slate-800/60">
                                    <td colspan="5" class="px-5 py-4">
                                        <form
                                            method="POST"
                                            action="{{ route('admin.promotions.store', $enrollment) }}"
                                            x-data="{
                                                decision: @js($defaultDecision),
                                                promoteOptions: @js($promoteOptions),
                                                retainOptions: @js($retainOptions),
                                                promoteNeedsGroup: @js($promoteNeedsGroup),
                                                retainNeedsGroup: @js($retainNeedsGroup),
                                                get currentOptions() {
                                                    return this.decision === 'retained' ? this.retainOptions : this.promoteOptions;
                                                },
                                                get needsEnrollment() {
                                                    return this.decision !== 'completed';
                                                },
                                                get needsGroup() {
                                                    if (!this.needsEnrollment) return false;
                                                    return this.decision === 'retained' ? this.retainNeedsGroup : this.promoteNeedsGroup;
                                                }
                                            }"
                                            class="space-y-4"
                                        >
                                            @csrf
                                            <input type="hidden" name="source_enrollment_id" value="{{ $enrollment->id }}">
                                            <input type="hidden" name="target_academic_year_id" value="{{ $selectedTargetYear?->id }}">
                                            <input type="hidden" name="return_source_year_id" value="{{ $selectedSourceYear?->id }}">
                                            <input type="hidden" name="return_source_class_id" value="{{ $selectedClass?->id }}">
                                            <input type="hidden" name="return_classroom_id" value="{{ $selectedClassroomId }}">
                                            <input type="hidden" name="return_target_year_id" value="{{ $selectedTargetYear?->id }}">

                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                                {{-- Decision --}}
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Final Decision') }} *</label>
                                                    <select
                                                        name="decision"
                                                        x-model="decision"
                                                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                                                    >
                                                        @if ($isTerminalClass)
                                                            @if ($row['eligible_for_normal_promotion'])
                                                                <option value="completed">{{ __('Completed (Graduated)') }}</option>
                                                            @endif
                                                            <option value="retained">{{ __('Retained (Same Class)') }}</option>
                                                        @else
                                                            @if ($row['eligible_for_normal_promotion'])
                                                                <option value="promoted">{{ __('Promoted') }} ({{ $nextClass->school_class_name }})</option>
                                                            @endif
                                                            @if (! $row['eligible_for_normal_promotion'] && auth()->user()->can('promotions.exceptional'))
                                                                <option value="exceptional_promoted">{{ __('Exceptional Promotion') }} ({{ $nextClass->school_class_name }})</option>
                                                            @endif
                                                            <option value="retained">{{ __('Retained (Same Class)') }} ({{ $selectedClass->school_class_name }})</option>
                                                        @endif
                                                    </select>
                                                </div>

                                                {{-- Target Classroom --}}
                                                <div x-show="needsEnrollment">
                                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                                        {{ __('Target Classroom') }} ({{ $selectedTargetYear?->academic_year_name ?? '—' }}) *
                                                    </label>
                                                    <select
                                                        name="target_classroom_id"
                                                        :required="needsEnrollment"
                                                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                                                    >
                                                        <option value="">{{ __('Select Classroom') }}</option>
                                                        <template x-for="opt in currentOptions" :key="opt.id">
                                                            <option :value="opt.id" x-text="opt.label"></option>
                                                        </template>
                                                    </select>
                                                </div>

                                                {{-- Academic Group (Classes 9-10) --}}
                                                <div x-show="needsGroup">
                                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Academic Group') }} *</label>
                                                    <select
                                                        name="academic_group"
                                                        :required="needsGroup"
                                                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                                                    >
                                                        <option value="">{{ __('Select Group') }}</option>
                                                        @foreach ($academicGroups as $group)
                                                            <option
                                                                value="{{ $group->value }}"
                                                                @selected(($isErrorRow ? old('academic_group') : $enrollment->academic_group?->value) === $group->value)
                                                            >
                                                                {{ $group->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                {{-- Manual Class Roll (§48) --}}
                                                <div x-show="needsEnrollment">
                                                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('New Class Roll (Manual)') }} *</label>
                                                    <input
                                                        type="number"
                                                        min="1"
                                                        name="class_roll"
                                                        :required="needsEnrollment"
                                                        value="{{ $isErrorRow ? old('class_roll') : '' }}"
                                                        placeholder="{{ __('e.g. 1') }}"
                                                        class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                                                    >
                                                </div>
                                            </div>

                                            {{-- Reason (Mandatory for Exceptional Promotion) --}}
                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                                    <span x-show="decision === 'exceptional_promoted'" class="text-amber-700 dark:text-amber-300 font-semibold">
                                                        {{ __('Reason for Exceptional Promotion (Mandatory)') }} *
                                                    </span>
                                                    <span x-show="decision !== 'exceptional_promoted'">
                                                        {{ __('Remarks / Reason (Optional)') }}
                                                    </span>
                                                </label>
                                                <textarea
                                                    name="reason"
                                                    rows="2"
                                                    :required="decision === 'exceptional_promoted'"
                                                    placeholder="{{ __('Write authority decision note or exceptional promotion reason...') }}"
                                                    class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white"
                                                >{{ $isErrorRow ? old('reason') : '' }}</textarea>
                                            </div>

                                            {{-- Super Admin Capacity Override --}}
                                            @role('super-admin')
                                                <div x-show="needsEnrollment" x-data="{ override: {{ $isErrorRow && old('allow_capacity_override') ? 'true' : 'false' }} }" class="rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-3">
                                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300">
                                                        <input type="checkbox" name="allow_capacity_override" value="1" x-model="override" class="rounded border-slate-300 dark:border-slate-700 text-amber-600">
                                                        {{ __('Super Admin: Allow seat capacity override if target classroom is full') }}
                                                    </label>
                                                    <div x-show="override" class="mt-2">
                                                        <input
                                                            type="text"
                                                            name="capacity_override_reason"
                                                            :required="override"
                                                            value="{{ $isErrorRow ? old('capacity_override_reason') : '' }}"
                                                            placeholder="{{ __('Mandatory reason for capacity override...') }}"
                                                            class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-900 dark:text-white"
                                                        >
                                                    </div>
                                                </div>
                                            @endrole

                                            <div class="flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    onclick="document.getElementById('promo-row-{{ $enrollment->id }}').classList.add('hidden')"
                                                    class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800/60 cursor-pointer"
                                                >
                                                    {{ __('Cancel') }}
                                                </button>
                                                <button
                                                    type="submit"
                                                    class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-500/20 cursor-pointer"
                                                >
                                                    {{ __('Approve & Save Promotion') }}
                                                </button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('No studying students found for the selected academic year and class.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
