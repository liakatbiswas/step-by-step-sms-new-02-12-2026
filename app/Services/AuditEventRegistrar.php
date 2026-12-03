<?php

namespace App\Services;

use App\Enums\AuditCategory;
use App\Models\AttendanceLog;
use App\Models\Enrollment;
use App\Models\EnrollmentHistory;
use App\Models\MarkCorrectionLog;
use App\Models\Promotion;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AuditEventRegistrar
{
    public static function register(): void
    {
        User::created(function (User $user): void {
            AuditLogger::record(
                category: AuditCategory::Account,
                action: 'user_created',
                description: "Account created for {$user->name}",
                subject: $user,
                subjectLabel: $user->email ?: ($user->verified_phone ?: $user->name),
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => (bool) $user->is_active,
                    'must_change_password' => (bool) $user->must_change_password,
                ],
            );

            if ($user->must_change_password && $user->temporary_password_expires_at) {
                AuditLogger::record(
                    category: AuditCategory::Password,
                    action: 'temporary_password_issued',
                    description: "Temporary password issued for new account {$user->name}",
                    subject: $user,
                    subjectLabel: $user->email ?: ($user->verified_phone ?: $user->name),
                    newValues: ['expires_at' => $user->temporary_password_expires_at],
                );
            }
        });

        User::updated(function (User $user): void {
            if ($user->wasChanged('is_active')) {
                AuditLogger::record(
                    category: AuditCategory::Account,
                    action: $user->is_active ? 'user_activated' : 'user_deactivated',
                    description: 'Account '.($user->is_active ? 'activated' : 'deactivated')." for {$user->name}",
                    subject: $user,
                    subjectLabel: $user->email ?: ($user->verified_phone ?: $user->name),
                    oldValues: ['is_active' => (bool) $user->getOriginal('is_active')],
                    newValues: ['is_active' => (bool) $user->is_active],
                );
            }

            if ($user->wasChanged('temporary_password_expires_at') && $user->temporary_password_expires_at !== null) {
                AuditLogger::record(
                    category: AuditCategory::Password,
                    action: 'temporary_password_reset',
                    description: "Temporary password issued/reset for {$user->name} (password redacted)",
                    subject: $user,
                    subjectLabel: $user->email ?: ($user->verified_phone ?: $user->name),
                    newValues: [
                        'must_change_password' => (bool) $user->must_change_password,
                        'expires_at' => $user->temporary_password_expires_at,
                    ],
                );
            }
        });

        Student::created(function (Student $student): void {
            $label = "{$student->student_id} - {$student->student_name_en}";
            AuditLogger::record(
                category: AuditCategory::Admission,
                action: 'student_enrolled',
                description: "Student record created ({$label})",
                subject: $student,
                subjectLabel: $label,
                newValues: [
                    'student_id' => $student->student_id,
                    'student_name_en' => $student->student_name_en,
                    'student_name_bn' => $student->student_name_bn,
                    'status' => $student->status,
                ],
            );
        });

        Student::updated(function (Student $student): void {
            $watchedFields = [
                'student_name_en',
                'student_name_bn',
                'date_of_birth',
                'gender',
                'religion',
                'status',
                'birth_registration_no',
                'present_address',
                'permanent_address',
            ];

            $old = [];
            $new = [];
            foreach ($watchedFields as $field) {
                if ($student->wasChanged($field)) {
                    $old[$field] = $student->getOriginal($field);
                    $new[$field] = $student->getAttribute($field);
                }
            }

            if ($new !== []) {
                $label = "{$student->student_id} - {$student->student_name_en}";
                AuditLogger::record(
                    category: AuditCategory::StudentInfo,
                    action: 'student_info_updated',
                    description: "Key information updated for {$label}",
                    subject: $student,
                    subjectLabel: $label,
                    oldValues: $old,
                    newValues: $new,
                );
            }
        });

        StudentParent::updated(function (StudentParent $parents): void {
            $watchedFields = [
                'father_name_en',
                'father_name_bn',
                'father_phone',
                'mother_name_en',
                'mother_name_bn',
                'mother_phone',
            ];

            $old = [];
            $new = [];
            foreach ($watchedFields as $field) {
                if ($parents->wasChanged($field)) {
                    $old[$field] = $parents->getOriginal($field);
                    $new[$field] = $parents->getAttribute($field);
                }
            }

            if ($new !== []) {
                $student = $parents->student;
                $label = $student
                    ? "{$student->student_id} - {$student->student_name_en}"
                    : "Student #{$parents->student_id}";

                AuditLogger::record(
                    category: AuditCategory::StudentInfo,
                    action: 'student_parents_updated',
                    description: "Parent details updated for {$label}",
                    subject: $student ?? $parents,
                    subjectLabel: $label,
                    oldValues: $old,
                    newValues: $new,
                );
            }
        });

        EnrollmentHistory::created(function (EnrollmentHistory $history): void {
            $student = $history->student;
            $label = $student
                ? "{$student->student_id} - {$student->student_name_en}"
                : "Student #{$history->student_id}";

            AuditLogger::record(
                category: AuditCategory::EnrollmentChange,
                action: $history->action_type,
                description: "Enrollment change ({$history->action_type}) for {$label}",
                subject: $history,
                subjectLabel: $label,
                newValues: collect($history->getAttributes())
                    ->except(['id', 'created_at', 'updated_at'])
                    ->all(),
                reason: $history->reason,
                actorIdOverride: $history->performed_by,
            );
        });

        Enrollment::created(function (Enrollment $enrollment): void {
            if (! $enrollment->is_capacity_override) {
                return;
            }

            $student = $enrollment->student;
            $label = $student
                ? "{$student->student_id} - {$student->student_name_en}"
                : "Enrollment #{$enrollment->id}";

            AuditLogger::record(
                category: AuditCategory::Admission,
                action: 'admission_capacity_override',
                description: "Admission capacity override approved for {$label}",
                subject: $student ?? $enrollment,
                subjectLabel: $label,
                newValues: [
                    'classroom_id' => $enrollment->classroom_id,
                    'class_roll' => $enrollment->class_roll,
                    'capacity_override' => true,
                    'capacity_override_by' => $enrollment->capacity_override_by,
                ],
                reason: $enrollment->capacity_override_reason,
                actorIdOverride: $enrollment->capacity_override_by,
            );
        });

        AttendanceLog::created(function (AttendanceLog $log): void {
            $student = $log->student;
            $label = $student
                ? "{$student->student_id} - {$student->student_name_en}"
                : "Attendance #{$log->attendance_id}";

            AuditLogger::record(
                category: AuditCategory::AttendanceCorrection,
                action: 'attendance_corrected',
                description: "Attendance corrected for {$label}",
                subject: $log,
                subjectLabel: $label,
                oldValues: ['status' => $log->old_status, 'remark' => $log->old_remark],
                newValues: ['status' => $log->new_status, 'remark' => $log->new_remark],
                reason: $log->reason,
                actorIdOverride: $log->corrected_by,
            );
        });

        MarkCorrectionLog::created(function (MarkCorrectionLog $log): void {
            $student = $log->student;
            $label = $student
                ? "{$student->student_id} - {$student->student_name_en}"
                : "Student #{$log->student_id}";

            AuditLogger::record(
                category: AuditCategory::ResultCorrection,
                action: 'published_mark_corrected',
                description: "Published mark corrected for {$label}",
                subject: $log,
                subjectLabel: $label,
                oldValues: [
                    'state' => $log->old_entry_state,
                    'written' => $log->old_written_marks,
                    'mcq' => $log->old_mcq_marks,
                    'practical' => $log->old_practical_marks,
                    'total' => $log->old_total_marks,
                ],
                newValues: [
                    'state' => $log->new_entry_state,
                    'written' => $log->new_written_marks,
                    'mcq' => $log->new_mcq_marks,
                    'practical' => $log->new_practical_marks,
                    'total' => $log->new_total_marks,
                ],
                reason: $log->reason,
                actorIdOverride: $log->corrected_by,
            );
        });

        Promotion::created(function (Promotion $promotion): void {
            if (! $promotion->is_exceptional && ! $promotion->capacity_override) {
                return;
            }

            $student = $promotion->student;
            $label = $student
                ? "{$student->student_id} - {$student->student_name_en}"
                : "Student #{$promotion->student_id}";
            $reasons = array_filter([
                $promotion->reason,
                $promotion->capacity_override
                    ? 'Capacity Override: '.$promotion->capacity_override_reason
                    : null,
            ]);

            AuditLogger::record(
                category: AuditCategory::ExceptionalPromotion,
                action: $promotion->is_exceptional ? 'exceptional_promotion_approved' : 'promotion_capacity_override',
                description: $promotion->is_exceptional
                    ? "Exceptional promotion approved for {$label}"
                    : "Promotion capacity override approved for {$label}",
                subject: $promotion,
                subjectLabel: $label,
                newValues: [
                    'decision' => $promotion->decision,
                    'is_exceptional' => $promotion->is_exceptional,
                    'capacity_override' => $promotion->capacity_override,
                    'source_academic_year_id' => $promotion->source_academic_year_id,
                    'target_academic_year_id' => $promotion->target_academic_year_id,
                ],
                reason: implode(' | ', $reasons),
                actorIdOverride: $promotion->approved_by,
            );
        });

        Role::created(function (Role $role): void {
            self::recordRoleChange($role, 'role_created', "Role created: {$role->name}", newValues: ['name' => $role->name]);
        });

        Role::updated(function (Role $role): void {
            if ($role->wasChanged('name')) {
                self::recordRoleChange(
                    $role,
                    'role_renamed',
                    "Role renamed to {$role->name}",
                    oldValues: ['name' => $role->getOriginal('name')],
                    newValues: ['name' => $role->name],
                );
            }
        });

        Role::deleted(function (Role $role): void {
            self::recordRoleChange($role, 'role_deleted', "Role deleted: {$role->name}", oldValues: ['name' => $role->name]);
        });

        Event::listen(RoleAttachedEvent::class, function (RoleAttachedEvent $event): void {
            if (! $event->model instanceof User) {
                return;
            }

            $roleNames = self::namesForIds(Role::class, self::ids($event->rolesOrIds));
            if ($roleNames !== []) {
                AuditLogger::record(
                    category: AuditCategory::RolePermission,
                    action: 'user_roles_attached',
                    description: "Roles assigned to {$event->model->name}",
                    subject: $event->model,
                    subjectLabel: $event->model->email ?: $event->model->name,
                    newValues: ['roles' => $roleNames],
                );
            }
        });

        Event::listen(RoleDetachedEvent::class, function (RoleDetachedEvent $event): void {
            if (! $event->model instanceof User) {
                return;
            }

            $roleNames = self::namesForIds(Role::class, self::ids($event->rolesOrIds));
            if ($roleNames !== []) {
                AuditLogger::record(
                    category: AuditCategory::RolePermission,
                    action: 'user_roles_detached',
                    description: "Roles removed from {$event->model->name}",
                    subject: $event->model,
                    subjectLabel: $event->model->email ?: $event->model->name,
                    oldValues: ['roles' => $roleNames],
                );
            }
        });

        Event::listen(PermissionAttachedEvent::class, function (PermissionAttachedEvent $event): void {
            self::recordRolePermissions($event->model, self::namesForIds(Permission::class, self::ids($event->permissionsOrIds)), true);
        });

        Event::listen(PermissionDetachedEvent::class, function (PermissionDetachedEvent $event): void {
            self::recordRolePermissions($event->model, self::namesForIds(Permission::class, self::ids($event->permissionsOrIds)), false);
        });
    }

    private static function recordRolePermissions(Model $model, array $permissions, bool $attached): void
    {
        if (! $model instanceof Role || $permissions === []) {
            return;
        }

        self::recordRoleChange(
            $model,
            $attached ? 'permissions_attached' : 'permissions_detached',
            ($attached ? 'Permissions granted to role ' : 'Permissions removed from role ').$model->name,
            oldValues: $attached ? null : ['permissions' => $permissions],
            newValues: $attached ? ['permissions' => $permissions] : null,
        );
    }

    private static function recordRoleChange(
        Role $role,
        string $action,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        AuditLogger::record(
            category: AuditCategory::RolePermission,
            action: $action,
            description: $description,
            subject: $role,
            subjectLabel: $role->name,
            oldValues: $oldValues,
            newValues: $newValues,
        );
    }

    /** @return array<int, int|string> */
    private static function ids(mixed $values): array
    {
        if ($values instanceof Model) {
            return [$values->getKey()];
        }

        if ($values instanceof Collection) {
            $values = $values->all();
        } elseif (! is_array($values)) {
            $values = [$values];
        }

        return array_values(array_filter(array_map(
            fn ($value) => $value instanceof Model ? $value->getKey() : (is_int($value) || is_string($value) ? $value : null),
            $values,
        ), fn ($value) => $value !== null));
    }

    /** @param  class-string<Model>  $modelClass
     * @param  array<int, int|string>  $ids
     * @return array<int, string>
     */
    private static function namesForIds(string $modelClass, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $modelClass::query()->whereKey($ids)->orderBy('name')->pluck('name')->all();
    }
}
