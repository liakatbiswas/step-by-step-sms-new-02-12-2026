<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GuardianController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $guardians = Guardian::query()
            ->with(['user.roles'])
            ->withCount('students')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('verified_phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.guardians.index', [
            'guardians' => $guardians,
            'search' => $search,
        ]);
    }

    public function show(Guardian $guardian): Response
    {
        $guardian->load([
            'user.roles',
            'verifier',
            'students.activeEnrollment.academicYear',
            'students.activeEnrollment.classroom.schoolClass',
            'students.activeEnrollment.classroom.shift',
            'students.activeEnrollment.classroom.section',
        ]);

        $response = response()->view('admin.guardians.show', [
            'guardian' => $guardian,
            'hasAdminRole' => $guardian->user->hasAnyRole(['super-admin', 'admin', 'teacher', 'clerk', 'staff']),
        ]);

        if (session()->has('guardian_temporary_credentials')) {
            $response->header('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
