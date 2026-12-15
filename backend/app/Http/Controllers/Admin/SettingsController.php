<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const KEYS = [
        'farm_name',
        'address',
        'phone',
        'receipt_footer',
        'voucher_default_days',
        'vaccine_reminder_days',
    ];

    private const DEFAULTS = [
        'farm_name' => 'Agro Firm',
        'address' => '',
        'phone' => '',
        'receipt_footer' => '',
        'voucher_default_days' => '90',
        'vaccine_reminder_days' => '3',
    ];

    public function edit(): View
    {
        $this->authorize('settings.view');

        $values = array_merge(self::DEFAULTS, array_intersect_key(Setting::allValues(), array_flip(self::KEYS)));

        return view('admin.settings.edit', compact('values'));
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->authorize('settings.update');

        $validated = $request->validated();
        $newValues = [];

        foreach (self::KEYS as $key) {
            $newValues[$key] = (string) ($validated[$key] ?? '');
        }

        DB::transaction(function () use ($newValues): void {
            $oldValues = array_merge(self::DEFAULTS, array_intersect_key(Setting::allValues(), array_flip(self::KEYS)));

            foreach ($newValues as $key => $value) {
                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value],
                );
            }

            AuditLogger::log('settings.updated', null, $oldValues, $newValues);
        });

        return redirect()
            ->route('settings.edit')
            ->with('status', __('admin.messages.settings_updated'));
    }
}
