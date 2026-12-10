<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NoticeRequest;
use App\Models\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        $notices = Notice::query()->ordered()->paginate(20)->withQueryString();

        return view('admin.notices.index', ['notices' => $notices]);
    }

    public function create(): View
    {
        return view('admin.notices.create', [
            'notice' => new Notice([
                'published_date' => today_in_dhaka(),
                'is_published' => true,
            ]),
        ]);
    }

    public function store(NoticeRequest $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['created_by'] = $request->user()->id;
        $data['pdf_path'] = $this->storePdf($request);

        Notice::create($data);

        return redirect()->route('admin.notices.index')
            ->with('status', __('Notice created.'));
    }

    public function edit(Notice $notice): View
    {
        return view('admin.notices.edit', ['notice' => $notice]);
    }

    public function update(NoticeRequest $request, Notice $notice): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['updated_by'] = $request->user()->id;

        $oldPath = $notice->pdf_path;
        $data['pdf_path'] = $this->storePdf($request)
            ?? ($request->boolean('remove_pdf') ? null : $oldPath);

        $notice->update($data);

        if ($oldPath && $oldPath !== $notice->pdf_path) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('admin.notices.index')
            ->with('status', __('Notice updated.'));
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        $notice->delete();

        if ($notice->pdf_path) {
            Storage::disk('local')->delete($notice->pdf_path);
        }

        return redirect()->route('admin.notices.index')
            ->with('status', __('Notice deleted.'));
    }

    public function toggle(Notice $notice): RedirectResponse
    {
        $notice->update([
            'is_published' => ! $notice->is_published,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('admin.notices.index')
            ->with('status', __('Notice publication status updated.'));
    }

    /** @return array<string, mixed> */
    private function validatedData(NoticeRequest $request): array
    {
        $data = $request->validated();
        unset($data['pdf'], $data['remove_pdf']);

        $data['is_published'] = (bool) ($data['is_published'] ?? false);

        return $data;
    }

    private function storePdf(NoticeRequest $request): ?string
    {
        $path = $request->file('pdf')?->store('notices', 'local');

        return $path ?: null;
    }
}
