<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOxxoSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.index', [
            'oxxoClabe' => Setting::get('oxxo_clabe', ''),
            'oxxoHolder' => Setting::get('oxxo_holder', ''),
            'oxxoBank' => Setting::get('oxxo_bank', ''),
        ]);
    }

    public function update(UpdateOxxoSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Setting::put('oxxo_clabe', preg_replace('/\D/', '', $data['oxxo_clabe']) ?? '');
        Setting::put('oxxo_holder', $data['oxxo_holder']);
        Setting::put('oxxo_bank', $data['oxxo_bank']);

        return back()
            ->with('status', 'Datos de la cuenta de depósitos actualizados.')
            ->with('status_icon', 'settings')
            ->with('status_tone', 'success');
    }
}
