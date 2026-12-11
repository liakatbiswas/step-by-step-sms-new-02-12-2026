<?php

use App\Http\Controllers\Admin\AcademicSubjectController;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AdmissionApplicationController;
use App\Http\Controllers\Admin\AdmissionConfirmationController;
use App\Http\Controllers\Admin\AdmissionSettingController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\ClassTeacherController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\ContactVerificationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\ExamSubjectController;
use App\Http\Controllers\Admin\FourthSubjectController;
use App\Http\Controllers\Admin\GuardianController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\OldStudentController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ResultCorrectionController;
use App\Http\Controllers\Admin\ResultPublicationController;
use App\Http\Controllers\Admin\ResultSchemeController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\StudentAcademicActionController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentGuardianController;
use App\Http\Controllers\Admin\StudentParentController;
use App\Http\Controllers\Admin\StudentReportController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\Admin\TemporaryPasswordResetController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Dashboard\PasswordChangeRequiredController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Marks\MarkEntryController;
use App\Http\Controllers\Marks\MarkReviewController;
use App\Http\Controllers\MarksheetController;
use App\Http\Controllers\Portal\PublishedResultController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicAdmissionController;
use App\Http\Controllers\PublicContactController;
use App\Http\Controllers\PublicNoticeController;
use App\Http\Controllers\PublicNoticePdfController;
use App\Http\Controllers\PublicSelectedListController;
use App\Http\Controllers\Teacher\TeacherPortalController;
use Illuminate\Support\Facades\Route;

/** Public Routes */
Route::get('/', HomeController::class)->name('home');

Route::post('/language', LocaleController::class)->name('locale.update');

// Public Admission Application (replaces default Fortify registration)
Route::get('/register', [PublicAdmissionController::class, 'create'])
    ->name('register');

