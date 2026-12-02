<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('Promotion History') }}</h1>
                <p class="text-sm text-slate-600 mt-1">
                    {{ __('Audit trail of all normal promotions, exceptional promotions, retentions, and graduations.') }}
                </p>
            </div>
            <a
                href="{{ route('admin.promotions.index') }}"
                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            >
                &larr; {{ __('Back to Promotions') }}
            </a>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.promotions.history') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Source Year') }}</label>
                    <select name="source_academic_year_id" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">{{ __('All Years') }}</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($selectedSourceYearId === $year->id)>
                                {{ $year->academic_year_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Decision') }}</label>
                    <select name="decision" class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">{{ __('All Decisions') }}</option>
                        @foreach ($decisions as $decision)
                            <option value="{{ $decision->value }}" @selected($selectedDecision === $decision->value)>
                                {{ $decision->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('Search Student') }}</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="{{ __('Student ID or Name...') }}"
                        class="w-full rounded-lg border-slate-300 text-sm"
                    >
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="exceptional_only" value="1" @checked($exceptionalOnly) class="rounded border-slate-300 text-amber-600">
                        {{ __('Exceptional Only') }}
                    </label>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 cursor-pointer">
                        {{ __('Filter') }}
                    </button>
                    <a href="{{ route('admin.promotions.history') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('Date & Time') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Student') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('From (Source)') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('To (Target)') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Decision') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Reason / Override') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('Approved By') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($promotions as $promotion)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $promotion->approved_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $promotion->student->name_en }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $promotion->student->student_id }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    <div class="font-medium">{{ $promotion->sourceAcademicYear->academic_year_name }}</div>
                                    <div>{{ $promotion->sourceEnrollment->classroom->displayLabel() }}</div>
                                    <div class="text-slate-500">{{ __('Roll') }}: {{ $promotion->sourceEnrollment->class_roll }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    @if ($promotion->targetEnrollment)
                                        <div class="font-medium text-indigo-700">{{ $promotion->targetAcademicYear?->academic_year_name }}</div>
                                        <div>{{ $promotion->targetEnrollment->classroom->displayLabel() }}</div>
                                        <div class="text-slate-500">
                                            {{ __('Roll') }}: <strong>{{ $promotion->targetEnrollment->class_roll }}</strong>
                                            @if ($promotion->targetEnrollment->academic_group)
                                                &middot; {{ $promotion->targetEnrollment->academic_group->label() }}
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-indigo-700 font-medium">{{ __('Completed Studies') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 font-semibold {{ $promotion->decision->badgeClasses() }}">
                                        {{ $promotion->decision->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 max-w-xs space-y-1">
                                    @if ($promotion->reason)
                                        <div>{{ $promotion->reason }}</div>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                    @if ($promotion->capacity_override)
                                        <div class="text-[11px] text-amber-700 font-medium">
                                            {{ __('Capacity Override') }}: {{ $promotion->capacity_override_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                                    {{ $promotion->approver?->name ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">
                                    {{ __('No promotion records found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($promotions->hasPages())
                <div class="px-4 py-3 border-t border-slate-200">
                    {{ $promotions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
