<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionOnOff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdmissionSettingController extends Controller
{
    public function edit(): View
    {
        $settings = AdmissionOnOff::current();

        return view('admin.settings.admission', [
            'settings' => $settings,
            'isOpenNow' => AdmissionOnOff::isOn(),
            'dhakaNow' => now('Asia/Dhaka'),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'is_on' => ['required', 'boolean'],
        ]);

        $enable = (bool) $data['is_on'];

        DB::transaction(function () use ($enable): void {
            $settings = AdmissionOnOff::query()->lockForUpdate()->find(1) ?? AdmissionOnOff::current();
            $settings->update(['is_on' => $enable]);
        });

        return back()->with(
            'success',
            $enable ? __('Public admissions have been enabled.') : __('Public admissions have been disabled.')
        );
    }

    public function updateDeadline(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'deadline' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        DB::transaction(function () use ($data): void {
            $settings = AdmissionOnOff::query()->lockForUpdate()->find(1) ?? AdmissionOnOff::current();

            // Parse deadline in Bangladesh time (Asia/Dhaka) and store in UTC.
            $deadline = empty($data['deadline'])
                ? null
                : Carbon::createFromFormat('Y-m-d\TH:i', $data['deadline'], 'Asia/Dhaka')
                    ->startOfMinute()
                    ->utc();

            $settings->update(['deadline' => $deadline]);
        });

        return back()->with('success', __('Admission deadline saved.'));
    }
}
