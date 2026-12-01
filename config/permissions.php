<?php

return [
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL', 'superadmin@example.com'),
        'password' => env('SUPER_ADMIN_PASSWORD', 'password'),
    ],

    // Protected system roles that cannot be deleted or renamed.
    'protected_roles' => [
        'super-admin',
        'admin',
        'teacher',
        'clerk',
        'student',
        'guardian',
        'staff',
    ],

    // Permissions will be added incrementally as each module is built.
    'permissions' => [
        'users.view' => 'View User List',
        'users.create' => 'Create Users',
        'users.edit' => 'Edit Users',
        'users.delete' => 'Delete Users',
        'users.verify' => 'Verify User Contact Details',
        'roles.manage' => 'Manage Roles and Permissions',
        'admission.manage' => 'Enable or Disable Admissions',
        'academics.manage' => 'Manage school classes, academic years, and classrooms',
        'admissions.view' => 'View admission applications',
        'admissions.edit' => 'Edit admission application details',
        'admissions.select' => 'Review, select/reject applicants, and publish selected list',
        'admissions.confirm' => 'Confirm selected admission applications and create student accounts',
        'students.view' => 'View student directory and profiles',
        'students.create-old' => 'Add existing/old students from school records',
        'students.edit' => 'Edit student and parent information',
        'students.reset-password' => 'Reset temporary password for student and non-admin guardian accounts',
        'students.change-status' => 'Change student lifecycle status (Studying / Left / Completed)',
        'enrollments.manage-roll' => 'Assign or change student class roll',
        'enrollments.transfer' => 'Transfer student between shifts or sections',
        'enrollments.change-group' => 'Change academic group for Classes 9-10 students',
        'subjects.manage' => 'Manage subject catalog and academic subjects',
        'students.manage-fourth-subject' => 'Assign or change fourth subjects for Classes 9-10 students',
        'guardians.view' => 'View guardian directory and linked students',
        'guardians.manage' => 'Verify guardian details, create guardian accounts, and link students',
        'guardians.attach-existing-role' => 'Attach guardian role to an existing staff/teacher user account',
        'attendance.take' => 'Take daily attendance for assigned classroom',
        'attendance.manage-all' => 'View and take attendance for any classroom',
        'attendance.correct' => 'Correct saved attendance with a reason',
        'exams.manage' => 'Manage exams, exam components and pass rules',
    ],

    'groups' => [
        'users' => 'User Management',
        'roles' => 'Roles',
        'admission' => 'Admissions',
        'academics' => 'Academic Structure',
        'admissions' => 'Admission Applications',
        'students' => 'Students',
        'enrollments' => 'Enrollments & Transfers',
        'guardians' => 'Guardians',
        'attendance' => 'Attendance',
        'exams' => 'Exams',
    ],
];
