<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteSettingRequest;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.site', ['site' => SiteSetting::current()]);
    }

    public function update(SiteSettingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['logo'], $data['favicon'], $data['remove_logo'], $data['remove_favicon']);

        foreach ([
            'show_notice_board', 'show_contact_page', 'show_selected_list', 'show_online_admission',
        ] as $flag) {
            $data[$flag] = (bool) ($data[$flag] ?? false);
        }

        // current() returns an unsaved model with safe defaults when no row
        // exists, so filling it preserves defaults for omitted fields.
        $site = SiteSetting::current();

        $oldLogo = $site->logo_path;
        $oldFavicon = $site->favicon_path;

        $data['logo_path'] = $this->storeImage($request, 'logo', 'site/logos')
            ?? ($request->boolean('remove_logo') ? null : $oldLogo);
        $data['favicon_path'] = $this->storeImage($request, 'favicon', 'site/favicons')
            ?? ($request->boolean('remove_favicon') ? null : $oldFavicon);
        $data['updated_by'] = $request->user()->id;

        $site->fill($data)->save();

        if ($oldLogo && $oldLogo !== $site->logo_path) {
            Storage::disk('public')->delete($oldLogo);
        }
        if ($oldFavicon && $oldFavicon !== $site->favicon_path) {
            Storage::disk('public')->delete($oldFavicon);
        }

        Cache::forget('site-settings');

        return redirect()->route('admin.settings.site.edit')
            ->with('status', __('Site settings saved.'));
    }

    private function storeImage(SiteSettingRequest $request, string $field, string $folder): ?string
    {
        $path = $request->file($field)?->store($folder, 'public');

        return $path ?: null;
    }
}
