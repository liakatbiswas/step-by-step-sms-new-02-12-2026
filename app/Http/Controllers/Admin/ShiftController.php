<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShiftRequest;
use App\Models\Shift;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $shifts = Shift::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('shift_name', 'like', "%{$search}%");
            })
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return view('admin.shifts.index', [
            'shifts' => $shifts,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.shifts.create', [
            'shift' => new Shift([
                'is_active' => true,
            ]),
        ]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        Shift::create($request->validated());

        return redirect()
            ->route('admin.shifts.index')
            ->with('status', __('Shift created successfully.'));
    }

    public function edit(Shift $shift): View
    {
        return view('admin.shifts.edit', [
            'shift' => $shift,
        ]);
    }

    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        $shift->update($request->validated());

        return redirect()
            ->route('admin.shifts.index')
            ->with('status', __('Shift updated successfully.'));
    }

    public function toggleStatus(Shift $shift): RedirectResponse
    {
        $shift->update([
            'is_active' => ! $shift->is_active,
        ]);

        return redirect()
            ->route('admin.shifts.index')
            ->with('status', __('Shift status updated successfully.'));
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        try {
            $shift->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.shifts.index')
                ->with('error', __('This shift cannot be deleted because it is already in use.'));
        }

        return redirect()
            ->route('admin.shifts.index')
            ->with('status', __('Shift deleted successfully.'));
    }
}
