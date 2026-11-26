<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SectionRequest;
use App\Models\Section;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $sections = Section::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('section_name', 'like', "%{$search}%");
            })
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return view('admin.sections.index', [
            'sections' => $sections,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.sections.create', [
            'section' => new Section([
                'is_active' => true,
            ]),
        ]);
    }

    public function store(SectionRequest $request): RedirectResponse
    {
        Section::create($request->validated());

        return redirect()
            ->route('admin.sections.index')
            ->with('status', __('Section created successfully.'));
    }

    public function edit(Section $section): View
    {
        return view('admin.sections.edit', [
            'section' => $section,
        ]);
    }

    public function update(SectionRequest $request, Section $section): RedirectResponse
    {
        $section->update($request->validated());

        return redirect()
            ->route('admin.sections.index')
            ->with('status', __('Section updated successfully.'));
    }

    public function toggleStatus(Section $section): RedirectResponse
    {
        $section->update([
            'is_active' => ! $section->is_active,
        ]);

        return redirect()
            ->route('admin.sections.index')
            ->with('status', __('Section status updated successfully.'));
    }

    public function destroy(Section $section): RedirectResponse
    {
        try {
            $section->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.sections.index')
                ->with('error', __('This section cannot be deleted because it is already in use.'));
        }

        return redirect()
            ->route('admin.sections.index')
            ->with('status', __('Section deleted successfully.'));
    }
}