Route::post('/register', [PublicAdmissionController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('admission.store');

Route::get('/admission/receipt/{application:application_number}', [PublicAdmissionController::class, 'receipt'])
    ->middleware('signed')
    ->name('admission.receipt');

// Public Selected List — available even when public admissions are switched OFF.
Route::get('/admission/selected-list', [PublicSelectedListController::class, 'index'])
    ->name('admission.selected-list');

// PDF generation is comparatively expensive, so throttle it per IP (the HTML
// list above stays unthrottled because it is paginated and cheap).
Route::get('/admission/selected-list/pdf', [PublicSelectedListController::class, 'downloadPdf'])
    ->middleware('throttle:5,1')
    ->name('admission.selected-list.pdf');

// Public notice board — notices are managed from the admin panel.
Route::get('/notices', PublicNoticeController::class)->name('notices.index');
Route::get('/notices/{notice}/pdf', PublicNoticePdfController::class)->name('notices.pdf');

// Public contact page — entries are managed from the admin panel.
Route::get('/contacts', PublicContactController::class)->name('contacts.index');

/** Authenticated Routes */
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Password Change Required
    Route::get('/password/change-required', PasswordChangeRequiredController::class)
        ->name('password.change.required');

    // Marksheet Print & Bengali mPDF Download (authorized inside MarksheetPdfService)
    Route::get('/marksheets/{studentResult}/print', [MarksheetController::class, 'print'])
        ->name('marksheets.print');
    Route::get('/marksheets/{studentResult}/pdf', [MarksheetController::class, 'pdf'])
        ->name('marksheets.pdf');

    // Admin Routess
    Route::prefix('admin')->name('admin.')->group(function () {
        // Public notice management (site content)
        Route::middleware('can:site-content.manage')->group(function () {
            Route::resource('notices', NoticeController::class)->except(['show']);
            Route::patch('notices/{notice}/toggle', [NoticeController::class, 'toggle'])
                ->name('notices.toggle');

            Route::get('contact/edit', [ContactController::class, 'edit'])
                ->name('contact.edit');
            Route::put('contact', [ContactController::class, 'update'])
                ->name('contact.update');
        });

        // Office Student Reports (Print & UTF-8 BOM CSV Export)
        Route::middleware('permission:reports.students.view')->prefix('reports/students')->name('reports.students.')->group(function () {
            Route::get('/', [StudentReportController::class, 'index'])->name('index');
            Route::get('/print', [StudentReportController::class, 'print'])
                ->middleware('permission:reports.students.print')
                ->name('print');
            Route::get('/csv', [StudentReportController::class, 'exportCsv'])
                ->middleware('permission:reports.students.export')
                ->name('csv');
        });

        // Centralized Audit Activity Log (§53)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit-logs.view')
            ->name('audit-logs.index');

        // User Management
        Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
            Route::get('/', 'index')->middleware('can:users.view')->name('index');
            Route::get('/create', 'create')->middleware('can:users.create')->name('create');
            Route::post('/', 'store')->middleware(['can:users.create', 'throttle:10,1'])->name('store');
            Route::get('/{user}/edit', 'edit')->middleware('can:users.edit')->name('edit');
            Route::put('/{user}', 'update')->middleware('can:users.edit')->name('update');
            Route::patch('/{user}/toggle', 'toggle')->middleware('can:users.edit')->name('toggle');
            Route::post('/{user}/temporary-password', 'resetTemporaryPassword')
                ->middleware(['can:users.reset-password', 'throttle:5,1'])
                ->name('temporary-password');
        });

        Route::middleware('can:academics.manage')->group(function () {
            Route::resource('school-classes', SchoolClassController::class)
                ->except(['show']);

            Route::patch('school-classes/{school_class}/toggle-status', [SchoolClassController::class, 'toggleStatus'])
                ->name('school-classes.toggle-status');

            Route::resource('shifts', ShiftController::class)
                ->except(['show']);
            Route::patch('shifts/{shift}/toggle-status', [ShiftController::class, 'toggleStatus'])
                ->name('shifts.toggle-status');

            Route::resource('sections', SectionController::class)
                ->except(['show']);
            Route::patch('sections/{section}/toggle-status', [SectionController::class, 'toggleStatus'])
                ->name('sections.toggle-status');

            Route::resource('academic-years', AcademicYearController::class)
                ->except(['show']);
            Route::patch('academic-years/{academic_year}/set-current', [AcademicYearController::class, 'setCurrent'])
                ->name('academic-years.set-current');
            Route::patch('academic-years/{academic_year}/toggle-status', [AcademicYearController::class, 'toggleStatus'])
                ->name('academic-years.toggle-status');

            Route::resource('classrooms', ClassroomController::class)
                ->except(['show']);
            Route::patch('classrooms/{classroom}/toggle-status', [ClassroomController::class, 'toggleStatus'])
                ->name('classrooms.toggle-status');
        });

        // Step 19: Subject Catalog, Academic Subjects & Fourth Subject Assignment
        Route::middleware('permission:subjects.manage')->group(function () {
            Route::resource('subjects', SubjectController::class)->except(['show']);
            Route::resource('academic-subjects', AcademicSubjectController::class)->except(['show']);
        });

        Route::middleware('permission:students.manage-fourth-subject')->group(function () {
            Route::get('fourth-subjects', [FourthSubjectController::class, 'index'])
                ->name('fourth-subjects.index');
            Route::post('fourth-subjects/sync', [FourthSubjectController::class, 'sync'])
                ->name('fourth-subjects.sync');
        });

        // Teacher directory — shared entry point for the Teachers section.
        Route::get('/teachers', [TeacherController::class, 'index'])
            ->middleware('permission:users.view|teaching-assignments.manage')
            ->name('teachers.index');

        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])
            ->middleware('permission:users.view|teaching-assignments.manage')
            ->name('teachers.show');

        // Step 20: Class Teachers & Teaching Assignments
        Route::middleware('permission:teaching-assignments.manage')->group(function () {
            Route::get('class-teachers', [ClassTeacherController::class, 'index'])
                ->name('class-teachers.index');
            Route::post('class-teachers/sync', [ClassTeacherController::class, 'sync'])
                ->name('class-teachers.sync');

            Route::get('teaching-assignments', [TeachingAssignmentController::class, 'index'])
                ->name('teaching-assignments.index');
            Route::get('teaching-assignments/create', [TeachingAssignmentController::class, 'create'])
                ->name('teaching-assignments.create');
            Route::post('teaching-assignments', [TeachingAssignmentController::class, 'store'])
                ->name('teaching-assignments.store');
            Route::patch('teaching-assignments/{teachingAssignment}/toggle-status', [TeachingAssignmentController::class, 'toggleStatus'])
                ->name('teaching-assignments.toggle-status');
            Route::delete('teaching-assignments/{teachingAssignment}', [TeachingAssignmentController::class, 'destroy'])
                ->name('teaching-assignments.destroy');
        });

        // Step 22: Exams, Exam Components & Pass Rules
        Route::middleware('permission:exams.manage')->group(function () {
            Route::resource('exams', ExamController::class)->except(['show']);
            Route::patch('exams/{exam}/toggle-mark-entry', [ExamController::class, 'toggleMarkEntry'])
                ->name('exams.toggle-mark-entry');
            Route::get('exams/{exam}/subjects', [ExamSubjectController::class, 'edit'])
                ->name('exams.subjects.edit');
            Route::put('exams/{exam}/subjects', [ExamSubjectController::class, 'update'])
                ->name('exams.subjects.update');
            Route::post('exams/{exam}/subjects/copy', [ExamSubjectController::class, 'copy'])
                ->name('exams.subjects.copy');
        });

        // Admission Application Review & Selection
        Route::prefix('admissions')->name('admissions.')->group(function () {
            Route::middleware('permission:admissions.publish-list')->group(function () {
                Route::post('/publish-selected', [AdmissionApplicationController::class, 'publishSelected'])
                    ->name('publish-selected');
            });

            Route::middleware('permission:admissions.unpublish-list')->group(function () {
                Route::post('/unpublish-selected', [AdmissionApplicationController::class, 'unpublishSelected'])
                    ->name('unpublish-selected');
            });

            Route::middleware('permission:admissions.review')->group(function () {
                Route::patch('/{admissionApplication}/review', [AdmissionApplicationController::class, 'review'])
                    ->name('review');
            });

            Route::middleware('permission:admissions.confirm')->group(function () {
                Route::get('/{admissionApplication}/confirm', [AdmissionConfirmationController::class, 'create'])
                    ->name('confirm.create');
                Route::post('/{admissionApplication}/confirm', [AdmissionConfirmationController::class, 'store'])
                    ->name('confirm.store');
            });

            Route::middleware('permission:admissions.edit')->group(function () {
                Route::get('/{admissionApplication}/edit', [AdmissionApplicationController::class, 'edit'])
                    ->name('edit');
                Route::put('/{admissionApplication}', [AdmissionApplicationController::class, 'update'])
                    ->name('update');
            });

            Route::middleware('permission:admissions.view')->group(function () {
                Route::get('/', [AdmissionApplicationController::class, 'index'])
                    ->name('index');
                Route::get('/{admissionApplication}', [AdmissionApplicationController::class, 'show'])
                    ->name('show');
            });
        });

        Route::prefix('students')->name('students.')->group(function () {
            Route::middleware('permission:students.create-old')->group(function () {
                Route::get('/old/create', [OldStudentController::class, 'create'])->name('old.create');
                Route::post('/old', [OldStudentController::class, 'store'])->name('old.store');
            });

            Route::middleware('permission:students.view')->group(function () {
                Route::get('/', [StudentController::class, 'index'])->name('index');
                Route::get('/{student}', [StudentController::class, 'show'])->name('show');
            });

            Route::middleware('permission:enrollments.manage-roll|enrollments.transfer|enrollments.change-group|students.change-status')
                ->get('/{student}/academic-actions', [StudentAcademicActionController::class, 'edit'])
                ->name('academic-actions.edit');

            Route::middleware('permission:enrollments.manage-roll')
                ->patch('/{student}/roll', [StudentAcademicActionController::class, 'updateRoll'])
                ->name('roll.update');

            Route::middleware('permission:enrollments.transfer')
                ->post('/{student}/transfer', [StudentAcademicActionController::class, 'transfer'])
                ->name('transfer.store');

            Route::middleware('permission:enrollments.change-group')
                ->patch('/{student}/group', [StudentAcademicActionController::class, 'updateGroup'])
                ->name('group.update');

            Route::middleware('permission:students.change-status')
                ->patch('/{student}/status', [StudentAcademicActionController::class, 'updateStatus'])
                ->name('status.update');

            Route::middleware('permission:guardians.link')->group(function () {
                Route::get('/{student}/guardians/link', [StudentGuardianController::class, 'create'])->name('guardians.create');
                Route::post('/{student}/guardians/link', [StudentGuardianController::class, 'store'])->name('guardians.store');
            });

            Route::middleware('permission:guardians.unlink')
                ->delete('/{student}/guardians/{guardian}', [StudentGuardianController::class, 'destroy'])
                ->name('guardians.destroy');

            Route::middleware('permission:students.reset-password')->group(function () {
                Route::post('/{student}/reset-password', [TemporaryPasswordResetController::class, 'resetStudent'])->name('reset-password');
            });

            Route::middleware('permission:students.edit')->group(function () {
                Route::get('/{student}/parents/edit', [StudentParentController::class, 'edit'])->name('parents.edit');
                Route::put('/{student}/parents', [StudentParentController::class, 'update'])->name('parents.update');
            });
        });

        Route::prefix('guardians')->name('guardians.')->group(function () {
            Route::middleware('permission:guardians.view')->group(function () {
                Route::get('/', [GuardianController::class, 'index'])->name('index');
                Route::get('/{guardian}', [GuardianController::class, 'show'])->name('show');
            });

            Route::middleware('permission:students.reset-password')->group(function () {
                Route::post('/{guardian}/reset-password', [TemporaryPasswordResetController::class, 'resetGuardian'])->name('reset-password');
            });
        });
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::get('/admin/contact-verifications', [ContactVerificationController::class, 'index'])
        ->middleware('can:users.verify')
        ->name('admin.contact-verifications.index');

    Route::post('/admin/contact-verifications/{user}', [ContactVerificationController::class, 'store'])
        ->middleware(['can:users.verify', 'throttle:20,1'])
        ->name('admin.contact-verifications.store');

    Route::middleware('can:roles.manage')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('roles', RoleController::class)->except('show');
        });

    // Step 24: Result Schemes, Calculation, Approval & Publication
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:results.scheme.manage')->group(function () {
            Route::resource('result-schemes', ResultSchemeController::class)->except(['show']);
        });

        Route::post('result-schemes/{resultScheme}/calculate', [ResultPublicationController::class, 'calculate'])
            ->middleware('permission:results.calculate')
            ->name('result-schemes.calculate');

        // Published Result Correction History (static path BEFORE results/{resultPublication}!)
        Route::get('results/correction-logs', [ResultCorrectionController::class, 'logs'])
            ->middleware('permission:results.view|results.scheme.manage|results.calculate|results.correct-published')
            ->name('results.correction-logs');

        // Published Result Correction (requires dedicated results.correct-published permission)
        Route::middleware('permission:results.correct-published')->group(function () {
            Route::get('results/publications/{publication}/students/{studentResult}/correct', [ResultCorrectionController::class, 'edit'])
                ->name('results.correct.edit');
            Route::post('results/publications/{publication}/marks/{mark}/correct', [ResultCorrectionController::class, 'store'])
                ->name('results.correct.store');
        });

        Route::middleware('permission:results.view|results.scheme.manage|results.calculate')->group(function () {
            Route::get('results/{resultPublication}', [ResultPublicationController::class, 'show'])
                ->name('results.show');
            Route::get('results/{resultPublication}/students/{studentResult}', [ResultPublicationController::class, 'studentResult'])
                ->name('results.student');
        });

        Route::post('results/{resultPublication}/approve', [ResultPublicationController::class, 'approve'])
            ->middleware('permission:results.approve')
            ->name('results.approve');

        Route::post('results/{resultPublication}/publish', [ResultPublicationController::class, 'publish'])
            ->middleware('permission:results.publish')
            ->name('results.publish');
    });

    // Promotions & Next Academic Year Enrollments
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:promotions.manage|promotions.exceptional')->group(function () {
            Route::get('/promotions', [PromotionController::class, 'index'])
                ->name('promotions.index');
            Route::get('/promotions/history', [PromotionController::class, 'history'])
                ->name('promotions.history');
            Route::post('/promotions/enrollments/{enrollment}', [PromotionController::class, 'store'])
                ->name('promotions.store');
        });
    });

    Route::prefix('admin/settings/admission')
        ->name('admin.settings.admission.')
        ->middleware('can:admission.manage')
        ->controller(AdmissionSettingController::class)
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::post('/toggle', 'toggle')->name('toggle');
            Route::post('/deadline', 'updateDeadline')->name('deadline');
        });

    Route::prefix('admin/settings/site')
        ->name('admin.settings.site.')
        ->middleware('can:site-settings.manage')
        ->controller(SiteSettingController::class)
        ->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

    // Step 21: Daily Attendance & Permission-Controlled Corrections
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::middleware('permission:attendance.take|attendance.manage-all')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::post('/record', [AttendanceController::class, 'record'])->name('record');
        });

        Route::middleware('permission:attendance.correct|attendance.manage-all')->group(function () {
            Route::get('/logs', [AttendanceController::class, 'logs'])->name('logs');
        });

        Route::middleware('permission:attendance.correct')->group(function () {
            Route::patch('/{attendance}/correct', [AttendanceController::class, 'correct'])->name('correct');
        });
    });

    // Step 23: Scoped Teacher Mark Entry & Verification/Approval Workflow
    Route::prefix('marks')->name('marks.')->group(function () {
        Route::middleware('permission:marks.enter|marks.manage-all')->group(function () {
            Route::get('/', [MarkEntryController::class, 'index'])->name('index');
            Route::get('/entry/{exam}/{classroom}/{examSubject}', [MarkEntryController::class, 'entry'])->name('entry');
            Route::post('/entry/{exam}/{classroom}/{examSubject}/save', [MarkEntryController::class, 'save'])->name('save');
            Route::post('/entry/{exam}/{classroom}/{examSubject}/submit', [MarkEntryController::class, 'submit'])->name('submit');
        });

        Route::middleware('permission:marks.verify|marks.approve|marks.manage-all')->group(function () {
            Route::get('/review', [MarkReviewController::class, 'index'])->name('review.index');
            Route::get('/review/{markSheet}', [MarkReviewController::class, 'show'])->name('review.show');
            Route::post('/review/{markSheet}/return', [MarkReviewController::class, 'returnToDraft'])->name('review.return');
        });

        Route::middleware('permission:marks.verify')->group(function () {
            Route::post('/review/{markSheet}/verify', [MarkReviewController::class, 'verify'])->name('review.verify');
        });

        Route::middleware('permission:marks.approve')->group(function () {
            Route::post('/review/{markSheet}/approve', [MarkReviewController::class, 'approve'])->name('review.approve');
        });
    });

    // Step 24: Published Results Portals (§44)
    Route::middleware('role:student')->prefix('my-results')->name('student.results.')->group(function () {
        Route::get('/', [PublishedResultController::class, 'studentIndex'])->name('index');
        Route::get('/{studentResult}', [PublishedResultController::class, 'studentShow'])->name('show');
    });

    Route::middleware('role:guardian')->prefix('guardian/results')->name('guardian.results.')->group(function () {
        Route::get('/', [PublishedResultController::class, 'guardianIndex'])->name('index');
        Route::get('/{studentResult}', [PublishedResultController::class, 'guardianShow'])->name('show');
    });

    // Step 20: Scoped Teacher Portal
    Route::middleware('permission:teacher.view-assigned')
        ->prefix('teacher')
        ->name('teacher.')
        ->group(function () {
            Route::get('my-assignments', [TeacherPortalController::class, 'assignments'])
                ->name('assignments.index');
            Route::get('my-students', [TeacherPortalController::class, 'students'])
                ->name('students.index');
            Route::get('my-students/{student}', [TeacherPortalController::class, 'showStudent'])
                ->name('students.show');

            Route::prefix('results')->name('results.')->group(function () {
                Route::get('/', [PublishedResultController::class, 'teacherIndex'])->name('index');
                Route::get('/{studentResult}', [PublishedResultController::class, 'teacherShow'])->name('show');
            });
        });
});
