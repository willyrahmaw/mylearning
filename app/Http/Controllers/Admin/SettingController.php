<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'platform_name' => Setting::get('platform_name', config('app.name', 'Digital Learning Platform')),
            'platform_tagline' => Setting::get('platform_tagline', 'Interactive Skill & Subject Mastery'),
            'support_email' => Setting::get('support_email', 'support@mylearning.sch.id'),
            'support_whatsapp' => Setting::get('support_whatsapp', '081234567890'),
            'allow_self_enrollment' => (bool) Setting::get('allow_self_enrollment', true),
            'welcome_banner_text' => Setting::get('welcome_banner_text', 'Selamat datang di ekosistem pembelajaran digital terintegrasi untuk umum.'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Setting::set('platform_name', $validated['platform_name'], 'string', 'general');
        Setting::set('platform_tagline', $validated['platform_tagline'], 'string', 'general');
        Setting::set('support_email', $validated['support_email'], 'string', 'contact');
        Setting::set('support_whatsapp', $validated['support_whatsapp'] ?? '', 'string', 'contact');
        Setting::set('welcome_banner_text', $validated['welcome_banner_text'] ?? '', 'string', 'general');
        Setting::set('allow_self_enrollment', $request->has('allow_self_enrollment') ? '1' : '0', 'boolean', 'academic');

        return back()->with('success', 'Pengaturan platform & branding berhasil diperbarui.');
    }
}

