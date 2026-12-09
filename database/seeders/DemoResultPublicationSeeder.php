<?php

namespace Database\Seeders;

use App\Actions\Results\CalculateResultPublicationAction;
use App\Enums\ExamType;
use App\Enums\PaperEvaluationMode;
use App\Enums\ResultPublicationStatus;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\ResultScheme;
use App\Models\ResultSchemeExam;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoResultPublicationSeeder extends Seeder
{
    /**
     * Create Half-yearly ResultSchemes and run the real CalculateResultPublicationAction
     * so Merit Lists, Bengali mPDF Marksheets, Student/Guardian/Teacher Portals, and
     * Published Mark Correction work with genuine Bangladesh GPA & 4th-subject math.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $academicYear = AcademicYear::query()->current()->first();
        $superAdmin = User::role('super-admin')->first();

        if (! $academicYear || ! $superAdmin) {
            return;
        }

        $calculator = app(CalculateResultPublicationAction::class);
        $year = (int) $academicYear->year;
        $yearBn = strtr((string) $year, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        $now = now('Asia/Dhaka');

        $schoolClasses = SchoolClass::query()
            ->whereBetween('numeric_value', [6, 10])
            ->ordered()
            ->get();

        foreach ($schoolClasses as $schoolClass) {
            $halfYearly = Exam::query()
                ->where('academic_year_id', $academicYear->id)
                ->where('school_class_id', $schoolClass->id)
                ->where('exam_type', ExamType::HalfYearly->value)
                ->first();

            if (! $halfYearly) {
                continue;
            }

            $scheme = ResultScheme::firstOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'school_class_id' => $schoolClass->id,
                    'scheme_name' => "Half-yearly Result {$year}",
                ],
                [
                    'scheme_name_bn' => "অর্ধবার্ষিক ফলাফল {$yearBn}",
                    'is_annual_result' => false,
                    'paper_evaluation_mode' => $schoolClass->numeric_value >= 9
                        ? PaperEvaluationMode::Combined
                        : PaperEvaluationMode::Separate,
                    'is_active' => true,
                    'created_by' => $superAdmin->id,
                ]
            );

            ResultSchemeExam::firstOrCreate(
                [
                    'result_scheme_id' => $scheme->id,
                    'exam_id' => $halfYearly->id,
                ],
                [
                    'weight_percent' => 100.00,
                    'is_primary' => true,
                ]
            );

            // Skip recalculation if a publication already exists (idempotent re-runs).
            if ($scheme->publication()->exists()) {
                continue;
            }

            $publication = $calculator->execute(
                $scheme,
                $superAdmin,
                'Demo Half-yearly result calculation'
            );

            // Showcase all 3 publication lifecycle states:
            // Classes 6, 9, 10 -> Published (visible in Student/Guardian/Teacher portals & mPDF marksheets)
            // Class 8 -> Approved (ready to test one-click Publish)
            // Class 7 -> Calculated (ready to test Approve -> Publish)
            if (in_array((int) $schoolClass->numeric_value, [6, 9, 10], true)) {
                $publication->update([
                    'status' => ResultPublicationStatus::Published,
                    'approved_by' => $superAdmin->id,
                    'approved_at' => $now->copy()->subDays(5),
                    'published_by' => $superAdmin->id,
                    'published_at' => $now->copy()->subDays(4),
                ]);
            } elseif ((int) $schoolClass->numeric_value === 8) {
                $publication->update([
                    'status' => ResultPublicationStatus::Approved,
                    'approved_by' => $superAdmin->id,
                    'approved_at' => $now->copy()->subDays(2),
                ]);
            }
        }
    }
}
