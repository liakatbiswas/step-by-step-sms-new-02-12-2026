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
    ],

    'groups' => [
        'users' => 'User Management',
        'roles' => 'Roles',
        'admission' => 'Admissions',
        'academics' => 'Academic Structure',
        'admissions' => 'Admission Applications',
        'students' => 'Students',
    ],
];
