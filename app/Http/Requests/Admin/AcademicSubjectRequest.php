<?php

namespace App\Http\Requests\Admin;

use App\Enums\AcademicGroup;
use App\Models\AcademicSubject;
use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AcademicSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subjects.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'academic_group' => $this->filled('academic_group') ? $this->input('academic_group') : null,
            'is_compulsory' => $this->boolean('is_compulsory'),
            'is_fourth_subject_eligible' => $this->boolean('is_fourth_subject_eligible'),
            'sort_order' => $this->filled('sort_order') ? (int) $this->input('sort_order') : 0,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'academic_group' => ['nullable', Rule::enum(AcademicGroup::class)],
            'is_compulsory' => ['required', 'boolean'],
            'is_fourth_subject_eligible' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var AcademicSubject|null $current */
            $current = $this->route('academic_subject');
            $schoolClass = SchoolClass::find($this->integer('school_class_id'));

            if (! $schoolClass) {
                return;
            }

            $groupValue = $this->input('academic_group');
            $isCompulsory = $this->boolean('is_compulsory');
            $isFourthEligible = $this->boolean('is_fourth_subject_eligible');

            if (! $isCompulsory && ! $isFourthEligible) {
                $validator->errors()->add(
                    'is_compulsory',
                    __('A subject must be marked as Compulsory, Fourth Subject Eligible, or both.')
                );
            }

            if (! $schoolClass->has_group && $groupValue !== null) {
                $validator->errors()->add(
                    'academic_group',
                    __('Academic group is only applicable for classes with groups (Classes 9–10).')
                );
            }

            if (! $schoolClass->has_group && $isFourthEligible) {
                $validator->errors()->add(
                    'is_fourth_subject_eligible',
                    __('Fourth subject is only applicable for Classes 9–10.')
                );
            }

            $groupKey = $groupValue ?? 'all';

            $duplicateExists = AcademicSubject::query()
                ->where('academic_year_id', $this->integer('academic_year_id'))
                ->where('school_class_id', $this->integer('school_class_id'))
                ->where('subject_id', $this->integer('subject_id'))
                ->where('academic_group_key', $groupKey)
                ->when($current, fn ($q) => $q->whereKeyNot($current->id))
                ->exists();

            if ($duplicateExists) {
                $validator->errors()->add(
                    'subject_id',
                    __('This subject is already assigned to the selected academic year, class, and group scope.')
                );
            }

            if ($current && $current->studentFourthSubjects()->exists()) {
                $scopeChanged = (int) $current->academic_year_id !== $this->integer('academic_year_id')
                    || (int) $current->school_class_id !== $this->integer('school_class_id')
                    || ($current->academic_group?->value ?? null) !== $groupValue;

                if (! $isFourthEligible || ! $this->boolean('is_active') || $scopeChanged) {
                    $validator->errors()->add(
                        'is_fourth_subject_eligible',
                        __('Students already have this subject assigned as their fourth subject. Update those student assignments first.')
                    );
                }
            }
        });
    }
}
