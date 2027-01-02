<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'restaurant_name' => ['required', 'string', 'max:80'],
            'restaurant_tagline' => ['nullable', 'string', 'max:120'],
            'currency' => ['required', 'string', 'max:5'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'owner_whatsapp' => ['nullable', 'string', 'max:20'],
            'public_url' => ['nullable', 'url', 'max:200'],
            'logo_file' => ['nullable', 'image', 'max:2048'],
        ]);

        $currentLogo = Setting::get('restaurant_logo');
        if ($request->hasFile('logo_file')) {
            if ($currentLogo) {
                Storage::disk('public')->delete($currentLogo);
            }
            $data['restaurant_logo'] = $request->file('logo_file')->store('branding', 'public');
        } elseif ($request->boolean('remove_logo')) {
            if ($currentLogo) {
                Storage::disk('public')->delete($currentLogo);
            }
            $data['restaurant_logo'] = '';
        }

        unset($data['logo_file']);
        Setting::put($data);

        return back()->with('success', 'Settings saved.');
    }
}
