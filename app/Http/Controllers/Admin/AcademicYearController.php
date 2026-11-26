<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicYearRequest;
use App\Models\AcademicYear;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $academicYears = AcademicYear::query()
            ->withCount('classrooms')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('academic_year_name', 'like', "%{$search}%");

                    if (ctype_digit($search)) {
                        $subQuery->orWhere('year', (int) $search);
                    }
                });
            })
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return view('admin.academic-years.index', [
            'academicYears' => $academicYears,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $suggestedYear = (int) (AcademicYear::query()->max('year') ?? (now('Asia/Dhaka')->year - 1)) + 1;

        return view('admin.academic-years.create', [
            'academicYear' => new AcademicYear([
                'academic_year_name' => (string) $suggestedYear,
                'year' => $suggestedYear,
                'start_date' => "{$suggestedYear}-01-01",
                'end_date' => "{$suggestedYear}-12-31",
                'is_current' => false,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(AcademicYearRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            if ($data['is_current']) {
                AcademicYear::query()->where('is_current', true)->update(['is_current' => false]);
            }

            AcademicYear::create($data);
        });

        return redirect()
            ->route('admin.academic-years.index')
            ->with('status', __('Academic year created successfully.'));
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('admin.academic-years.edit', [
            'academicYear' => $academicYear,
        ]);
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($academicYear, $data) {
            if ($data['is_current']) {
                AcademicYear::query()
                    ->where('id', '!=', $academicYear->id)
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            $academicYear->update($data);
        });

        return redirect()
            ->route('admin.academic-years.index')
            ->with('status', __('Academic year updated successfully.'));
    }

    public function setCurrent(AcademicYear $academicYear): RedirectResponse
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()
                ->where('id', '!=', $academicYear->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $academicYear->update([
                'is_current' => true,
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('admin.academic-years.index')
            ->with('status', __('Current academic year updated successfully.'));
    }

    public function toggleStatus(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_current && $academicYear->is_active) {
            return redirect()
                ->route('admin.academic-years.index')
                ->with('error', __('The current academic year cannot be deactivated. Set another academic year as current first.'));
        }

        $academicYear->update([
            'is_active' => ! $academicYear->is_active,
        ]);

        return redirect()
            ->route('admin.academic-years.index')
            ->with('status', __('Academic year status updated successfully.'));
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->is_current) {
            return redirect()
                ->route('admin.academic-years.index')
                ->with('error', __('The current academic year cannot be deleted.'));
        }

        try {
            $academicYear->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.academic-years.index')
                ->with('error', __('This academic year cannot be deleted because it is already in use.'));
        }

        return redirect()
            ->route('admin.academic-years.index')
            ->with('status', __('Academic year deleted successfully.'));
    }
}
