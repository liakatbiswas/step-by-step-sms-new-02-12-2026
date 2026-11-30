<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubjectRequest;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status');

        $subjects = Subject::query()
            ->withCount('academicSubjects')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('subject_name', 'like', "%{$search}%")
                        ->orWhere('subject_name_bn', 'like', "%{$search}%")
                        ->orWhere('subject_code', 'like', "%{$search}%")
                        ->orWhere('paper_group_code', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->ordered()
            ->paginate(25)
            ->withQueryString();

        return view('admin.subjects.index', compact('subjects', 'search', 'status'));
    }

    public function create(): View
    {
        return view('admin.subjects.create');
    }

    public function store(SubjectRequest $request): RedirectResponse
    {
        Subject::create($request->validated());

        return redirect()
            ->route('admin.subjects.index')
            ->with('status', __('Subject created successfully.'));
    }

    public function edit(Subject $subject): View
    {
        return view('admin.subjects.edit', compact('subject'));
    }

    public function update(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        return redirect()
            ->route('admin.subjects.index')
            ->with('status', __('Subject updated successfully.'));
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->academicSubjects()->exists()) {
            return back()->with('error', __('Cannot delete this subject because it is assigned to one or more academic years.'));
        }

        $subject->delete();

        return redirect()
            ->route('admin.subjects.index')
            ->with('status', __('Subject deleted successfully.'));
    }
}
