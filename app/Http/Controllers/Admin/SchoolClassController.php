<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $schoolClasses = SchoolClass::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('school_class_name', 'like', "%{$search}%");

                    if (ctype_digit($search)) {
                        $subQuery->orWhere('numeric_value', (int) $search);
                    }
                });
            })
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return view('admin.school-classes.index', [
            'schoolClasses' => $schoolClasses,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.school-classes.create', [
            'schoolClass' => new SchoolClass([
                'has_group' => false,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(SchoolClassRequest $request): RedirectResponse
    {
        SchoolClass::create($request->validated());

        return redirect()
            ->route('admin.school-classes.index')
            ->with('status', __('School class created successfully.'));
    }

    public function edit(SchoolClass $schoolClass): View
    {
        return view('admin.school-classes.edit', [
            'schoolClass' => $schoolClass,
        ]);
    }

    public function update(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return redirect()
            ->route('admin.school-classes.index')
            ->with('status', __('School class updated successfully.'));
    }

    public function toggleStatus(SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update([
            'is_active' => ! $schoolClass->is_active,
        ]);

        return redirect()
            ->route('admin.school-classes.index')
            ->with('status', __('School class status updated successfully.'));
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        try {
            $schoolClass->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.school-classes.index')
                ->with('error', __('This school class cannot be deleted because it is already in use.'));
        }

        return redirect()
            ->route('admin.school-classes.index')
            ->with('status', __('School class deleted successfully.'));
    }
}
